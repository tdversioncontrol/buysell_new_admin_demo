<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Spatie\Image\Image;
use Symfony\Component\HttpFoundation\Response;

class MediaResizeController extends Controller
{
    const WIDTH_FLOOR = 10;
    const WIDTH_CEILING = 3840;

    const HEIGHT_FLOOR = 10;
    const HEIGHT_CEILING = 3840;

    const QUALITY_FLOOR = 10;
    const QUALITY_CEILING = 100;
    const CACHE_FOLDER = 'image-cache';

    const SUPPORTED_EXTENSIONS = ['jpg', 'jpeg', 'png', 'gif', 'webp'];

    public function renderResized(Request $request, string $path)
    {
        $path = $this->cleanPath($path);
        if ($path === null) {
            abort(400, 'Invalid path');
        }

        $disk = Storage::disk('public');
        if (!$disk->exists($path)) {
            abort(404);
        }

        // Videos, PDFs etc. also live under /storage and reach this route whenever the
        // web server/CDN forwards the request to PHP. Serve them as-is with their real
        // MIME type (BinaryFileResponse handles Range requests, needed for video seeking).
        if (!in_array(strtolower(pathinfo($path, PATHINFO_EXTENSION)), self::SUPPORTED_EXTENSIONS, true)) {
            while (ob_get_level() > 0) {
                ob_end_clean();
            }

            return response()->file($disk->path($path), [
                'Content-Type' => $disk->mimeType($path) ?: 'application/octet-stream',
                'Cache-Control' => 'public, max-age=31536000, immutable',
            ]);
        }

        $width = $request->query('w');
        $height = $request->query('h');
        $quality = $request->query('q');

        $width = $width !== null ? max(self::WIDTH_FLOOR, min(self::WIDTH_CEILING, (int) $width)) : null;
        $height = $height !== null ? max(self::HEIGHT_FLOOR, min(self::HEIGHT_CEILING, (int) $height)) : null;
        $quality = $quality !== null ? max(self::QUALITY_FLOOR, min(self::QUALITY_CEILING, (int) $quality)) : null;

        if ($width === null && $height === null && $quality === null) {
            return $this->streamFile($disk->path($path), $this->resolveMimeType($path));
        }

        $cacheKey = md5($path . '_w' . ($width ?? '') . '_h' . ($height ?? '') . '_q' . ($quality ?? ''));
        // Keep the source format: re-encoding PNG/WebP/GIF as JPEG drops the alpha
        // channel, so transparent areas come out black.
        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        $extension = $extension === 'jpeg' ? 'jpg' : $extension;
        $mime = $this->resolveMimeType($path);
        $cachePath = self::CACHE_FOLDER . '/' . $cacheKey . '.' . $extension;

        if ($disk->exists($cachePath)) {
            return $this->streamFile($disk->path($cachePath), $mime);
        }

        $sourcePath = $disk->path($path);

        [$originalWidth, $originalHeight] = @getimagesize($sourcePath) ?: [null, null];

        $disk->makeDirectory(self::CACHE_FOLDER);
        $destination = $disk->path($cachePath);

        $image = Image::load($sourcePath);

        if ($width !== null && $originalWidth !== null && $width < $originalWidth) {
            $image->width($width);
        }
        
        if ($height !== null && $originalHeight !== null && $height < $originalHeight) {
            $image->height($height);
        }

        if ($quality !== null) {
            $image->quality($quality);
        }

        $image->save($destination);

        return $this->streamFile($destination, $mime);
    }

    private function cleanPath(string $path): ?string
    {
        $path = ltrim($path, '/');

        if (str_contains($path, "\0")) {
            return null;
        }

        if (str_contains($path, '..') || str_contains($path, '\\')) {
            return null;
        }

        if (!preg_match('#^[A-Za-z0-9_\-./]+$#', $path)) {
            return null;
        }

        return $path;
    }

    private function resolveMimeType(string $path): string
    {
        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));

        return match ($extension) {
            'png' => 'image/png',
            'gif' => 'image/gif',
            'webp' => 'image/webp',
            'jpg', 'jpeg' => 'image/jpeg',
            default => 'application/octet-stream',
        };
    }

    private function streamFile(string $filePath, string $mime): Response
    {
        while (ob_get_level() > 0) {
            ob_end_clean();
        }

        return response()->stream(function () use ($filePath) {
            readfile($filePath);
        }, 200, [
            'Content-Type' => $mime,
            'Content-Length' => filesize($filePath),
            'Cache-Control' => 'public, max-age=31536000, immutable',
        ]);
    }
}
