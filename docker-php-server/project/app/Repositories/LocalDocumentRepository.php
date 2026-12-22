<?php

namespace App\Repositories;

use App\Contracts\DocumentRepositoryInterface;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

/**
 * Local filesystem implementation of DocumentRepositoryInterface.
 * Stores files under storage/app/document-templates/.
 */
class LocalDocumentRepository implements DocumentRepositoryInterface
{
    private string $baseDir;

    public function __construct(?string $baseDir = null)
    {
        $raw = $baseDir ?? storage_path('app' . DIRECTORY_SEPARATOR . 'document-templates');
        $this->baseDir = rtrim(str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $raw), DIRECTORY_SEPARATOR);
    }

    public function storeFile(UploadedFile $file, string $directory = ''): string
    {
        $safeDir = $this->sanitizeRelativePath($directory);
        $targetDir = $safeDir !== ''
            ? $this->baseDir . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $safeDir)
            : $this->baseDir;

        File::ensureDirectoryExists($targetDir);

        $extension = $file->getClientOriginalExtension();
        $filename = Str::uuid()->toString() . ($extension !== '' ? '.' . strtolower($extension) : '');
        $destination = $targetDir . DIRECTORY_SEPARATOR . $filename;

        $content = file_get_contents($file->getRealPath());
        file_put_contents($destination, $content !== false ? $content : '');

        return $safeDir !== '' ? $safeDir . '/' . $filename : $filename;
    }

    public function getPath(string $relativePath): string
    {
        $safe = $this->sanitizeRelativePath($relativePath);
        return $this->baseDir . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $safe);
    }

    public function exists(string $relativePath): bool
    {
        if (trim($relativePath) === '') {
            return false;
        }

        $path = $this->getPath($relativePath);
        return is_file($path);
    }

    public function delete(string $relativePath): bool
    {
        if (!$this->exists($relativePath)) {
            return false;
        }

        return @unlink($this->getPath($relativePath));
    }

    private function sanitizeRelativePath(string $path): string
    {
        $normalized = str_replace('\\', '/', trim($path));
        $segments = array_filter(
            explode('/', $normalized),
            static fn (string $segment): bool => $segment !== '' && $segment !== '.' && $segment !== '..'
        );

        return implode('/', $segments);
    }
}
