<?php

declare(strict_types=1);

namespace WoohooLabs\Zen\Tests\Container;

use PHPUnit\Framework\TestCase;
use WoohooLabs\Zen\Container\DefinitionInstantiation;
use WoohooLabs\Zen\RuntimeContainer;
use WoohooLabs\Zen\Tests\Double\DummyCompilerConfig;

class DefinitionInstantiationTest extends TestCase
{
    public function testConstruct(): void
    {
        $instantiation = $this->createDefinitionInstantiation();

        $this->assertInstanceOf(RuntimeContainer::class, $instantiation->container);
        $this->assertSame([], $instantiation->definitions);
        $this->assertSame([], $instantiation->singletonEntries);
    }

    private function createDefinitionInstantiation(): DefinitionInstantiation
    {
        return new DefinitionInstantiation(new RuntimeContainer(new DummyCompilerConfig()));
    }
}
