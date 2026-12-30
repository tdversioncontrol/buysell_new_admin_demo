<?php

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Facades\URL;

class AppUrlTest extends TestCase
{
    public function test_app_url_controls_routes_redirects_and_assets(): void
    {
        config(['app.url' => 'https://buysell.tdcatalog.com/admin']);
        URL::setRequest(\Illuminate\Http\Request::create('http://internal-host/login'));
        (new \App\Providers\AppServiceProvider($this->app))->boot();
        $this->assertSame('https://buysell.tdcatalog.com/admin/category', url('category'));
        $this->assertSame('https://buysell.tdcatalog.com/admin/logout', route('logout'));
        $this->assertSame('https://buysell.tdcatalog.com/admin/home', redirect('/home')->getTargetUrl());
        $this->assertStringStartsWith('https://buysell.tdcatalog.com/admin/assets/', \App\Support\AppUrl::asset('assets/js/custom/app-url.js'));
        $this->assertContains('category', \App\Support\AppUrl::configuration()['routePrefixes']);
    }

    public function test_changed_assets_get_new_versions_even_with_preserved_timestamps(): void
    {
        $relative = 'url-test-'.bin2hex(random_bytes(6)).'.js';
        $file = public_path($relative);
        try {
            file_put_contents($file, 'one');
            touch($file, 1600000000);
            $first = \App\Support\AppUrl::asset($relative);
            file_put_contents($file, 'two');
            touch($file, 1600000000);
            $second = \App\Support\AppUrl::asset($relative);
            $this->assertMatchesRegularExpression('/\\?v=[a-f0-9]{12}$/', $first);
            $this->assertNotSame($first, $second);
        } finally {
            if (is_file($file)) unlink($file);
        }
    }

    public function createApplication()
    {
        $app = require dirname(__DIR__, 2).'/bootstrap/app.php';
        $app->make(Kernel::class)->bootstrap();

        return $app;
    }

    public function test_browser_configuration_matches_laravel_routes_at_root_and_under_subdirectories(): void
    {
        foreach (['http://127.0.0.1:8000', 'https://buysell.tdcatalog.com/admin', 'https://example.test/shop/admin'] as $base) {
            URL::forceRootUrl($base);
            URL::forceScheme(parse_url($base, PHP_URL_SCHEME));
            $html = view('layouts.app-url')->render();
            preg_match('/baseUrl:\s*("[^"\r\n]+")/', $html, $matches);

            $this->assertSame($base.'/', json_decode($matches[1], true));
            $this->assertSame($base.'/category/4/subcategories', route('admin.categories.subcategories', 4));
            $this->assertSame($base.'/category/4/custom-fields', route('admin.categories.custom-fields', 4));
            $this->assertStringContainsString($base.'/assets/js/custom/app-url.js', $html);
        }
    }
}
