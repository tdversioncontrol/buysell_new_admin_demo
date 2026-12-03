<?php

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Facades\URL;

class AppUrlTest extends TestCase
{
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
            $this->assertSame($base.'/category/4/subcategories', route('category.subcategories', 4));
            $this->assertSame($base.'/category/4/custom-fields', route('category.custom-fields', 4));
            $this->assertStringContainsString($base.'/assets/js/custom/app-url.js', $html);
        }
    }
}
