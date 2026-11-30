<?php

declare(strict_types=1);

namespace App\Contracts\Services;

use Illuminate\Http\UploadedFile;

interface MediaStorageContract
{
    public function store(UploadedFile $file, string $directory, ?string $existingPath = null): string;

    public function deleteIfLocal(?string $path): void;

    public function url(?string $path): ?string;

    public function absoluteUrl(?string $path, ?string $hostOverride = null): ?string;
}
