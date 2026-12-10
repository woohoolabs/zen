<?php

declare(strict_types=1);

namespace WoohooLabs\Zen\Tests\Container;

use ArrayIterator;
use Iterator;
use PHPUnit\Framework\TestCase;
use ReflectionFunction;
use stdClass;
use WoohooLabs\Zen\Container\ContainerCompiler;
use WoohooLabs\Zen\Container\Definition\ClassDefinition;
use WoohooLabs\Zen\Container\Definition\FactoryDefinition;
use WoohooLabs\Zen\Tests\Double\StubCompilerConfig;
use WoohooLabs\Zen\Tests\Double\StubContainerConfig;
use WoohooLabs\Zen\Tests\Double\StubSingletonDefinition;

use function array_keys;
use function dirname;
use function file_get_contents;

class ContainerCompilerTest extends TestCase
{
    public function testGeneratedMethodsDeclareTheirServiceTypes(): void
    {
        $factory = new ReflectionFunction(static fn (): ArrayIterator => new ArrayIterator());
        $entries = [
            stdClass::class => ClassDefinition::singleton(stdClass::class, true, singletonReferenceCount: 1),
            Iterator::class => new FactoryDefinition(Iterator::class, $factory, true, true, false),
            "iteratorService" => new FactoryDefinition("iteratorService", $factory, true, true, false),
        ];
        $entries[Iterator::class]->increaseReferenceCount("", true);
        $entries["iteratorService"]->increaseReferenceCount("", true);
        $config = new StubCompilerConfig([new StubContainerConfig(array_keys($entries))]);
        $source = (new ContainerCompiler())->compile($config, $entries, [])["container"];

        self::assertStringContainsString('function stdClass(): \stdClass', $source);
        self::assertStringContainsString('function Iterator(): \Iterator', $source);
        self::assertStringContainsString('function iteratorService(): object', $source);
    }

    public function testCompileContainerWithoutNamespace(): void
    {
        $compiler = new ContainerCompiler();

        $container = $compiler->compile(
            new StubCompilerConfig([], "", "EmptyContainerWithoutNamespace"),
            [],
            []
        );

        $this->assertEquals($this->getCompiledContainerSourceCode("EmptyContainerWithoutNamespace.php"), $container["container"]);
    }

    public function testCompileContainerWithNamespace(): void
    {
        $compiler = new ContainerCompiler();

        $container = $compiler->compile(
            new StubCompilerConfig([], "WoohooLabs\\Zen\\Tests\\Fixture\\Container", "EmptyContainerWithNamespace"),
            [],
            []
        );

        $this->assertEquals($this->getCompiledContainerSourceCode("EmptyContainerWithNamespace.php"), $container["container"]);
    }

    public function testCompileContainerWithoutEntryPointWithEntry(): void
    {
        $compiler = new ContainerCompiler();

        $container = $compiler->compile(
            new StubCompilerConfig([], "WoohooLabs\\Zen\\Tests\\Fixture\\Container", "ContainerWithEntry"),
            [
                StubSingletonDefinition::class => new StubSingletonDefinition(),
            ],
            []
        );

        $this->assertEquals($this->getCompiledContainerSourceCode("ContainerWithEntry.php"), $container["container"]);
    }

    public function testCompileContainerWithEntryPoint(): void
    {
        $compiler = new ContainerCompiler();

        $container = $compiler->compile(
            new StubCompilerConfig(
                [
                    new StubContainerConfig(
                        [
                            StubSingletonDefinition::class,
                        ]
                    ),
                ],
                "WoohooLabs\\Zen\\Tests\\Fixture\\Container",
                "ContainerWithEntryPoint"
            ),
            [
                StubSingletonDefinition::class => new StubSingletonDefinition(true),
            ],
            []
        );

        $this->assertEquals($this->getCompiledContainerSourceCode("ContainerWithEntryPoint.php"), $container["container"]);
    }

    public function testCompileContainerWithFileBasedEntryPointWhenInlinable(): void
    {
        $compiler = new ContainerCompiler();

        $container = $compiler->compile(
            new StubCompilerConfig(
                [
                    new StubContainerConfig(
                        [
                            StubSingletonDefinition::class,
                        ]
                    ),
                ],
                "WoohooLabs\\Zen\\Tests\\Fixture\\Container",
                "ContainerWithFileBasedEntryPointWhenInlinable",
                true,
                true,
                true
            ),
            [
                StubSingletonDefinition::class => new StubSingletonDefinition(true, true, 0, 0, true),
            ],
            []
        );

        $this->assertEquals(
            $this->getCompiledContainerSourceCode("ContainerWithFileBasedEntryPointWhenInlinable.php"),
            $container["container"]
        );

        $this->assertEquals(
            $this->getCompiledContainerSourceCode("ContainerWithFileBasedEntryPoint-Definition.php"),
            $container["definitions"]["WoohooLabs__Zen__Tests__Double__StubSingletonDefinition.php"]
        );
    }

    public function testCompileContainerWithFileBasedEntryPointWhenNotInlinable(): void
    {
        $compiler = new ContainerCompiler();

        $container = $compiler->compile(
            new StubCompilerConfig(
                [
                    new StubContainerConfig(
                        [
                            StubSingletonDefinition::class,
                        ]
                    ),
                ],
                "WoohooLabs\\Zen\\Tests\\Fixture\\Container",
                "ContainerWithFileBasedEntryPointWhenNotInlinable",
                true,
                true,
                true
            ),
            [
                StubSingletonDefinition::class => new StubSingletonDefinition(true, true, 0, 0, false),
            ],
            []
        );

        $this->assertEquals(
            $this->getCompiledContainerSourceCode("ContainerWithFileBasedEntryPointWhenNotInlinable.php"),
            $container["container"]
        );

        $this->assertEquals(
            $this->getCompiledContainerSourceCode("ContainerWithFileBasedEntryPoint-Definition.php"),
            $container["definitions"]["WoohooLabs__Zen__Tests__Double__StubSingletonDefinition.php"]
        );
    }

    private function getCompiledContainerSourceCode(string $fileName): string
    {
        return file_get_contents(dirname(__DIR__) . "/Fixture/Container/" . $fileName);
    }
}
