<?php

declare(strict_types=1);

namespace WoohooLabs\Zen\Tests\Utils;

use PHPUnit\Framework\TestCase;
use WoohooLabs\Zen\Tests\RuntimeContainerTest;
use WoohooLabs\Zen\Utils\NamespaceUtil;

use function bin2hex;
use function file_put_contents;
use function getenv;
use function glob;
use function mkdir;
use function putenv;
use function random_bytes;
use function rmdir;
use function sys_get_temp_dir;
use function unlink;

final class NamespaceCacheTest extends TestCase
{
    public function testCacheIsScopedToTheReleaseAndDiscoveryOptions(): void
    {
        $namespace = "WoohooLabs\\Zen\\Tests";
        $previous = getenv("ZEN_NAMESPACE_CACHE_DIR");
        $path = sys_get_temp_dir() . "/zen-" . bin2hex(random_bytes(8));
        mkdir($path);
        mkdir($path . "/next");

        try {
            putenv("ZEN_NAMESPACE_CACHE_DIR=$path");
            $classes = NamespaceUtil::getClassesInPsr4Namespace($namespace, false, true);
            self::assertContains(RuntimeContainerTest::class, $classes);
            $files = glob($path . "/*.json");
            self::assertCount(1, $files);

            file_put_contents($files[0], "[]");
            self::assertSame([], NamespaceUtil::getClassesInPsr4Namespace($namespace, false, true));
            self::assertContains(RuntimeContainerTest::class, NamespaceUtil::getClassesInPsr4Namespace($namespace, false, false));

            putenv("ZEN_NAMESPACE_CACHE_DIR=$path/next");
            self::assertSame($classes, NamespaceUtil::getClassesInPsr4Namespace($namespace, false, true));

            putenv("ZEN_NAMESPACE_CACHE_DIR=$path");
            file_put_contents($files[0], "[42]");
            self::assertSame($classes, NamespaceUtil::getClassesInPsr4Namespace($namespace, false, true));
        } finally {
            putenv($previous === false ? "ZEN_NAMESPACE_CACHE_DIR" : "ZEN_NAMESPACE_CACHE_DIR=$previous");
            foreach ([...glob($path . "/*.json"), ...glob($path . "/next/*.json")] as $file) {
                unlink($file);
            }
            rmdir($path . "/next");
            rmdir($path);
        }
    }
}
