<?php

namespace App\Contracts;

use Illuminate\Http\UploadedFile;

/**
 * Interim document storage boundary (MK-08).
 * Ready to be swapped to SYS-12 central document repository implementation later.
 */
interface DocumentRepositoryInterface
{
    /**
     * Store an uploaded file or raw content path and return its relative storage key.
     */
    public function storeFile(UploadedFile $file, string $directory = ''): string;

    /**
     * Resolve the absolute filesystem path for a stored key.
     */
    public function getPath(string $relativePath): string;

    /**
     * Check whether the stored file exists.
     */
    public function exists(string $relativePath): bool;

    /**
     * Delete the stored file if it exists.
     */
    public function delete(string $relativePath): bool;
}
