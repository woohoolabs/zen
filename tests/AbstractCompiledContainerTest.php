<?php

declare(strict_types=1);

namespace WoohooLabs\Zen\Tests;

use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;
use stdClass;
use WeakReference;
use WoohooLabs\Zen\Container\PropertyInjector;
use WoohooLabs\Zen\Exception\NotFoundException;
use WoohooLabs\Zen\Tests\Double\StubContainerEntry;
use WoohooLabs\Zen\Tests\Double\StubPrototypeContainer;
use WoohooLabs\Zen\Tests\Double\StubSingletonContainer;
use WoohooLabs\Zen\Tests\Fixture\Container\ContainerWithInjectedProperty;

class AbstractCompiledContainerTest extends TestCase
{
    public function testHasReturnsFalse(): void
    {
        $container = $this->createStubSingletonContainer();

        $hasEntry = $container->has("TestContainerEntry");

        $this->assertFalse($hasEntry);
    }

    public function testHasReturnsTrue(): void
    {
        $container = $this->createStubSingletonContainer();

        $hasEntry = $container->has(StubContainerEntry::class);

        $this->assertTrue($hasEntry);
    }

    public function testGetThrowsNotFoundException(): void
    {
        $container = $this->createStubSingletonContainer();

        $this->expectException(NotFoundException::class);

        $container->get("TestContainerEntry");
    }

    public function testGetReturnsPrototypeEntry(): void
    {
        $container = $this->createStubPrototypeContainer();

        $entry1 = $container->get(StubContainerEntry::class);
        $entry2 = $container->get(StubContainerEntry::class);

        $this->assertInstanceOf(StubContainerEntry::class, $entry1);
        $this->assertInstanceOf(StubContainerEntry::class, $entry2);
        $this->assertNotSame($entry1, $entry2);
    }

    public function testGetReturnsSingletonEntry(): void
    {
        $container = $this->createStubSingletonContainer();

        $entry1 = $container->get(StubContainerEntry::class);
        $entry2 = $container->get(StubContainerEntry::class);

        $this->assertInstanceOf(StubContainerEntry::class, $entry1);
        $this->assertInstanceOf(StubContainerEntry::class, $entry2);
        $this->assertSame($entry1, $entry2);
    }

    public function testSetProperty(): void
    {
        $container = new ContainerWithInjectedProperty();

        $property = $container->getProperty();

        $this->assertInstanceOf(stdClass::class, $property);
    }

    public function testCachedPropertySetterDoesNotRetainTheTarget(): void
    {
        $entry = new StubContainerEntry();
        $reference = WeakReference::create($entry);
        PropertyInjector::inject(StubContainerEntry::class, $entry, ["a" => 1]);
        unset($entry);

        self::assertNull($reference->get());
        $next = new StubContainerEntry();
        PropertyInjector::inject(StubContainerEntry::class, $next, ["a" => 2]);
        self::assertSame(2, $next->a);
    }

    private function createStubSingletonContainer(): ContainerInterface
    {
        return new StubSingletonContainer();
    }

    private function createStubPrototypeContainer(): ContainerInterface
    {
        return new StubPrototypeContainer();
    }
}
