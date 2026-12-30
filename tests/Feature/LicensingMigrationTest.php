<?php

use App\Http\Controllers\Auth\LoginController;
use App\Services\LicenseStatusService;
use App\Services\LicenseValidatorService;
use App\Services\SystemIntegrityService;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;

class LicensingMigrationTest extends TestCase
{
    private string $testStorage;

    public function createApplication()
    {
        $app = require dirname(__DIR__, 2).'/bootstrap/app.php';
        $app->make(Kernel::class)->bootstrap();
        return $app;
    }

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
            'cache.default' => 'array',
            'session.driver' => 'array',
            'services.license_validator.url' => 'https://license.example.test/home/validator',
            'services.license_validator.item_id' => '51588129',
            'services.license_validator.key' => 'TEST-CODE',
            'services.license_status.url' => 'https://license.example.test/api/license/status',
            'services.license_status.key' => 'TEST-CODE',
        ]);
        Http::preventStrayRequests();
        URL::forceRootUrl('https://shop.example.test/admin');
        URL::forceScheme('https');
        $this->testStorage = base_path('storage/framework/licensing-test-'.bin2hex(random_bytes(6)));
        mkdir($this->testStorage, 0777, true);
        $this->app->useStoragePath($this->testStorage);
        touch($this->testStorage.'/installed');
        Schema::create('service_health_logs', function ($table) {
            $table->id();
            $table->string('status');
            $table->text('response_message');
            $table->string('domain_checked');
            $table->string('checksum');
            $table->timestamp('checked_at');
            $table->timestamps();
        });
    }

    protected function tearDown(): void
    {
        if (isset($this->testStorage)) {
            // Only this test's isolated storage directory is removed.
            app('files')->deleteDirectory($this->testStorage);
        }
        parent::tearDown();
    }

    private function validReply(array $overrides = []): array
    {
        return array_replace([
            'error' => false, 'status' => 'valid', 'message' => 'License validated.',
            'purchase_code' => 'TEST-CODE', 'item_id' => 51588129,
            'token' => 'test-token', 'username' => 'test-buyer',
        ], $overrides);
    }

    public function test_validator_uses_configured_endpoint_product_and_full_url(): void
    {
        Http::fake(['license.example.test/home/validator*' => Http::response($this->validReply())]);
        $result = app(LicenseValidatorService::class)->verify('TEST-CODE');
        $this->assertFalse($result['error']);
        Http::assertSent(fn ($request) => $request->method() === 'GET'
            && $request['domain_url'] === 'https://shop.example.test/admin'
            && $request['item_id'] === '51588129'
            && $request['purchase_code'] === 'TEST-CODE');
    }

    public function test_validator_normalizes_the_provider_numeric_error_flag_and_purchase_code(): void
    {
        Http::fake(['license.example.test/home/validator*' => Http::response($this->validReply([
            'error' => 0,
            'purchase_code' => 'test-code',
        ]))]);

        $result = app(LicenseValidatorService::class)->verify('TEST-CODE');

        $this->assertFalse($result['error']);
        $this->assertSame('TEST-CODE', $result['purchase_code']);
    }

    public function test_admin_license_update_validates_and_saves_the_canonical_purchase_code(): void
    {
        Http::fake(['license.example.test/home/validator*' => Http::response($this->validReply([
            'error' => 0,
            'purchase_code' => 'TEST-CODE',
        ]))]);
        dacoto\EnvSet\Facades\EnvSet::shouldReceive('setKey')->once()->with('APPSECRET', 'TEST-CODE');
        dacoto\EnvSet\Facades\EnvSet::shouldReceive('save')->once();
        Illuminate\Support\Facades\Artisan::shouldReceive('call')->once()->with('config:clear')->andReturn(0);

        $request = Request::create('/license/update', 'POST', ['purchase_code' => 'test-code']);
        $request->setLaravelSession(app('session.store'));
        $response = app(App\Http\Controllers\LicenseKeyController::class)->update(
            $request,
            app(LicenseValidatorService::class),
        );

        $this->assertSame(200, $response->getStatusCode());
        $this->assertTrue($response->getData(true)['success']);
        $this->assertSame('TEST-CODE', $response->getData(true)['license']['purchase_code_last_four'] === 'CODE'
            ? 'TEST-CODE'
            : '');
    }

    public function test_validator_rejects_a_success_reply_for_another_product(): void
    {
        Http::fake(['*' => Http::response($this->validReply(['item_id' => 123]))]);
        $this->expectException(RuntimeException::class);
        app(LicenseValidatorService::class)->verify('TEST-CODE');
    }

    public function test_validator_rejects_missing_error_flag(): void
    {
        Http::fake(['*' => Http::response(['status' => 'valid'])]);
        $this->expectException(RuntimeException::class);
        app(LicenseValidatorService::class)->verify('TEST-CODE');
    }

    public function test_validator_does_not_treat_an_http_error_as_success(): void
    {
        Http::fake(['*' => Http::response($this->validReply(), 503)]);
        $this->expectException(RuntimeException::class);
        app(LicenseValidatorService::class)->verify('TEST-CODE');
    }

    public function test_runtime_accepts_replacement_valid_status_and_records_full_domain(): void
    {
        Http::fake(['*' => Http::response($this->validReply())]);
        $this->assertTrue(SystemIntegrityService::check());
        $this->assertDatabaseHas('service_health_logs', [
            'status' => 'valid', 'domain_checked' => 'https://shop.example.test/admin',
        ]);
        Http::assertSentCount(1);
    }

    public function test_runtime_denies_explicit_invalid_license(): void
    {
        Http::fake(['*' => Http::response(['error' => true, 'message' => 'License revoked.'])]);
        try {
            SystemIntegrityService::check();
            $this->fail('An explicitly rejected license must deny access.');
        } catch (Symfony\Component\HttpKernel\Exception\HttpException $exception) {
            $this->assertSame(403, $exception->getStatusCode());
            $this->assertSame('License revoked.', $exception->getMessage());
        }
    }

    public function test_runtime_retries_cached_invalid_result_after_key_configuration_changes(): void
    {
        // Write a genuine invalid cache entry first, then supply a valid reply.
        Http::fake(['*' => Http::sequence()
            ->push(['error' => true, 'message' => 'Old key invalid.'])
            ->push($this->validReply())]);
        try { SystemIntegrityService::check(); } catch (Symfony\Component\HttpKernel\Exception\HttpException) {}
        $this->assertTrue(SystemIntegrityService::check());
        $this->assertDatabaseHas('service_health_logs', ['status' => 'valid']);
    }

    public function test_status_sends_only_hash_and_accepts_active_license(): void
    {
        Http::fake(['*' => Http::response(['exists' => true, 'status' => 'active'])]);
        $this->assertTrue(app(LicenseStatusService::class)->check()['valid']);
        Http::assertSent(fn ($request) => $request->method() === 'POST'
            && $request->url() === 'https://license.example.test/api/license/status'
            && $request->data() === [
                'license_key_hash' => hash('sha256', 'TEST-CODE'),
                'domain_url' => 'https://shop.example.test/admin',
                'item_id' => '51588129',
            ]);
    }

    public function test_status_returns_expiry_warning(): void
    {
        Http::fake(['*' => Http::response(['exists' => true, 'status' => 'expiring_soon', 'warning' => 'Renew soon.'])]);
        $result = app(LicenseStatusService::class)->check();
        $this->assertTrue($result['valid']);
        $this->assertSame('Renew soon.', $result['warning']);
    }

    public function test_status_rejects_revoked_and_unavailable_responses(): void
    {
        Http::fake(['*' => Http::sequence()->push(['exists' => true, 'status' => 'revoked'])->push([], 503)]);
        foreach (['revoked', 'unavailable'] as $expectedStatus) {
            $result = app(LicenseStatusService::class)->check();
            $this->assertFalse($result['valid']);
            $this->assertSame($expectedStatus, $result['status']);
        }
    }

    public function test_plugin_install_does_not_call_any_server_when_unconfigured(): void
    {
        config(['license.validator_url' => '']);
        try {
            app(App\Services\License\LicenseInstaller::class)->verify('sample', 'TEST-CODE', 'shop.example.test');
            $this->fail('Missing plugin server must be reported.');
        } catch (Exception $exception) {
            $this->assertStringContainsString('not configured', $exception->getMessage());
        }
        Http::assertNothingSent();
    }

    public function test_restoration_validates_before_saving_and_clears_config_cache(): void
    {
        Http::fake(['*' => Http::response($this->validReply())]);
        dacoto\EnvSet\Facades\EnvSet::shouldReceive('setKey')->once()->with('APPSECRET', 'TEST-CODE');
        dacoto\EnvSet\Facades\EnvSet::shouldReceive('save')->once();
        Illuminate\Support\Facades\Artisan::shouldReceive('call')->once()->with('config:clear')->andReturn(0);
        $request = Request::create('/restore-access', 'POST', ['purchase_code' => 'TEST-CODE']);
        $response = app(App\Http\Controllers\AccessRecoveryController::class)->restoreAccess($request);
        $this->assertSame(302, $response->getStatusCode());
        Http::assertSent(fn ($request) => $request['domain_url'] === 'https://shop.example.test/admin'
            && $request['item_id'] === '51588129');
    }

    public function test_restoration_does_not_save_an_invalid_validator_response(): void
    {
        Http::fake(['*' => Http::response(['error' => false])]);
        dacoto\EnvSet\Facades\EnvSet::shouldReceive('setKey')->never();
        dacoto\EnvSet\Facades\EnvSet::shouldReceive('save')->never();
        $request = Request::create('/restore-access', 'POST', ['purchase_code' => 'TEST-CODE']);
        $response = app(App\Http\Controllers\AccessRecoveryController::class)->restoreAccess($request);
        $this->assertStringContainsString('restore-access', $response->getTargetUrl());
        $this->assertTrue(session('errors')->has('purchase_code'));
    }

    public function test_installer_does_not_save_a_rejected_license(): void
    {
        Http::fake(['*' => Http::response(['error' => true, 'message' => 'Invalid key.'])]);
        dacoto\EnvSet\Facades\EnvSet::shouldReceive('save')->never();
        $request = Request::create('/install/purchase-code', 'POST', ['purchase_code' => 'TEST-CODE']);
        $view = app(App\Http\Controllers\SetupWizardController::class)->verifyLicenseKey($request);
        $this->assertSame('Invalid key.', $view->getData()['error']);
        Http::assertSent(fn ($request) => $request['item_id'] === '51588129');
    }

    private function completeLogin(): Request
    {
        Schema::create('settings', function ($table) {
            $table->id();
            $table->string('name');
            $table->text('value')->nullable();
        });
        $request = Request::create('/login', 'POST');
        $request->setLaravelSession(app('session.store'));
        $controller = new class extends LoginController {
            public function checkStatus(Request $request) { return $this->authenticated($request, new stdClass); }
        };
        $controller->checkStatus($request);

        return $request;
    }

    public function test_login_completion_stores_the_expiry_warning(): void
    {
        Http::fake(['*' => Http::response(['exists' => true, 'status' => 'expiring_soon', 'warning' => 'Renew soon.'])]);
        $request = $this->completeLogin();
        Http::assertSent(fn ($request) => $request->url() === 'https://license.example.test/api/license/status');
        $this->assertSame('Renew soon.', $request->session()->get('license_warning'));
        $this->assertNull($request->session()->get('license_renewal_available'));
    }

    public function test_login_completion_rejects_an_expired_license_and_offers_renewal(): void
    {
        Http::fake(['*' => Http::response(['exists' => true, 'status' => 'expired', 'warning' => 'License expired.'])]);
        try {
            $this->completeLogin();
            $this->fail('An expired license must block login.');
        } catch (Illuminate\Validation\ValidationException $exception) {
            $this->assertSame(['License expired.'], $exception->errors()['email']);
        }
        $this->assertTrue(app('session.store')->get('license_renewal_available'));
    }

    public function test_login_completion_rejects_when_the_status_server_is_unreachable(): void
    {
        Http::fake(['*' => Http::failedConnection()]);
        $this->expectException(Illuminate\Validation\ValidationException::class);
        $this->completeLogin();
    }

    private function configureRenewal(): void
    {
        config([
            'services.license_renewal.plans_url' => 'https://license.example.test/api/plans',
            'services.license_renewal.order_url' => 'https://license.example.test/api/license/renew/order',
            'services.license_renewal.verify_url' => 'https://license.example.test/api/license/renew/verify',
            'services.license_renewal.project_id' => 2,
        ]);
    }

    private function renewalPlan(int $id, int $projectId): array
    {
        return ['id' => $id, 'plan_name' => 'Annual', 'plan_price' => '4999.00', 'plan_duration' => 365,
            'project' => ['id' => $projectId, 'name' => 'Product '.$projectId]];
    }

    public function test_renewal_only_returns_plans_for_the_configured_project(): void
    {
        $this->configureRenewal();
        Http::fake(['https://license.example.test/api/plans' => Http::response(['data' => [
            $this->renewalPlan(10, 1), $this->renewalPlan(20, 2),
        ]])]);
        $plans = app(App\Services\LicenseRenewalService::class)->plans();
        $this->assertCount(1, $plans);
        $this->assertSame(20, $plans[0]['id']);
    }

    public function test_renewal_order_sends_the_installation_identity(): void
    {
        $this->configureRenewal();
        Http::fake([
            'https://license.example.test/api/plans' => Http::response(['data' => [$this->renewalPlan(20, 2)]]),
            'https://license.example.test/api/license/renew/order' => Http::response([
                'key_id' => 'rzp_test_123456', 'order_id' => 'order_123456', 'amount' => 499900, 'currency' => 'INR',
            ], 201),
        ]);
        $order = app(App\Services\LicenseRenewalService::class)->createOrder(20);
        $this->assertSame('order_123456', $order['order_id']);
        Http::assertSent(fn ($request) => $request->url() === 'https://license.example.test/api/license/renew/order'
            && $request['license_key_hash'] === hash('sha256', 'TEST-CODE')
            && $request['domain_url'] === 'https://shop.example.test/admin'
            && $request['item_id'] === '51588129'
            && $request['project_id'] === 2
            && $request['plan_id'] === 20);
    }

    public function test_renewal_verification_forwards_checkout_proof(): void
    {
        $this->configureRenewal();
        Http::fake(['https://license.example.test/api/license/renew/verify' => Http::response([
            'ok' => true, 'status' => 'renewed', 'message' => 'Renewed.',
        ])]);
        $result = app(App\Services\LicenseRenewalService::class)->verifyPayment(20, [
            'razorpay_order_id' => 'order_123456',
            'razorpay_payment_id' => 'pay_123456',
            'razorpay_signature' => str_repeat('a', 64),
        ]);
        $this->assertTrue($result['ok']);
        Http::assertSent(fn ($request) => $request->url() === 'https://license.example.test/api/license/renew/verify'
            && $request['license_key_hash'] === hash('sha256', 'TEST-CODE')
            && $request['plan_id'] === 20
            && $request['razorpay_order_id'] === 'order_123456');
    }

    public function test_renewal_routes_bypass_the_integrity_gate(): void
    {
        $this->app->instance('request', Request::create('/license/renewal/plans'));
        Http::fake(['*' => Http::response(['error' => true, 'message' => 'This purchase code has expired.'])]);
        $this->assertTrue(SystemIntegrityService::check());
        Http::assertNothingSent();
    }

    public function test_demo_masks_secrets_without_vendor_account_exceptions(): void
    {
        config(['app.demo_mode' => true]);
        $masked = App\Services\HelperService::maskPaymentConfig(['secret_key' => 'test-secret-value']);
        $this->assertNotSame('test-secret-value', $masked['secret_key']);
    }
}
