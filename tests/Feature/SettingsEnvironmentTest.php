<?php

use App\Http\Controllers\SettingController;
use App\Models\Setting;
use App\Services\HelperService;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

#[RunTestsInSeparateProcesses]
#[PreserveGlobalState(false)]
class SettingsEnvironmentTest extends TestCase
{
    private string $envDirectory;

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
            'app.demo_mode' => false,
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
            'cache.default' => 'array',
        ]);
        $this->envDirectory = storage_path('framework/testing/settings-env-'.bin2hex(random_bytes(6)));
        mkdir($this->envDirectory, 0777, true);
        $this->app->useEnvironmentPath($this->envDirectory);
        $this->app->loadEnvironmentFrom('.env');
        file_put_contents($this->envPath(), "# Live configuration\nAPP_URL=\"https://buysell.tdcatalog.com/admin\"\nMAIL_HOST=\"old.example.test\"\n");

        Schema::create('settings', function ($table) {
            $table->id();
            $table->string('name')->unique();
            $table->text('value')->nullable();
            $table->string('type');
            $table->timestamps();
        });
    }

    protected function tearDown(): void
    {
        if (isset($this->envDirectory)) {
            unlink($this->envPath());
            rmdir($this->envDirectory);
        }
        parent::tearDown();
    }

    private function envPath(): string
    {
        return $this->envDirectory.'/.env';
    }

    public function test_env_updates_preserve_comments_unrelated_credentials_and_line_endings(): void
    {
        $original = "# Production settings\r\n\r\n# An example: KEY=value\r\nAPP_URL=\"https://example.test/admin\"\r\nPRIVATE_KEY=\"first line\r\nMAIL_HOST=part-of-private-key\r\nsecond=line\"\r\nMAIL_HOST = old.example.test # SMTP host\r\n";
        file_put_contents($this->envPath(), $original);

        $this->assertTrue(HelperService::changeEnv(['MAIL_HOST' => 'new.example.test', 'MAIL_PORT' => 587]));
        $expected = str_replace('old.example.test', '"new.example.test"', $original).'MAIL_PORT="587"'."\r\n";
        $this->assertSame($expected, file_get_contents($this->envPath()));
    }

    public function test_env_values_round_trip_without_losing_quotes_dollars_or_equals(): void
    {
        $password = 'secret"$value\path=with#hash';
        HelperService::changeEnv(['MAIL_PASSWORD' => $password, 'MAIL_HOST' => 'smtp.example.test']);
        $parsed = \Dotenv\Dotenv::parse(file_get_contents($this->envPath()));

        $this->assertSame($password, $parsed['MAIL_PASSWORD']);
        $this->assertSame('smtp.example.test', $parsed['MAIL_HOST']);
        $this->assertFalse(HelperService::changeEnv([]));
    }

    public function test_multiline_assignment_can_be_updated_without_leaving_old_lines(): void
    {
        file_put_contents($this->envPath(), "APP_NAME=\"old\nname\"\n# Keep this\nMAIL_HOST=old.example.test\n");
        HelperService::changeEnv(['APP_NAME' => 'TDBuysell']);

        $this->assertSame("APP_NAME=\"TDBuysell\"\n# Keep this\nMAIL_HOST=old.example.test\n", file_get_contents($this->envPath()));
    }

    public function test_currency_save_under_admin_preserves_environment_and_unrelated_settings(): void
    {
        Setting::insert([
            ['name' => 'free_ad_duration_days', 'value' => '30', 'type' => 'string'],
            ['name' => 'refer_earn_enabled', 'value' => '1', 'type' => 'string'],
        ]);
        $before = file_get_contents($this->envPath());
        $this->saveSettings([
            'currency_iso_code' => 'INR',
            'currency_symbol' => '₹',
            'currency_symbol_position' => 'left',
            'decimal_places' => '2',
            'thousand_separator' => ',',
            'decimal_separator' => '.',
        ]);

        $this->assertSame('₹', Setting::getValue('currency_symbol'));
        $this->assertSame('INR', Setting::getValue('currency_iso_code'));
        $this->assertSame('30', Setting::getValue('free_ad_duration_days'));
        $this->assertSame('1', Setting::getValue('refer_earn_enabled'));
        $this->assertSame($before, file_get_contents($this->envPath()));
    }

    public function test_mail_save_only_updates_submitted_environment_fields(): void
    {
        config(['mail.port' => 2525]);
        $this->saveSettings(['mail_host' => 'smtp.example.test']);

        $this->assertSame(
            "# Live configuration\nAPP_URL=\"https://buysell.tdcatalog.com/admin\"\nMAIL_HOST=\"smtp.example.test\"\n",
            file_get_contents($this->envPath())
        );
    }

    public function test_free_ad_settings_can_still_enable_unlimited_duration(): void
    {
        $this->saveSettings(['free_ad_unlimited' => '1']);

        $this->assertSame('1', Setting::getValue('free_ad_unlimited'));
        $this->assertSame('unlimited', Setting::getValue('free_ad_duration_days'));
    }

    public function test_referral_settings_can_still_be_explicitly_disabled(): void
    {
        Setting::create(['name' => 'refer_earn_enabled', 'value' => '1', 'type' => 'string']);
        $this->saveSettings(['refer_earn_enabled' => '0']);

        $this->assertSame('0', Setting::getValue('refer_earn_enabled'));
    }

    public function test_api_docs_schema_url_includes_admin_base_path(): void
    {
        \Illuminate\Support\Facades\URL::forceRootUrl('https://example.test/admin');
        \Illuminate\Support\Facades\URL::forceScheme('https');
        $html = view('vendor.scramble.docs', ['spec' => [], 'config' => collect()])->render();

        $this->assertStringContainsString('window.apiSpecUrl = '.json_encode('https://example.test/admin/docs/api.json'), $html);
    }

    private function saveSettings(array $data): void
    {
        // ResponseService sends and exits in production; intercept only its output.
        // The actual route, validation, controller, database and env writer run here.
        $responses = Mockery::mock('alias:App\Services\ResponseService');
        $responses->shouldReceive('noPermissionThenSendJson')->once()->with('settings-update')->andReturnTrue();
        $responses->shouldReceive('successResponse')->once()->with('Settings Updated Successfully');
        $responses->shouldNotReceive('errorResponse');
        $responses->shouldNotReceive('validationError');

        $request = Request::create('https://example.test/admin/settings/store', 'POST', $data, [], [], [
            'SCRIPT_NAME' => '/admin/index.php',
            'SCRIPT_FILENAME' => '/var/www/admin/index.php',
            'PHP_SELF' => '/admin/index.php',
        ]);
        $this->app->instance('request', $request);
        $this->assertSame('/admin', $request->getBaseUrl());
        $route = $this->app['router']->getRoutes()->match($request);
        $this->assertSame('store', $route->getActionMethod());
        $this->assertInstanceOf(SettingController::class, $route->getController());
        $request->setRouteResolver(fn () => $route);
        $route->getController()->store($request);
    }
}
