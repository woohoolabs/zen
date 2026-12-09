<?php

declare(strict_types=1);

namespace WoohooLabs\Zen\Tests\Utils;

use PHPUnit\Framework\TestCase;
use stdClass;
use WoohooLabs\Zen\Tests\Fixture\DependencyGraph\EntryPoint\EntryPointA;
use WoohooLabs\Zen\Tests\Fixture\DependencyGraph\EntryPoint\EntryPointC1;
use WoohooLabs\Zen\Tests\Fixture\DependencyGraph\EntryPoint\EntryPointC2;
use WoohooLabs\Zen\Tests\Fixture\DependencyGraph\EntryPoint\EntryPointEInterface;
use WoohooLabs\Zen\Tests\Fixture\DependencyGraph\EntryPoint\EntryPointGAbstract;
use WoohooLabs\Zen\Tests\Fixture\DependencyGraph\EntryPointD1\EntryPointD1;
use WoohooLabs\Zen\Tests\Fixture\DependencyGraph\EntryPointD2\EntryPointD2;
use WoohooLabs\Zen\Utils\FileSystemUtil;

use function dirname;

class FileSystemUtilTest extends TestCase
{
    public function testGetRelativeFilenameWhenNotFound(): void
    {
        $filename = FileSystemUtil::getRelativeFilenameForClass("", "InexistentClass");

        $this->assertEquals("", $filename);
    }

    public function testGetRelativeFilenameWhenInternalClass(): void
    {
        $filename = FileSystemUtil::getRelativeFilenameForClass("", stdClass::class);

        $this->assertEquals("", $filename);
    }

    public function testGetRelativeFilenameWithoutTrailingSlash(): void
    {
        $filename = FileSystemUtil::getRelativeFilenameForClass(dirname(__DIR__) . "/Fixture/DependencyGraph/EntryPoint", EntryPointA::class);

        $this->assertEquals("EntryPointA.php", $filename);
    }

    public function testGetRelativeFilenameWithTrailingSlash(): void
    {
        $filename = FileSystemUtil::getRelativeFilenameForClass(dirname(__DIR__) . "/Fixture/DependencyGraph/EntryPoint/", EntryPointA::class);

        $this->assertEquals("EntryPointA.php", $filename);
    }

    public function testGetRelativeFilenameWhenInSubdirectory(): void
    {
        $filename = FileSystemUtil::getRelativeFilenameForClass(dirname(__DIR__) . "/Fixture/DependencyGraph/", EntryPointA::class);

        $this->assertEquals("EntryPoint/EntryPointA.php", $filename);
    }

    public function testGetRelativeFilenameWhenOutOfRootDirectory(): void
    {
        $filename = FileSystemUtil::getRelativeFilenameForClass(dirname(__DIR__) . "/Fixture/DependencyGraph/Mixed", EntryPointA::class);

        $this->assertEquals(dirname(__DIR__) . "/Fixture/DependencyGraph/EntryPoint/EntryPointA.php", $filename);
    }

    public function testGetClassesInPathWhenCOnlyConcreteClasses(): void
    {
        $classes = FileSystemUtil::getClassesInPath(dirname(__DIR__) . "/Fixture/DependencyGraph/EntryPoint", true);

        $this->assertEqualsCanonicalizing(
            [
                EntryPointA::class,
                "EntryPointB",
                EntryPointC1::class,
                EntryPointC2::class,
                EntryPointD1::class,
                EntryPointD2::class,
            ],
            $classes
        );
    }

    public function testGetClassesInPathWhenAllClasses(): void
    {
        $classes = FileSystemUtil::getClassesInPath(dirname(__DIR__) . "/Fixture/DependencyGraph/EntryPoint", false);

        $this->assertContains(EntryPointEInterface::class, $classes);
        $this->assertContains(EntryPointGAbstract::class, $classes);
    }
}
