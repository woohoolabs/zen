<?php

declare(strict_types=1);

namespace WoohooLabs\Zen\Tests\Config\FileBasedDefinition;

use PHPUnit\Framework\TestCase;
use WoohooLabs\Zen\Config\FileBasedDefinition\FileBasedDefinitionConfig;
use WoohooLabs\Zen\Tests\Fixture\DependencyGraph\EntryPoint\EntryPointA;

class FileBasedDefinitionConfigTest extends TestCase
{
    public function testDisabledGlobally(): void
    {
        $fileBasedDefinitionConfig = FileBasedDefinitionConfig::disabledGlobally();

        $isGlobalFileBasedDefinitionEnabled = $fileBasedDefinitionConfig->isGlobalFileBasedDefinitionEnabled();

        $this->assertFalse($isGlobalFileBasedDefinitionEnabled);
    }

    public function testEnabledGlobally(): void
    {
        $fileBasedDefinitionConfig = FileBasedDefinitionConfig::enabledGlobally("");

        $isGlobalFileBasedDefinitionEnabled = $fileBasedDefinitionConfig->isGlobalFileBasedDefinitionEnabled();

        $this->assertTrue($isGlobalFileBasedDefinitionEnabled);
    }

    public function testCreate(): void
    {
        $fileBasedDefinitionConfig = FileBasedDefinitionConfig::create(true, "/Definitions/");

        $isGlobalFileBasedDefinitionEnabled = $fileBasedDefinitionConfig->isGlobalFileBasedDefinitionEnabled();
        $definitionDirectory = $fileBasedDefinitionConfig->getRelativeDefinitionDirectory();

        $this->assertTrue($isGlobalFileBasedDefinitionEnabled);
        $this->assertEquals("Definitions", $definitionDirectory);
    }

    public function testSetRelativeDefinitionDirectory(): void
    {
        $fileBasedDefinitionConfig = new FileBasedDefinitionConfig(true);

        $fileBasedDefinitionConfig->setRelativeDefinitionDirectory("Definitions");

        $this->assertEquals("Definitions", $fileBasedDefinitionConfig->getRelativeDefinitionDirectory());
    }

    public function testGetExcludedClassesIsEmptyByDefault(): void
    {
        $fileBasedDefinitionConfig = new FileBasedDefinitionConfig(true);

        $excludedClasses = $fileBasedDefinitionConfig->getExcludedDefinitions();

        $this->assertSame([], $excludedClasses);
    }

    public function testSetExcludedClasses(): void
    {
        $fileBasedDefinitionConfig = new FileBasedDefinitionConfig(true);

        $fileBasedDefinitionConfig->setExcludedDefinitions([EntryPointA::class]);

        $this->assertEquals([EntryPointA::class], $fileBasedDefinitionConfig->getExcludedDefinitions());
    }
}
