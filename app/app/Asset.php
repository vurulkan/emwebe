<?php

namespace App;

/**
 * Versioned public asset URLs, so browsers fetch a file again as soon as it changes.
 */
final class Asset
{
    public static function url(string $path): string
    {
        $file = public_path(ltrim($path, '/'));

        return is_file($file) ? $path.'?v='.filemtime($file) : $path;
    }
}
