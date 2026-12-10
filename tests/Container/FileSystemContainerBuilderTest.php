<?php

declare(strict_types=1);

namespace WoohooLabs\Zen\Tests\Container;

use PHPUnit\Framework\TestCase;
use WoohooLabs\Zen\Container\Builder\FileSystemContainerBuilder;
use WoohooLabs\Zen\Exception\ContainerException;
use WoohooLabs\Zen\Tests\Double\StubCompilerConfig;
use WoohooLabs\Zen\Tests\Double\StubContainerConfig;
use WoohooLabs\Zen\Tests\Double\StubContainerEntry;

use function bin2hex;
use function file_get_contents;
use function file_put_contents;
use function glob;
use function is_dir;
use function is_link;
use function mkdir;
use function random_bytes;
use function rmdir;
use function symlink;
use function sys_get_temp_dir;
use function unlink;

final class FileSystemContainerBuilderTest extends TestCase
{
    private string $path;
    private FileSystemContainerBuilder $builder;

    protected function setUp(): void
    {
        $this->path = sys_get_temp_dir() . "/zen-" . bin2hex(random_bytes(8));
        mkdir($this->path);
        mkdir($this->path . "/target");
        file_put_contents($this->path . "/target/marker", "keep");
        $config = new StubCompilerConfig(
            [new StubContainerConfig([StubContainerEntry::class])],
            className: "GeneratedContainer",
            useFileBasedDefinition: true
        );
        $this->builder = new FileSystemContainerBuilder($config, $this->path . "/container.php", "");
    }

    protected function tearDown(): void
    {
        $this->removeTree($this->path);
    }

    public function testRebuildRemovesLinksAndPreservesTheirTargets(): void
    {
        $this->builder->build();
        $definitions = $this->path . "/Definitions";
        mkdir($definitions . "/old");
        symlink($this->path . "/target/marker", $definitions . "/old/file");
        symlink($this->path . "/target", $definitions . "/old/directory");
        symlink($this->path . "/missing", $definitions . "/dangling");

        $this->builder->build();

        self::assertSame("keep", file_get_contents($this->path . "/target/marker"));
        self::assertDirectoryDoesNotExist($definitions . "/old");
        self::assertFalse(is_link($definitions . "/dangling"));
    }

    public function testRejectsLinkedDefinitionDirectory(): void
    {
        symlink($this->path . "/target", $this->path . "/Definitions");
        try {
            $this->expectException(ContainerException::class);
            $this->builder->build();
        } finally {
            self::assertSame("keep", file_get_contents($this->path . "/target/marker"));
        }
    }

    private function removeTree(string $path): void
    {
        if (is_link($path) || !is_dir($path)) {
            unlink($path);
            return;
        }

        foreach (glob($path . "/*") as $entry) {
            $this->removeTree($entry);
        }
        rmdir($path);
    }
}
