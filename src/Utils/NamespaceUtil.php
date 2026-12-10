<?php

declare(strict_types=1);

namespace WoohooLabs\Zen\Utils;

use ReflectionClass;
use ReflectionException;
use WoohooLabs\Zen\Exception\ContainerException;

use function file_exists;
use function getenv;
use function hash;
use function is_dir;
use function is_writable;
use function serialize;
use function str_replace;
use function strlen;
use function substr;
use function substr_compare;
use function trim;

use const DIRECTORY_SEPARATOR;
use const PHP_VERSION_ID;

class NamespaceUtil
{
    /**
     * @return array<int, string>
     */
    public static function getClassesInPsr4Namespace(string $namespace, bool $recursive, bool $onlyInstantiable): array
    {
        /** @var array<string, array<string, string>>|null $psr4Prefixes */
        static $psr4Prefixes = null;
        if ($psr4Prefixes === null) {
            /** @var array<string, array<string, string>> $psr4Prefixes */
            $psr4Prefixes = require self::getPsr4AutoloaderPath();
        }

        $namespace = trim($namespace, "\\");
        $namespacePrefix = self::getBestMatchingPsr4Prefix($psr4Prefixes, $namespace . "\\");
        if ($namespacePrefix === "") {
            return [];
        }

        $namespacePostfix = substr($namespace, strlen($namespacePrefix));
        $prefixPaths = $psr4Prefixes[$namespacePrefix];

        $directory = getenv("ZEN_NAMESPACE_CACHE_DIR");
        $cachePath = null;
        if ($directory !== false && $directory !== "") {
            $key = [1, PHP_VERSION_ID, $namespace, $namespacePrefix, $prefixPaths, $recursive, $onlyInstantiable];
            $cachePath = $directory . DIRECTORY_SEPARATOR . hash("sha256", serialize($key)) . ".json";
            $cached = NamespaceCache::read($cachePath);
            if ($cached !== null) {
                return $cached;
            }
            if (!is_dir($directory) || !is_writable($directory)) {
                throw new ContainerException("Namespace cache directory '$directory' must exist and be writable");
            }
        }

        $classNames = [];
        foreach ($prefixPaths as $prefixPath) {
            $postfixPath = str_replace("\\", DIRECTORY_SEPARATOR, $namespacePostfix);
            $path = $prefixPath . DIRECTORY_SEPARATOR . ($postfixPath !== "" ? $postfixPath . DIRECTORY_SEPARATOR : "");
            if (!is_dir($path)) {
                continue;
            }
            $pathLength = strlen($path);

            foreach (FileSystemUtil::getPhpFilesInPath($path, $recursive) as $file) {
                $fileName = substr($file, $pathLength, -4);
                $className = str_replace(DIRECTORY_SEPARATOR, "\\", $fileName);
                $fqClassName = $namespace . "\\" . $className;

                if ($onlyInstantiable) {
                    try {
                        $reflectionClass = new ReflectionClass($fqClassName);
                        if ($reflectionClass->isInstantiable()) {
                            $classNames[] = $fqClassName;
                        }
                    } catch (ReflectionException) {
                        continue;
                    }
                } else {
                    $classNames[] = $fqClassName;
                }
            }
        }

        if ($cachePath !== null) {
            NamespaceCache::write($cachePath, $classNames);
        }

        return $classNames;
    }

    private static function getPsr4AutoloaderPath(): string
    {
        $paths = [
            __DIR__ . "/../../../../composer/autoload_psr4.php",
            __DIR__ . "/../../vendor/composer/autoload_psr4.php",
            __DIR__ . "/../vendor/composer/autoload_psr4.php",
        ];

        foreach ($paths as $file) {
            if (file_exists($file)) {
                return $file;
            }
        }

        throw new ContainerException("PSR-4 autoloader file can not be found!");
    }

    /**
     * @param array<string, array<string, string>> $psr4Prefixes
     */
    private static function getBestMatchingPsr4Prefix(array $psr4Prefixes, string $namespace): string
    {
        $maxLength = 0;
        $maxPrefix = "";

        foreach ($psr4Prefixes as $prefix => $path) {
            $prefixLength = strlen($prefix);

            if ($prefixLength > $maxLength && substr_compare($namespace, $prefix, 0, $prefixLength) === 0) {
                $maxPrefix = $prefix;
                $maxLength = $prefixLength;
            }
        }

        return $maxPrefix;
    }
}
