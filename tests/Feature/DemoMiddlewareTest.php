<?php

use App\Http\Middleware\DemoMiddleware;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Auth;

class DemoMiddlewareTest extends TestCase
{
    public function createApplication()
    {
        $app = require dirname(__DIR__, 2).'/bootstrap/app.php';
        $app->make(Kernel::class)->bootstrap();

        return $app;
    }

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.demo_mode' => true]);
        Auth::shouldReceive('user')->andReturn((object) ['mobile' => '9876598765']);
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
}
