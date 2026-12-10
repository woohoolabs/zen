<?php

declare(strict_types=1);

namespace WoohooLabs\Zen\Tests\Container;

use ArrayAccess;
use ArrayIterator;
use ArrayObject;
use Countable;
use PHPUnit\Framework\Attributes\RequiresPhp;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use SplPriorityQueue;
use WoohooLabs\Zen\AbstractCompiledContainer;
use WoohooLabs\Zen\Config\Hint\ContextDependentDefinitionHint;
use WoohooLabs\Zen\Config\Hint\DefinitionHint;
use WoohooLabs\Zen\Config\Hint\DefinitionHintInterface;
use WoohooLabs\Zen\Container\Builder\FileSystemContainerBuilder;
use WoohooLabs\Zen\Container\ContainerDependencyResolver;
use WoohooLabs\Zen\Exception\ContainerException;
use WoohooLabs\Zen\Exception\NotFoundException;
use WoohooLabs\Zen\RuntimeContainer;
use WoohooLabs\Zen\Tests\Double\StubCompilerConfig;
use WoohooLabs\Zen\Tests\Double\StubContainerConfig;
use WoohooLabs\Zen\Tests\Fixture\DependencyGraph\Attribute\AttributeD;
use WoohooLabs\Zen\Tests\Fixture\DependencyGraph\Attribute\AttributeE;
use WoohooLabs\Zen\Tests\Fixture\DependencyGraph\Attribute\ShadowedProperty;
use WoohooLabs\Zen\Tests\Fixture\DependencyGraph\Constructor\DefaultConsumer;
use WoohooLabs\Zen\Tests\Fixture\DependencyGraph\Constructor\VariadicConsumer;
use WoohooLabs\Zen\Tests\Fixture\DependencyGraph\ContextDependent\ClassA;
use WoohooLabs\Zen\Tests\Fixture\DependencyGraph\ContextDependent\ClassD;
use WoohooLabs\Zen\Tests\Fixture\DependencyGraph\ContextDependent\ClassE;
use WoohooLabs\Zen\Tests\Fixture\DependencyGraph\ContextDependent\ConfigurableService;
use WoohooLabs\Zen\Tests\Fixture\DependencyGraph\ContextDependent\InterfaceA;
use WoohooLabs\Zen\Tests\Fixture\DependencyGraph\Intersection\ConcreteConsumer;
use WoohooLabs\Zen\Tests\Fixture\DependencyGraph\Intersection\Consumer;
use WoohooLabs\Zen\Tests\Fixture\DependencyGraph\Intersection\NullableConsumer;

use function sys_get_temp_dir;
use function tempnam;
use function unlink;

final class ContainerInjectionTest extends TestCase
{
    public function testContextDependentHintsPreserveOverridesAndScopes(): void
    {
        $default = DefinitionHint::prototype(ConfigurableService::class)->setParameter("value", 1)->setProperty("label", "default");
        $context = DefinitionHint::singleton(ConfigurableService::class)->setParameter("value", 2)->setProperty("label", "context");
        $hints = [
            ClassD::class => DefinitionHint::prototype(ClassD::class),
            ClassE::class => DefinitionHint::prototype(ClassE::class),
            InterfaceA::class => ContextDependentDefinitionHint::create($default)->setClassContext($context, [ClassD::class]),
        ];
        $config = new StubCompilerConfig(
            [new StubContainerConfig([ClassD::class, ClassE::class], $hints)],
            __NAMESPACE__,
            "ContextDependentContainer"
        );

        foreach ([new RuntimeContainer($config), $this->compile($config)] as $container) {
            $specific = $container->get(ClassD::class)->a;
            self::assertSame(2, $specific->value);
            self::assertSame("context", $specific->label);
            self::assertSame($specific, $container->get(ClassD::class)->a);

            $fallback = $container->get(ClassE::class)->a;
            self::assertSame(1, $fallback->value);
            self::assertSame("default", $fallback->label);
            self::assertNotSame($fallback, $container->get(ClassE::class)->a);
        }
    }

    #[TestWith([false])]
    #[TestWith([true])]
    public function testPrivateDependencyRemainsPrivateAfterInstantiation(bool $compiled): void
    {
        $config = new StubCompilerConfig(
            [new StubContainerConfig([ClassD::class, ClassE::class], [InterfaceA::class => ClassA::class])],
            __NAMESPACE__,
            "PublicEntryContainer"
        );
        $container = $compiled ? $this->compile($config) : new RuntimeContainer($config);

        self::assertSame($container->get(ClassD::class)->a, $container->get(ClassE::class)->a);
        self::assertFalse($container->has(InterfaceA::class));
        $this->expectException(NotFoundException::class);
        $container->get(InterfaceA::class);
    }

    public function testUnconfiguredVariadicParameterReceivesNoArguments(): void
    {
        $config = new StubCompilerConfig([new StubContainerConfig([VariadicConsumer::class])], __NAMESPACE__, "VariadicContainer");
        foreach ([new RuntimeContainer($config), $this->compile($config)] as $container) {
            self::assertSame([], $container->get(VariadicConsumer::class)->services);
        }
    }

    #[TestWith([false])]
    #[TestWith([true])]
    public function testConstructorDefaultsAreEvaluatedForEachInstance(bool $overrideVariadic): void
    {
        $hint = DefinitionHint::prototype(DefaultConsumer::class)
            ->setParameter("label", "overridden");
        if ($overrideVariadic) {
            $hint->setParameter("tags", "example");
        }
        $config = new StubCompilerConfig(
            [new StubContainerConfig([DefaultConsumer::class], [DefaultConsumer::class => $hint])],
            __NAMESPACE__,
            $overrideVariadic ? "VariadicDefaultContainer" : "DefaultContainer"
        );

        foreach ([new RuntimeContainer($config), $this->compile($config)] as $container) {
            $first = $container->get(DefaultConsumer::class);
            $second = $container->get(DefaultConsumer::class);
            self::assertNotSame($first->service, $second->service);
            self::assertSame("overridden", $second->label);
            self::assertSame($overrideVariadic ? ["example"] : [], $second->tags);
        }
    }

    public function testShadowedPrivatePropertiesUseTheirDeclaringScopes(): void
    {
        $config = new StubCompilerConfig([new StubContainerConfig([ShadowedProperty::class])], __NAMESPACE__, "InheritedContainer");
        foreach ([new RuntimeContainer($config), $this->compile($config)] as $container) {
            $entry = $container->get(ShadowedProperty::class);
            self::assertInstanceOf(AttributeD::class, $entry->getChildProperty());
            self::assertInstanceOf(AttributeE::class, $entry->getE1());
            self::assertSame($entry->getE1(), $entry->getE2());
        }
    }

    public function testHintCanReferenceAnEarlierEntryPoint(): void
    {
        $config = new StubCompilerConfig(
            [new StubContainerConfig([ClassA::class, ClassD::class], [InterfaceA::class => ClassA::class])],
            __NAMESPACE__,
            "EntryPointAliasContainer"
        );

        $container = $this->compile($config);
        $consumer = $container->get(ClassD::class);
        self::assertSame($container->get(ClassA::class), $consumer->a);
    }

    public function testRuntimeAndCompiledContainersUseTheSameIntersectionBinding(): void
    {
        $config = $this->intersectionConfig([Countable::class => DefinitionHint::singleton(ArrayObject::class)->setParameter("array", ["item"])]);
        foreach ([new RuntimeContainer($config), $this->compile($config)] as $container) {
            $consumer = $container->get(Consumer::class);
            self::assertInstanceOf(ArrayObject::class, $consumer->argument);
            self::assertSame(["item"], $consumer->argument->getArrayCopy());
            self::assertSame($consumer->argument, $consumer->getProperty());
        }
    }

    public function testConcreteMemberNeedsNoHint(): void
    {
        $container = new RuntimeContainer($this->intersectionConfig([], ConcreteConsumer::class));
        self::assertInstanceOf(ArrayObject::class, $container->get(ConcreteConsumer::class)->property);
    }

    public function testPrototypeBindingIsPreserved(): void
    {
        $container = new RuntimeContainer($this->intersectionConfig([ArrayAccess::class => DefinitionHint::prototype(ArrayObject::class)]));
        $consumer = $container->get(Consumer::class);
        self::assertNotSame($consumer->argument, $consumer->getProperty());
    }

    public function testAliasesToTheSameImplementationAreUnambiguous(): void
    {
        $container = new RuntimeContainer($this->intersectionConfig([
            ArrayAccess::class => Countable::class,
            Countable::class => ArrayIterator::class,
        ]));
        $consumer = $container->get(Consumer::class);
        self::assertInstanceOf(ArrayIterator::class, $consumer->argument);
        self::assertSame($consumer->argument, $consumer->getProperty());
    }

    public function testOnlyCompatibleHintsAreConsidered(): void
    {
        $container = new RuntimeContainer($this->intersectionConfig([
            ArrayAccess::class => ArrayObject::class,
            Countable::class => SplPriorityQueue::class,
        ]));
        self::assertInstanceOf(ArrayObject::class, $container->get(Consumer::class)->argument);
    }

    public function testContextCanBeReachedThroughAnAlias(): void
    {
        $container = new RuntimeContainer($this->intersectionConfig([
            ArrayAccess::class => Countable::class,
            Countable::class => ContextDependentDefinitionHint::create()->setClassContext(ArrayObject::class, [ArrayAccess::class]),
        ]));
        self::assertInstanceOf(ArrayObject::class, $container->get(Consumer::class)->argument);
    }

    public function testContextSelectsTheImplementationForTheConsumer(): void
    {
        $default = DefinitionHint::prototype(ArrayObject::class)->setParameter("array", ["default"]);
        $implementation = DefinitionHint::singleton(ArrayObject::class)->setParameter("array", ["context"]);
        $hint = ContextDependentDefinitionHint::create($default)->setClassContext($implementation, [Consumer::class]);
        $config = new StubCompilerConfig(
            [new StubContainerConfig([Consumer::class, ConcreteConsumer::class], [Countable::class => $hint])],
            __NAMESPACE__,
            "ContextualIntersectionContainer"
        );

        foreach ([new RuntimeContainer($config), $this->compile($config)] as $container) {
            $consumer = $container->get(Consumer::class);
            self::assertSame(["context"], $consumer->argument->getArrayCopy());
            self::assertSame($consumer->argument, $consumer->getProperty());
            self::assertSame(["default"], $container->get(ConcreteConsumer::class)->property->getArrayCopy());
        }
    }

    #[RequiresPhp(">= 8.2.0")]
    public function testNullableIntersectionRespectsDefaultValues(): void
    {
        $container = new RuntimeContainer($this->intersectionConfig([Countable::class => ArrayObject::class], NullableConsumer::class));
        $consumer = $container->get(NullableConsumer::class);
        self::assertInstanceOf(ArrayObject::class, $consumer->required);
        self::assertNull($consumer->optional);
    }

    #[TestWith([[]])]
    #[TestWith([[Countable::class => Countable::class]])]
    #[TestWith([[ArrayAccess::class => Countable::class, Countable::class => ArrayAccess::class]])]
    public function testMissingIntersectionImplementationFailsDuringResolution(array $hints): void
    {
        $this->expectException(ContainerException::class);
        $this->expectExceptionMessage("Cannot inject ArrayAccess&Countable at " . Consumer::class . "::__construct(\$argument)");
        (new ContainerDependencyResolver($this->intersectionConfig($hints)))->resolveEntryPoints();
    }

    public function testAmbiguousIntersectionImplementationFailsDuringResolution(): void
    {
        $this->expectException(ContainerException::class);
        $this->expectExceptionMessage("Ambiguous intersection");
        (new ContainerDependencyResolver($this->intersectionConfig([
            Countable::class => ArrayIterator::class,
            ArrayAccess::class => ArrayObject::class,
        ])))->resolveEntryPoints();
    }

    private function compile(StubCompilerConfig $config): AbstractCompiledContainer
    {
        $file = tempnam(sys_get_temp_dir(), "zen");
        self::assertNotFalse($file);
        try {
            (new FileSystemContainerBuilder($config, $file, ""))->build();
            require $file;
        } finally {
            unlink($file);
        }

        $class = $config->getContainerFqcn();

        return new $class();
    }

    /**
     * @param array<string, DefinitionHintInterface|string> $hints
     */
    private function intersectionConfig(array $hints, string $entryPoint = Consumer::class): StubCompilerConfig
    {
        return new StubCompilerConfig([new StubContainerConfig([$entryPoint], $hints)], __NAMESPACE__, "IntersectionContainer");
    }
}
