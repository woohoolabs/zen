<?php

declare(strict_types=1);

namespace WoohooLabs\Zen\Tests\Container;

use PHPUnit\Framework\TestCase;
use WoohooLabs\Zen\Config\FileBasedDefinition\FileBasedDefinitionConfig;
use WoohooLabs\Zen\Container\Definition\ClassDefinition;
use WoohooLabs\Zen\Container\DefinitionCompilation;

class DefinitionCompilationTest extends TestCase
{
    public function testGetFileBasedDefinitionConfig(): void
    {
        $compilation = new DefinitionCompilation(FileBasedDefinitionConfig::disabledGlobally(), []);

        $fileBasedDefinitionConfig = $compilation->getFileBasedDefinitionConfig();

        $this->assertEquals(FileBasedDefinitionConfig::disabledGlobally(), $fileBasedDefinitionConfig);
    }

    public function testGetDefinitions(): void
    {
        $compilation = new DefinitionCompilation(
            FileBasedDefinitionConfig::disabledGlobally(),
            [
                "X\\A" => ClassDefinition::singleton(""),
            ]
        );

        $definitions = $compilation->getDefinitions();

        $this->assertEquals(
            [
                "X\\A" => ClassDefinition::singleton(""),
            ],
            $definitions
        );
    }

    public function testGetDefinition(): void
    {
        $compilation = new DefinitionCompilation(
            FileBasedDefinitionConfig::disabledGlobally(),
            [
                "X\\A" => ClassDefinition::singleton(""),
            ]
        );

        $definition = $compilation->getDefinition("X\\A");

        $this->assertEquals(ClassDefinition::singleton(""), $definition);
    }
}
