<?php

declare(strict_types=1);

namespace WoohooLabs\Zen\Tests\Config\Preload;

use PHPUnit\Framework\TestCase;
use WoohooLabs\Zen\Config\Preload\ClassPreload;
use WoohooLabs\Zen\Config\Preload\PreloadConfig;

class PreloadConfigTest extends TestCase
{
    public function testGetRelativeBasePathWhenEmpty(): void
    {
        $preloadConfig = PreloadConfig::create("");

        $relativeBasePath = $preloadConfig->getRelativeBasePath();

        $this->assertEquals("", $relativeBasePath);
    }

    public function testGetRelativeBasePathWhenNonEmpty(): void
    {
        $preloadConfig = PreloadConfig::create("/root");

        $relativeBasePath = $preloadConfig->getRelativeBasePath();

        $this->assertEquals("/root", $relativeBasePath);
    }

    public function testGetRelativeBasePathWhenBasePathHasTrailingSlash(): void
    {
        $preloadConfig = PreloadConfig::create("/root/");

        $relativeBasePath = $preloadConfig->getRelativeBasePath();

        $this->assertEquals("/root", $relativeBasePath);
    }

    public function testSetRelativeBasePath(): void
    {
        $preloadConfig = PreloadConfig::create("");

        $preloadConfig->setRelativeBasePath("/root/");

        $this->assertEquals("/root", $preloadConfig->getRelativeBasePath());
    }

    public function testGetPreloadedClassesWhenEmpty(): void
    {
        $preloadConfig = PreloadConfig::create("");

        $preloadedClasses = $preloadConfig->getPreloadedClasses();

        $this->assertSame([], $preloadedClasses);
    }

    public function testGetPreloadedClasses(): void
    {
        $preloadConfig = PreloadConfig::create("");

        $preloadConfig->setPreloadedClasses(
            [
                new ClassPreload(""),
            ]
        );

        $this->assertEquals(
            [
                new ClassPreload(""),
            ],
            $preloadConfig->getPreloadedClasses()
        );
    }

    public function testGetPreloadedFilesWhenEmpty(): void
    {
        $preloadConfig = PreloadConfig::create("");

        $preloadedFiles = $preloadConfig->getPreloadedFiles();

        $this->assertSame([], $preloadedFiles);
    }

    public function testGetPreloadedFiles(): void
    {
        $preloadConfig = PreloadConfig::create("");

        $preloadConfig->setPreloadedFiles(
            [
                "/root/abc.php",
            ]
        );

        $this->assertEquals(
            [
                "/root/abc.php",
            ],
            $preloadConfig->getPreloadedFiles()
        );
    }
}
