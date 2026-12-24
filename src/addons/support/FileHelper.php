<?php

declare(strict_types=1);

namespace think\addons\support;

use RuntimeException;

final class FileHelper
{
    public static function mkDir(string $dir): void
    {
        if (is_dir($dir)) {
            return;
        }
        if (!mkdir($dir, 0755, true) && !is_dir($dir)) {
            throw new RuntimeException(sprintf('Failed to create directory: %s', $dir));
        }
    }

    public static function readFile(string $filename): string
    {
        if (!is_file($filename)) {
            return '';
        }
        $content = file_get_contents($filename);
        if ($content === false) {
            throw new RuntimeException(sprintf('Failed to read file: %s', $filename));
        }
        return $content;
    }

    public static function writeFile(string $filename, string $content): void
    {
        if ($content === '') {
            throw new RuntimeException('Refusing to write empty content');
        }
        $dir = dirname($filename);
        self::mkDir($dir);

        $tmp = $dir . DIRECTORY_SEPARATOR . '.addons-' . bin2hex(random_bytes(8)) . '.tmp';
        try {
            if (file_put_contents($tmp, $content, LOCK_EX) === false) {
                throw new RuntimeException(sprintf('Failed to write file: %s', $tmp));
            }
            if (!rename($tmp, $filename)) {
                throw new RuntimeException(sprintf('Failed to replace file: %s', $filename));
            }
        } finally {
            if (is_file($tmp)) {
                unlink($tmp);
            }
        }
    }

    public static function delFile(string $filename): bool
    {
        return is_file($filename) && unlink($filename);
    }

    public static function delDir(string $dir): bool
    {
        if (!is_dir($dir)) {
            return false;
        }
        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($dir, \RecursiveDirectoryIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST
        );
        foreach ($iterator as $file) {
            if ($file->isDir() ? !rmdir($file->getPathname()) : !unlink($file->getPathname())) {
                return false;
            }
        }
        return rmdir($dir);
    }

    public static function getFileExt(string $filename): string
    {
        return strtolower(pathinfo($filename, PATHINFO_EXTENSION));
    }

    public static function safePath(string $base, string $relative): string
    {
        if (str_contains($relative, "\0") || str_starts_with($relative, '/') || preg_match('/^[A-Za-z]:/', $relative) === 1) {
            throw new RuntimeException(sprintf('Unsafe path: %s', $relative));
        }
        $base = rtrim($base, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
        $path = realpath($base . $relative);
        if ($path === false || !str_starts_with($path, realpath($base) ?: $base)) {
            throw new RuntimeException(sprintf('Path escapes base directory: %s', $relative));
        }
        return $path;
    }
}
