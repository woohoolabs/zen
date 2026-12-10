<?php

declare(strict_types=1);

namespace WoohooLabs\Zen\Utils;

use WoohooLabs\Zen\Exception\ContainerException;

use function array_is_list;
use function dirname;
use function file_get_contents;
use function file_put_contents;
use function is_array;
use function is_file;
use function is_string;
use function json_decode;
use function json_encode;
use function rename;
use function strlen;
use function tempnam;
use function unlink;

/** @internal */
final class NamespaceCache
{
    /** @return list<string>|null */
    public static function read(string $path): ?array
    {
        if (!is_file($path)) {
            return null;
        }

        $contents = file_get_contents($path);
        if ($contents === false) {
            return null;
        }

        $classes = json_decode($contents);
        if (!is_array($classes) || !array_is_list($classes)) {
            return null;
        }
        foreach ($classes as $class) {
            if (!is_string($class)) {
                return null;
            }
        }

        return $classes;
    }

    /** @param list<string> $classes */
    public static function write(string $path, array $classes): void
    {
        $contents = json_encode($classes);
        if ($contents === false) {
            return;
        }

        $temporary = tempnam(dirname($path), "zen-");
        if ($temporary === false) {
            throw new ContainerException("Cannot create namespace cache file for '$path'");
        }
        try {
            if (file_put_contents($temporary, $contents) !== strlen($contents) || !rename($temporary, $path)) {
                throw new ContainerException("Cannot write namespace cache file '$path'");
            }
        } finally {
            if (is_file($temporary)) {
                unlink($temporary);
            }
        }
    }
}
