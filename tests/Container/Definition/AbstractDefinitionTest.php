<?php

declare(strict_types=1);

namespace WoohooLabs\Zen\Tests\Container\Definition;

use PHPUnit\Framework\TestCase;
use WoohooLabs\Zen\Tests\Double\TestDefinition;
use WoohooLabs\Zen\Tests\Fixture\DependencyGraph\Preload\PreloadA;
use WoohooLabs\Zen\Tests\Fixture\DependencyGraph\Preload\PreloadB;
use WoohooLabs\Zen\Tests\Fixture\DependencyGraph\Preload\PreloadC;

class AbstractDefinitionTest extends TestCase
{
    public function testGetId(): void
    {
        $definition = new TestDefinition("A");

        $id = $definition->getId("");

        $this->assertEquals("A", $id);
    }

    public function testGetHash(): void
    {
        $definition = new TestDefinition("A");

        $hash = $definition->getHash("");

        $this->assertEquals("A", $hash);
    }

    public function testGetFCQNHash(): void
    {
        $definition = new TestDefinition("A\\B");

        $hash = $definition->getHash("");

        $this->assertEquals("A__B", $hash);
    }

    public function testIsEntryPointWhenTrue(): void
    {
        $definition = new TestDefinition("", true, true);

        $entryPoint = $definition->isEntryPoint();

        $this->assertTrue($entryPoint);
    }

    public function testIsSingletonWhenTrue(): void
    {
        $definition = new TestDefinition("", true);

        $singleton = $definition->isSingleton("");

        $this->assertTrue($singleton);
    }

    public function testIsSingletonWhenFalse(): void
    {
        $definition = new TestDefinition("", false);

        $singleton = $definition->isSingleton("");

        $this->assertFalse($singleton);
    }

    public function testIsEntryPointWhenFalse(): void
    {
        $definition = new TestDefinition("", true, false);

        $entryPoint = $definition->isEntryPoint();

        $this->assertFalse($entryPoint);
    }

    public function testIsFileBasedWhenTrue(): void
    {
        $definition = new TestDefinition("", true, false, true);

        $fileBased = $definition->isFileBased();

        $this->assertTrue($fileBased);
    }

    public function testIsFileBasedWhenFalse(): void
    {
        $definition = new TestDefinition("", true, false, false);

        $fileBased = $definition->isFileBased();

        $this->assertFalse($fileBased);
    }

    public function testGetSingletonReferenceCountWhen0(): void
    {
        $definition = new TestDefinition("", true, false, false, 0);

        $referenceCount = $definition->getSingletonReferenceCount();

        $this->assertEquals(0, $referenceCount);
    }

    public function testGetSingletonReferenceCountWhenMore(): void
    {
        $definition = new TestDefinition("", true, false, false, 2);

        $referenceCount = $definition->getSingletonReferenceCount();

        $this->assertEquals(2, $referenceCount);
    }

    public function testIncreaseReferenceCount(): void
    {
        $definition = new TestDefinition("", true, false, false, 0);

        $definition
            ->increaseReferenceCount("", true)
            ->increaseReferenceCount("", false);

        $this->assertEquals(1, $definition->getSingletonReferenceCount());
        $this->assertEquals(1, $definition->getPrototypeReferenceCount());
    }

    public function testCollectParentClassesPlacesInheritedInterfaceAfterParent(): void
    {
        $definition = new TestDefinition(PreloadA::class);
        $relatedClasses = [PreloadC::class => PreloadC::class];

        $definition->collectParentClasses(PreloadA::class, $relatedClasses);

        $this->assertSame(
            [
                PreloadB::class => PreloadB::class,
                PreloadC::class => PreloadC::class,
            ],
            $relatedClasses
        );
    }

    public function testCollectParentClassesIgnoresUnknownClass(): void
    {
        $definition = new TestDefinition("UnknownClass");
        $relatedClasses = [PreloadC::class => PreloadC::class];

        $definition->collectParentClasses("UnknownClass", $relatedClasses);

        $this->assertSame([PreloadC::class => PreloadC::class], $relatedClasses);
    }
}
