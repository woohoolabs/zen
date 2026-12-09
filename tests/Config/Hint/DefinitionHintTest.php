<?php

declare(strict_types=1);

namespace WoohooLabs\Zen\Tests\Config\Hint;

use PHPUnit\Framework\TestCase;
use stdClass;
use WoohooLabs\Zen\Config\Hint\DefinitionHint;
use WoohooLabs\Zen\Container\Definition\ClassDefinition;
use WoohooLabs\Zen\Container\Definition\ReferenceDefinition;
use WoohooLabs\Zen\Exception\ContainerException;
use WoohooLabs\Zen\Tests\Fixture\DependencyGraph\ContextDependent\ClassA;
use WoohooLabs\Zen\Tests\Fixture\DependencyGraph\ContextDependent\ClassB;

class DefinitionHintTest extends TestCase
{
    public function testSingleton(): void
    {
        $hint = DefinitionHint::singleton(ClassA::class);

        $isSingleton = $hint->isSingleton();

        $this->assertTrue($isSingleton);
    }

    public function testPrototype(): void
    {
        $hint = DefinitionHint::prototype(ClassA::class);

        $isSingleton = $hint->isSingleton();

        $this->assertFalse($isSingleton);
    }

    public function testSetSingletonScope(): void
    {
        $hint = DefinitionHint::prototype(ClassA::class);

        $hint->setSingletonScope();

        $this->assertTrue($hint->isSingleton());
    }

    public function testToDefinitionsWhenIdMismatch(): void
    {
        $hint = DefinitionHint::singleton(ClassA::class);

        $definitions = $hint->toDefinitions([], [], ClassB::class, false);

        $this->assertEquals(
            [
                ClassB::class => new ReferenceDefinition(ClassB::class, ClassA::class, true, false, false, 0),
                ClassA::class => new ClassDefinition(ClassA::class, true, false, false, [], [], 1),
            ],
            $definitions
        );
    }

    public function testSetParameterWhenNotScalarOrArray(): void
    {
        $this->expectException(ContainerException::class);

        DefinitionHint::singleton(ClassA::class)
            ->setParameter("param", new stdClass());
    }

    public function testSetPropertyWhenNotScalarOrArray(): void
    {
        $this->expectException(ContainerException::class);

        DefinitionHint::singleton(ClassA::class)
            ->setProperty("param", new stdClass());
    }

    public function testToDefinitionsWhenParameterAndPropertySetAndIdMismatch(): void
    {
        $hint = DefinitionHint::singleton(ClassA::class)
            ->setParameter("param", "value")
            ->setProperty("property", "value");

        $definitions = $hint->toDefinitions([], [], ClassB::class, false);

        $this->assertEquals(
            [
                ClassB::class => new ReferenceDefinition(ClassB::class, ClassA::class),
                ClassA::class => ClassDefinition::singleton(
                    ClassA::class,
                    false,
                    false,
                    [
                        "param" => "value",
                    ],
                    [
                        "property" => "value",
                    ],
                    1
                ),
            ],
            $definitions
        );
    }

    public function testToDefinitionsWhenPrototype(): void
    {
        $hint = DefinitionHint::prototype(ClassA::class);

        $definitions = $hint->toDefinitions([], [], ClassA::class, false);

        $this->assertEquals(
            [
                ClassA::class => new ClassDefinition(ClassA::class, false),
            ],
            $definitions
        );
    }

    public function testToDefinitionsWhenParameterSet(): void
    {
        $hint = DefinitionHint::singleton(ClassA::class)
            ->setParameter("param", ["abc"]);

        $definitions = $hint->toDefinitions([], [], ClassA::class, false);

        $this->assertEquals(
            [
                ClassA::class => new ClassDefinition(
                    ClassA::class,
                    true,
                    false,
                    false,
                    [
                        "param" => ["abc"],
                    ],
                    []
                ),
            ],
            $definitions
        );
    }

    public function testToDefinitionsWhenPropertySet(): void
    {
        $hint = DefinitionHint::singleton(ClassA::class)
            ->setProperty("property", "value");

        $definitions = $hint->toDefinitions([], [], ClassA::class, false);

        $this->assertEquals(
            [
                ClassA::class => new ClassDefinition(
                    ClassA::class,
                    true,
                    false,
                    false,
                    [],
                    [
                        "property" => "value",
                    ]
                ),
            ],
            $definitions
        );
    }

    public function testSetPrototypeScope(): void
    {
        $hint = DefinitionHint::singleton(ClassA::class);

        $hint->setPrototypeScope();

        $this->assertFalse($hint->isSingleton());
    }

    public function testGetClassName(): void
    {
        $hint = DefinitionHint::prototype(ClassA::class);

        $className = $hint->getClassName();

        $this->assertEquals(ClassA::class, $className);
    }
}
