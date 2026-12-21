<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class StorageHelper
{
    public static function putPrivateFile(UploadedFile $file, string $directory, string $disk = 'local'): string
    {
        $storedPath = $file->store($directory, $disk);

        if ($storedPath === false) {
            throw new RuntimeException('Failed to store private file.');
        }

        return $storedPath;
    }

    public static function temporaryUrl(string $path, \DateTimeInterface $expiresAt, string $disk = 'local'): string
    {
        return Storage::disk($disk)->temporaryUrl($path, $expiresAt);
    }

    /**
     * Public URL for a stored path on the public disk; absolute URLs are returned unchanged.
     */
    public static function publicUrl(?string $pathOrUrl, string $disk = 'public'): ?string
    {
        if ($pathOrUrl === null || $pathOrUrl === '') {
            return null;
        }

        if (preg_match('#^(https?:)?//#i', $pathOrUrl) === 1 || str_starts_with($pathOrUrl, '/')) {
            return $pathOrUrl;
        }

        return Storage::disk($disk)->url($pathOrUrl);
    }
}
