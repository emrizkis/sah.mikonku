<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class MediaController extends Controller
{
    /**
     * @var list<string>
     */
    private const ALLOWED_PREFIXES = [
        'images/backgrounds/',
        'images/og/',
        'images/couples/',
        'images/banks/',
        'audio/',
    ];

    public function __invoke(string $path): BinaryFileResponse
    {
        $cleanPath = ltrim($path, '/');

        if (! $this->isSafeManagedPath($cleanPath)) {
            abort(404);
        }

        $disk = Storage::disk((string) config('wedding.uploads.disk', 'public'));

        if (! $disk->exists($cleanPath)) {
            abort(404);
        }

        $fullPath = $disk->path($cleanPath);
        $realRoot = realpath($disk->path(''));
        $realFile = realpath($fullPath);

        if ($realRoot === false || $realFile === false || ! str_starts_with($realFile, $realRoot.DIRECTORY_SEPARATOR)) {
            abort(404);
        }

        return response()->file($realFile, [
            'Cache-Control' => 'public, max-age=2592000',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function isSafeManagedPath(string $path): bool
    {
        if (str_contains($path, '..') || str_contains($path, '\\') || str_contains($path, "\0")) {
            return false;
        }

        foreach (self::ALLOWED_PREFIXES as $prefix) {
            if (str_starts_with($path, $prefix) && preg_match('/^[a-zA-Z0-9\/._-]+$/', $path) === 1) {
                return true;
            }
        }

        return false;
    }
}
