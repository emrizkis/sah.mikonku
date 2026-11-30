<?php

declare(strict_types=1);

namespace App\Services;

use App\Contracts\Services\MediaStorageContract;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class MediaStorageService implements MediaStorageContract
{
    /**
     * Only paths inside these managed directories may ever be deleted locally.
     *
     * @var list<string>
     */
    private const ALLOWED_PREFIXES = [
        'images/backgrounds/',
        'images/og/',
        'images/couples/',
        'images/banks/',
        'audio/',
    ];

    public function __construct(
        private readonly string $disk,
    ) {}

    public function store(UploadedFile $file, string $directory, ?string $existingPath = null): string
    {
        $cleanDir = trim($directory, '/');
        $extension = strtolower($file->guessExtension() ?: $file->getClientOriginalExtension() ?: 'bin');
        $filename = Str::uuid()->toString().'.'.$extension;
        $storedPath = $file->storeAs($cleanDir, $filename, $this->disk);

        if ($existingPath !== null && $existingPath !== $storedPath) {
            $this->deleteIfLocal($existingPath);
        }

        return (string) $storedPath;
    }

    public function deleteIfLocal(?string $path): void
    {
        if ($path === null || trim($path) === '' || $this->isExternalUrl($path)) {
            return;
        }

        if (! $this->isSafeManagedPath($path)) {
            return;
        }

        Storage::disk($this->disk)->delete($path);
    }

    public function url(?string $path): ?string
    {
        if ($path === null || trim($path) === '') {
            return null;
        }

        $trimmed = trim($path);

        if ($this->isExternalUrl($trimmed)) {
            return $trimmed;
        }

        if (! $this->isSafeManagedPath($trimmed)) {
            return null;
        }

        return '/storage/'.ltrim($trimmed, '/');
    }

    public function absoluteUrl(?string $path, ?string $hostOverride = null): ?string
    {
        $url = $this->url($path);

        if ($url === null || $this->isExternalUrl($url)) {
            return $url;
        }

        $scheme = (string) config('wedding.scheme', 'http');
        $host = $hostOverride ?? (string) config('wedding.domains.invitation');
        $port = (string) config('wedding.port', '');
        $portSuffix = ($port !== '' && ! in_array($port, ['80', '443'], true)) ? ":{$port}" : '';

        return "{$scheme}://{$host}{$portSuffix}{$url}";
    }

    private function isExternalUrl(string $path): bool
    {
        return Str::startsWith($path, ['http://', 'https://']);
    }

    private function isSafeManagedPath(string $path): bool
    {
        if (str_contains($path, '..') || str_contains($path, '\\') || str_contains($path, "\0") || str_starts_with($path, '/')) {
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
