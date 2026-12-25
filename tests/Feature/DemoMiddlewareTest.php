<?php

use App\Http\Middleware\DemoMiddleware;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Auth;

class DemoMiddlewareTest extends TestCase
{
    private object $customer;

    public function createApplication()
    {
        $app = require dirname(__DIR__, 2).'/bootstrap/app.php';
        $app->make(Kernel::class)->bootstrap();

        return $app;
    }

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.demo_mode' => true, 'app.demo_user_mobile' => '9999999999']);
        $this->customer = new class {
            public string $mobile = '9999999999';
            public string $email = '';
            public string $role = 'User';

            public function hasRole(string $role): bool
            {
                return $role === $this->role;
            }
        };
        Auth::shouldReceive('user')->andReturnUsing(fn () => $this->customer);
    }

    public function test_named_logout_is_allowed_under_admin_with_query_parameters(): void
    {
        foreach (['/logout', '/admin/logout', '/admin/logout?source=menu'] as $url) {
            $request = Request::create($url, 'POST');
            $route = new Route('POST', 'logout', ['as' => 'logout']);
            $request->setRouteResolver(fn () => $route);
            $response = (new DemoMiddleware())->handle($request, fn () => response('signed out'));

            $this->assertSame('signed out', $response->getContent(), $url);
        }
    }

    public function test_api_logout_exclusion_ignores_base_directory_and_query_string(): void
    {
        $request = Request::create('https://example.test/admin/api/logout?source=web', 'POST', [], [], [], [
            'SCRIPT_NAME' => '/admin/index.php',
            'SCRIPT_FILENAME' => '/var/www/admin/index.php',
            'PHP_SELF' => '/admin/index.php',
        ]);
        $this->assertSame('/admin', $request->getBaseUrl());
        $response = (new DemoMiddleware())->handle($request, fn () => response('signed out'));

        $this->assertSame('signed out', $response->getContent());
    }

    public function test_demo_mode_still_blocks_other_admin_writes(): void
    {
        $request = Request::create('/blog', 'POST', [], [], [], ['HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest']);
        $response = (new DemoMiddleware())->handle($request, function () {
            $this->fail('Protected writes must remain blocked in demo mode.');
        });

        $this->assertTrue($response->getData()->error);
        $this->assertSame(112, $response->getData()->code);
    }

    public function test_previous_demo_number_is_now_an_ordinary_customer(): void
    {
        $this->customer->mobile = '9876598765';
        $request = Request::create('/api/update-profile', 'POST');
        $response = (new DemoMiddleware())->handle($request, fn () => response('allowed'));

        $this->assertSame('allowed', $response->getContent());
    }

    public function test_demo_number_can_be_changed_from_configuration(): void
    {
        config(['app.demo_user_mobile' => '9876598765']);
        $request = Request::create('/api/update-profile', 'POST');
        $response = (new DemoMiddleware())->handle($request, fn () => response('allowed'));

        $this->assertSame('allowed', $response->getContent());
    }

    public function test_separate_real_admin_keeps_write_access_in_demo_mode(): void
    {
        config(['installer.admin_area.user.email' => 'demoadmin@buysell.com']);
        $this->customer->email = 'admin@buysell.com';
        $this->customer->role = 'Super Admin';
        $this->customer->mobile = '1234567890';

        $request = Request::create('/settings/store', 'POST', [], [], [], ['HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest']);
        $response = (new DemoMiddleware())->handle($request, fn () => response('allowed'));

        $this->assertSame('allowed', $response->getContent());
    }

    public function test_demo_admin_account_stays_read_only_in_demo_mode(): void
    {
        config(['installer.admin_area.user.email' => 'demoadmin@buysell.com']);
        $this->customer->email = 'demoadmin@buysell.com';
        $this->customer->role = 'Super Admin';
        $this->customer->mobile = '1234567890';

        $request = Request::create('/settings/store', 'POST', [], [], [], ['HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest']);
        $response = (new DemoMiddleware())->handle($request, function () {
            $this->fail('The demo admin account must stay read-only in demo mode.');
        });

        $this->assertTrue($response->getData()->error);
        $this->assertSame(112, $response->getData()->code);
    }

    public function test_demo_masking_is_disabled_for_separate_real_admin(): void
    {
        config(['installer.admin_area.user.email' => 'demoadmin@buysell.com']);
        $this->customer->email = 'admin@buysell.com';
        $this->customer->role = 'Super Admin';
        $this->customer->mobile = '1234567890';

        $this->assertFalse(App\Services\HelperService::demoMaskingEnabled());
        $this->assertSame(
            'test-secret-value',
            App\Services\HelperService::maskPaymentConfig(['secret_key' => 'test-secret-value'])['secret_key']
        );
    }

    public function test_demo_admin_account_is_detected_as_demo_admin(): void
    {
        config(['installer.admin_area.user.email' => 'demoadmin@buysell.com']);
        $demoAdmin = new class {
            public string $email = 'DemoAdmin@buysell.com';
        };

        $this->assertTrue(App\Services\HelperService::isDemoAdminUser($demoAdmin));
        $this->assertFalse(App\Services\HelperService::isDemoAdminUser(new class {
            public string $email = 'admin@buysell.com';
        }));
    }
}
