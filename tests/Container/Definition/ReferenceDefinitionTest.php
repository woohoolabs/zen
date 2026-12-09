<?php

declare(strict_types=1);

namespace WoohooLabs\Zen\Tests\Container\Definition;

use PHPUnit\Framework\TestCase;
use WoohooLabs\Zen\Config\FileBasedDefinition\FileBasedDefinitionConfig;
use WoohooLabs\Zen\Container\Definition\ClassDefinition;
use WoohooLabs\Zen\Container\Definition\DefinitionInterface;
use WoohooLabs\Zen\Container\Definition\ReferenceDefinition;
use WoohooLabs\Zen\Container\DefinitionCompilation;
use WoohooLabs\Zen\Container\DefinitionInstantiation;
use WoohooLabs\Zen\RuntimeContainer;
use WoohooLabs\Zen\Tests\Double\DummyCompilerConfig;
use WoohooLabs\Zen\Tests\Fixture\DependencyGraph\Constructor\ConstructorD;

use function dirname;
use function file_get_contents;
use function str_replace;
use function substr;

class ReferenceDefinitionTest extends TestCase
{
    public function testNeedsDependencyResolution(): void
    {
        $definition = new ReferenceDefinition("", "");

        $needsDependencyResolution = $definition->needsDependencyResolution();

        $this->assertFalse($needsDependencyResolution);
    }

    public function testResolveDependencies(): void
    {
        $definition = new ReferenceDefinition("", "");

        $result = $definition->resolveDependencies();

        $this->assertSame($definition, $result);
    }

    public function testGetClassDependencies(): void
    {
        $definition = new ReferenceDefinition("X\\A", "X\\B");

        $classDependencies = $definition->getClassDependencies();

        $this->assertEquals(["X\\B"], $classDependencies);
    }

    public function testInstantiateWhenSingleton(): void
    {
        $definition = ReferenceDefinition::singleton("X\\D", ConstructorD::class, true);
        $instantiation = $this->createDefinitionInstantiation(
            [
                "X\\A" => $definition,
                ConstructorD::class => ClassDefinition::singleton(ConstructorD::class, true),
            ]
        );

        $object1 = $definition->instantiate($instantiation, "");
        $object2 = $definition->instantiate($instantiation, "");

        $this->assertInstanceOf(ConstructorD::class, $object1);
        $this->assertSame($object1, $object2);
    }

    public function testInstantiateWhenPrototypeWithSingletonReference(): void
    {
        $definition = ReferenceDefinition::prototype("X\\D", ConstructorD::class, true);
        $instantiation = $this->createDefinitionInstantiation(
            [
                "X\\D" => $definition,
                ConstructorD::class => ClassDefinition::singleton(ConstructorD::class, true),
            ]
        );

        $object1 = $definition->instantiate($instantiation, "");
        $object2 = $definition->instantiate($instantiation, "");

        $this->assertInstanceOf(ConstructorD::class, $object1);
        $this->assertSame($object1, $object2);
    }

    public function testInstantiateWhenPrototypeWithPrototypeReference(): void
    {
        $definition = ReferenceDefinition::prototype("X\\D", ConstructorD::class, true);
        $instantiation = $this->createDefinitionInstantiation(
            [
                "X\\D" => $definition,
                ConstructorD::class => ClassDefinition::prototype(ConstructorD::class, true),
            ]
        );

        $object1 = $definition->instantiate($instantiation, "");
        $object2 = $definition->instantiate($instantiation, "");

        $this->assertInstanceOf(ConstructorD::class, $object1);
        $this->assertNotSame($object1, $object2);
    }

    public function testCompileWhenUnoptimizedSingletonClass(): void
    {
        $definition = ReferenceDefinition::singleton("X\\A", "X\\B", false, false, 2);

        $compiledDefinition = $definition->compile(
            new DefinitionCompilation(
                FileBasedDefinitionConfig::disabledGlobally(),
                [
                    "X\\A" => $definition,
                    "X\\B" => ClassDefinition::singleton("X\\B"),
                ]
            ),
            "",
            0,
            false
        );

        $this->assertEquals($this->getDefinitionSourceCode("ReferenceDefinitionWhenUnoptimizedSingleton.php"), $compiledDefinition);
    }

    public function testCompileWhenUnoptimizedSingletonEntryPoint(): void
    {
        $definition = ReferenceDefinition::singleton("X\\A", "X\\B", true, false, 0, 0);

        $compiledDefinition = $definition->compile(
            new DefinitionCompilation(
                FileBasedDefinitionConfig::disabledGlobally(),
                [
                    "X\\A" => $definition,
                    "X\\B" => ClassDefinition::singleton("X\\B"),
                ]
            ),
            "",
            0,
            false
        );

        $this->assertEquals($this->getDefinitionSourceCode("ReferenceDefinitionWhenUnoptimizedSingleton.php"), $compiledDefinition);
    }

    public function testCompileWhenOptimizedSingleton(): void
    {
        $definition = ReferenceDefinition::singleton("X\\A", "X\\B", false, false, 0, 0);

        $compiledDefinition = $definition->compile(
            new DefinitionCompilation(
                FileBasedDefinitionConfig::disabledGlobally(),
                [
                    "X\\A" => $definition,
                    "X\\B" => ClassDefinition::singleton("X\\B", false, false, [], [], 1, 0),
                ]
            ),
            "",
            0,
            false
        );

        $this->assertEquals($this->getDefinitionSourceCode("ReferenceDefinitionWhenOptimizedSingleton.php"), $compiledDefinition);
    }

    public function testCompileWhenUnoptimizedSingletonReference(): void
    {
        $definition = ReferenceDefinition::singleton("X\\A", "X\\B", true);

        $compiledDefinition = $definition->compile(
            new DefinitionCompilation(
                FileBasedDefinitionConfig::disabledGlobally(),
                [
                    "X\\A" => $definition,
                    "X\\B" => ClassDefinition::singleton("X\\B", true),
                ]
            ),
            "",
            0,
            false
        );

        $this->assertEquals($this->getDefinitionSourceCode("ReferenceDefinitionWhenUnoptimizedSingletonReference.php"), $compiledDefinition);
    }

    public function testCompileWhenPrototype(): void
    {
        $definition = ReferenceDefinition::prototype("X\\A", "X\\B", true);

        $compiledDefinition = $definition->compile(
            new DefinitionCompilation(
                FileBasedDefinitionConfig::disabledGlobally(),
                [
                    "X\\A" => $definition,
                    "X\\B" => ClassDefinition::prototype("X\\B", true),
                ]
            ),
            "",
            0,
            false
        );

        $this->assertEquals($this->getDefinitionSourceCode("ReferenceDefinitionWhenPrototype.php"), $compiledDefinition);
    }

    public function testCompileWhenIndented(): void
    {
        $definition = ReferenceDefinition::singleton("X\\A", "X\\B", true);

        $compiledDefinition = $definition->compile(
            new DefinitionCompilation(
                FileBasedDefinitionConfig::disabledGlobally(),
                [
                    "X\\A" => $definition,
                    "X\\B" => ClassDefinition::singleton("X\\B", true),
                ]
            ),
            "",
            2,
            false
        );

        $this->assertEquals($this->getDefinitionSourceCode("ReferenceDefinitionWhenIndented.php"), $compiledDefinition);
    }

    public function testCompileWhenInlined(): void
    {
        $definition = ReferenceDefinition::singleton("X\\A", "X\\B", true, false);

        $compiledDefinition = $definition->compile(
            new DefinitionCompilation(
                FileBasedDefinitionConfig::disabledGlobally(),
                [
                    "X\\A" => $definition,
                    "X\\B" => ClassDefinition::singleton("X\\B", true),
                ]
            ),
            "",
            0,
            true
        );

        $this->assertEquals($this->getInlinedDefinitionSourceCode("ReferenceDefinitionWhenInlined.php"), $compiledDefinition);
    }

    public function testCompileWhenBothFileBased(): void
    {
        $definition = ReferenceDefinition::singleton("X\\A", "X\\B", true, true);

        $compiledDefinition = $definition->compile(
            new DefinitionCompilation(
                FileBasedDefinitionConfig::disabledGlobally("Definitions"),
                [
                    "X\\A" => $definition,
                    "X\\B" => ClassDefinition::singleton("X\\B", true, true),
                ]
            ),
            "",
            0,
            false
        );

        $this->assertEquals($this->getDefinitionSourceCode("ReferenceDefinitionWhenBothFileBased.php"), $compiledDefinition);
    }

    public function testCompileWhenOnlyChildFileBased(): void
    {
        $definition = ReferenceDefinition::singleton("X\\A", "X\\B", true, false);

        $compiledDefinition = $definition->compile(
            new DefinitionCompilation(
                FileBasedDefinitionConfig::disabledGlobally("Definitions"),
                [
                    "X\\A" => $definition,
                    "X\\B" => ClassDefinition::singleton("X\\B", true, true),
                ]
            ),
            "",
            0,
            false
        );

        $this->assertEquals($this->getDefinitionSourceCode("ReferenceDefinitionWhenOnlyChildFileBased.php"), $compiledDefinition);
    }

    /**
     * @param DefinitionInterface[] $definitions
     */
    private function createDefinitionInstantiation(array $definitions): DefinitionInstantiation
    {
        $instantiation = new DefinitionInstantiation(new RuntimeContainer(new DummyCompilerConfig()));
        $instantiation->definitions = $definitions;

        return $instantiation;
    }

    private function getDefinitionSourceCode(string $fileName): string
    {
        return str_replace("<?php\n", "", file_get_contents(dirname(__DIR__, 2) . "/Fixture/Definition/" . $fileName));
    }

    private function getInlinedDefinitionSourceCode(string $fileName): string
    {
        return substr($this->getDefinitionSourceCode($fileName), 0, -2);
    }
}
