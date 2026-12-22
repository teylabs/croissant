<?php

namespace Tey\Croissant\Renderers;

use RuntimeException;

/** Croissant's scratch folder, and rendered bytes as a file for a moment (a media library add wants a path). The caller unlinks the file in a `finally`. */
final class PdfFiles
{
    /** `storage/framework/mpdf` in a Laravel app, else a `croissant` folder in the system's temp directory. */
    public static function directory(): string
    {
        return function_exists('storage_path') ? storage_path('framework/mpdf') : sys_get_temp_dir().DIRECTORY_SEPARATOR.'croissant';
    }

    /** Writes the bytes to a new file in `$directory` (default: directory()), made on first use so a fresh worker never fails on a missing folder. */
    public static function temporary(string $bytes, ?string $directory = null): string
    {
        $directory ??= self::directory();
        if (! is_dir($directory) && ! @mkdir($directory, 0775, true) && ! is_dir($directory)) {
            throw new RuntimeException('Croissant could not make its temporary folder.');
        }
        $path = $directory.DIRECTORY_SEPARATOR.bin2hex(random_bytes(16)).'.pdf';
        if (file_put_contents($path, $bytes) === false) {
            throw new RuntimeException('Croissant could not write a temporary PDF.');
        }

        return $path;
    }
}
