<?php

declare(strict_types=1);

namespace WoohooLabs\Zen\Tests\Container;

use PHPUnit\Framework\TestCase;
use WoohooLabs\Zen\AbstractCompiledContainer;
use WoohooLabs\Zen\Config\Hint\ContextDependentDefinitionHint;
use WoohooLabs\Zen\Config\Hint\DefinitionHint;
use WoohooLabs\Zen\Container\Builder\FileSystemContainerBuilder;
use WoohooLabs\Zen\RuntimeContainer;
use WoohooLabs\Zen\Tests\Double\StubCompilerConfig;
use WoohooLabs\Zen\Tests\Double\StubContainerConfig;
use WoohooLabs\Zen\Tests\Fixture\DependencyGraph\ContextDependent\ClassA;
use WoohooLabs\Zen\Tests\Fixture\DependencyGraph\ContextDependent\ClassD;
use WoohooLabs\Zen\Tests\Fixture\DependencyGraph\ContextDependent\ClassE;
use WoohooLabs\Zen\Tests\Fixture\DependencyGraph\ContextDependent\ConfigurableService;
use WoohooLabs\Zen\Tests\Fixture\DependencyGraph\ContextDependent\InterfaceA;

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
}
