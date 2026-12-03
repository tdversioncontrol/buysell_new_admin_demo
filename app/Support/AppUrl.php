<?php

namespace App\Support;

class AppUrl
{
    public static function configuration(): array
    {
        $prefixes = [];
        foreach (app('router')->getRoutes() as $route) {
            $prefix = explode('/', trim($route->uri(), '/'))[0];
            if ($prefix !== '' && !str_contains($prefix, '{')) $prefixes[$prefix] = $prefix;
        }

        return ['baseUrl' => rtrim(url('/'), '/').'/', 'routePrefixes' => array_values($prefixes)];
    }

    public static function asset(string $path): string
    {
        $url = asset($path);
        $file = public_path(ltrim($path, '/'));
        if (preg_match('/\.(?:js|css)$/i', $path) && is_file($file)) {
            return $url.'?v='.substr(hash_file('sha256', $file), 0, 12);
        }

        return $url;
    }
}
