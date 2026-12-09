<?php

declare(strict_types=1);

namespace WoohooLabs\Zen\Tests\Config\EntryPoint;

use PHPUnit\Framework\TestCase;
use WoohooLabs\Zen\Config\FileBasedDefinition\FileBasedDefinitionConfig;
use WoohooLabs\Zen\Tests\Double\TestEntryPoint;

class AbstractEntryPointTest extends TestCase
{
    public function testIsFileBasedFalseByDefaultWhenDisabledGlobally(): void
    {
        $entryPoint = new TestEntryPoint();

        $isFileBased = $entryPoint->isFileBased(FileBasedDefinitionConfig::disabledGlobally());

        $this->assertFalse($isFileBased);
    }

    public function testIsFileBasedTrueByDefaultWhenEnabledGlobally(): void
    {
        $entryPoint = new TestEntryPoint();

        $isFileBased = $entryPoint->isFileBased(FileBasedDefinitionConfig::enabledGlobally(""));

        $this->assertTrue($isFileBased);
    }

    public function testFileBasedWhenDisabledGlobally(): void
    {
        $entryPoint = new TestEntryPoint();

        $entryPoint->fileBased();

        $this->assertTrue($entryPoint->isFileBased(FileBasedDefinitionConfig::disabledGlobally()));
    }

    public function testFileBasedWhenEnabledGlobally(): void
    {
        $entryPoint = new TestEntryPoint();

        $entryPoint->fileBased();

        $this->assertTrue($entryPoint->isFileBased(FileBasedDefinitionConfig::enabledGlobally("")));
    }

    public function testDisableFileBasedWhenDisabledGlobally(): void
    {
        $entryPoint = new TestEntryPoint();

        $entryPoint->fileBased();
        $entryPoint->disableFileBased();

        $this->assertFalse($entryPoint->isFileBased(FileBasedDefinitionConfig::disabledGlobally()));
    }

    public function testDisableFileBasedWhenEnabledGlobally(): void
    {
        $entryPoint = new TestEntryPoint();

        $entryPoint->fileBased();
        $entryPoint->disableFileBased();

        $this->assertFalse($entryPoint->isFileBased(FileBasedDefinitionConfig::enabledGlobally("")));
    }
}
