<?php

declare(strict_types=1);

namespace WoohooLabs\Zen\Tests\Container\Definition;

use PHPUnit\Framework\TestCase;
use WoohooLabs\Zen\Config\FileBasedDefinition\FileBasedDefinitionConfig;
use WoohooLabs\Zen\Container\Definition\ClassDefinition;
use WoohooLabs\Zen\Container\Definition\ContextDependentDefinition;
use WoohooLabs\Zen\Container\Definition\DefinitionInterface;
use WoohooLabs\Zen\Container\DefinitionCompilation;
use WoohooLabs\Zen\Container\DefinitionInstantiation;
use WoohooLabs\Zen\Exception\ContainerException;
use WoohooLabs\Zen\RuntimeContainer;
use WoohooLabs\Zen\Tests\Double\DummyCompilerConfig;
use WoohooLabs\Zen\Tests\Fixture\DependencyGraph\Constructor\ConstructorD;

use function dirname;
use function file_get_contents;
use function str_replace;
use function substr;

class ContextDependentDefinitionTest extends TestCase
{
    public function testGetId(): void
    {
        $definition = new ContextDependentDefinition(
            "X\\A",
            null,
            [
                "X\\B" => new ClassDefinition("X\\C"),
                "X\\D" => new ClassDefinition("X\\E"),
                "X\\F" => new ClassDefinition("X\\G"),
            ]
        );

        $id = $definition->getId("X\\D");

        $this->assertEquals("X\\E", $id);
    }

    public function testIdIsMissing(): void
    {
        $definition = new ContextDependentDefinition(
            "X\\A",
            null,
            [
                "X\\B" => new ClassDefinition("X\\C"),
            ]
        );

        $this->expectException(ContainerException::class);

        $definition->getId("X\\D");
    }

    public function testGetHash(): void
    {
        $definition = new ContextDependentDefinition(
            "X\\A",
            null,
            [
                "X\\B" => new ClassDefinition("X\\C"),
                "X\\D" => new ClassDefinition("X\\E"),
                "X\\F" => new ClassDefinition("X\\G"),
            ]
        );

        $hash = $definition->getHash("X\\D");

        $this->assertEquals("X__E", $hash);
    }

    public function testIsSingleton(): void
    {
        $definition = new ContextDependentDefinition(
            "X\\A",
            null,
            [
                "X\\B" => new ClassDefinition("X\\C"),
                "X\\D" => ClassDefinition::prototype("X\\E"),
                "X\\F" => new ClassDefinition("X\\G"),
            ]
        );

        $scope = $definition->isSingleton("X\\D");

        $this->assertFalse($scope);
    }

    public function testIsSingletonWithoutDefaultWhenNoParent(): void
    {
        $definition = new ContextDependentDefinition("", null, []);

        $this->expectException(ContainerException::class);

        $definition->isSingleton();
    }

    public function testIsSingletonWithDefaultWhenNoParent(): void
    {
        $definition = new ContextDependentDefinition("", ClassDefinition::singleton("X\\A"), []);

        $isSingleton = $definition->isSingleton();

        $this->assertTrue($isSingleton);
    }

    public function testIsSingletonWithDefaultWhenParentNotExists(): void
    {
        $definition = new ContextDependentDefinition("", ClassDefinition::singleton("X\\A"), []);

        $isSingleton = $definition->isSingleton("X\\B");

        $this->assertTrue($isSingleton);
    }

    public function testIsSingletonWhenParentExists(): void
    {
        $definition = new ContextDependentDefinition(
            "",
            null,
            [
                "X\\A" => ClassDefinition::singleton("X\\B", true),
            ]
        );

        $isSingleton = $definition->isSingleton("X\\A");

        $this->assertTrue($isSingleton);
    }

    public function testIsEntryPointWithoutDefaultWhenNoParent(): void
    {
        $definition = new ContextDependentDefinition("", null, []);

        $this->expectException(ContainerException::class);

        $definition->isEntryPoint();
    }

    public function testIsEntryPointWithDefaultWhenNoParent(): void
    {
        $definition = new ContextDependentDefinition("", ClassDefinition::singleton("X\\A", true), []);

        $isEntryPoint = $definition->isEntryPoint();

        $this->assertTrue($isEntryPoint);
    }

    public function testIsEntryPointWithDefaultWhenParentNotExists(): void
    {
        $definition = new ContextDependentDefinition("", ClassDefinition::singleton("X\\A", true), []);

        $isEntryPoint = $definition->isEntryPoint("X\\B");

        $this->assertTrue($isEntryPoint);
    }

    public function testIsEntryPointWhenParentExists(): void
    {
        $definition = new ContextDependentDefinition(
            "",
            null,
            [
                "X\\A" => ClassDefinition::singleton("X\\B", true),
            ]
        );

        $isEntryPoint = $definition->isEntryPoint("X\\A");

        $this->assertTrue($isEntryPoint);
    }

    public function testIsFileBasedWithoutDefaultWhenNoParent(): void
    {
        $definition = new ContextDependentDefinition("", null, []);

        $this->expectException(ContainerException::class);

        $definition->isFileBased();
    }

    public function testIsFileBasedWithDefaultWhenNoParent(): void
    {
        $definition = new ContextDependentDefinition("", ClassDefinition::singleton("X\\A", false, true), []);

        $isFileBased = $definition->isFileBased();

        $this->assertTrue($isFileBased);
    }

    public function testIsFileBasedWithDefaultWhenParentNotExists(): void
    {
        $definition = new ContextDependentDefinition("", ClassDefinition::singleton("X\\A", false, true), []);

        $isFileBased = $definition->isFileBased("X\\B");

        $this->assertTrue($isFileBased);
    }

    public function testIsFileBasedWhenParentExists(): void
    {
        $definition = new ContextDependentDefinition(
            "",
            null,
            [
                "X\\A" => ClassDefinition::singleton("X\\B", false, true),
            ]
        );

        $isFileBased = $definition->isFileBased("X\\A");

        $this->assertTrue($isFileBased);
    }

    public function testIncreaseReferenceCountWithoutDefaultWhenParentNotExists(): void
    {
        $definition = new ContextDependentDefinition("", null, []);

        $this->expectException(ContainerException::class);

        $definition->increaseReferenceCount("", true);
    }

    public function testIncreaseReferenceCountWithDefaultWhenNoParent(): void
    {
        $definition = new ContextDependentDefinition(
            "",
            ClassDefinition::singleton("X\\A"),
            []
        );

        $definition
            ->increaseReferenceCount("", true)
            ->increaseReferenceCount("", false);

        $this->assertFalse($definition->isSingletonCheckEliminable(""));
    }

    public function testIncreaseReferenceCountWithDefaultWhenParentNotExists(): void
    {
        $definition = new ContextDependentDefinition(
            "",
            ClassDefinition::singleton("X\\A"),
            []
        );

        $definition
            ->increaseReferenceCount("X\\B", true)
            ->increaseReferenceCount("X\\B", false);

        $this->assertFalse($definition->isSingletonCheckEliminable(""));
    }

    public function testIncreaseReferenceCountWhenParentExists(): void
    {
        $definition = new ContextDependentDefinition(
            "",
            null,
            [
                "X\\A" => ClassDefinition::singleton("X\\B"),
            ]
        );

        $definition
            ->increaseReferenceCount("X\\A", true)
            ->increaseReferenceCount("X\\A", false);

        $this->assertFalse($definition->isSingletonCheckEliminable("X\\A"));
    }

    public function testNeedsDependencyResolution(): void
    {
        $definition = new ContextDependentDefinition("", null, []);

        $needsDependencyResolution = $definition->needsDependencyResolution();

        $this->assertFalse($needsDependencyResolution);
    }

    public function testResolveDependencies(): void
    {
        $definition = new ContextDependentDefinition("", null, []);

        $result = $definition->resolveDependencies();

        $this->assertSame($definition, $result);
    }

    public function testGetClassDependencies(): void
    {
        $definition = new ContextDependentDefinition("", null, []);

        $classDependencies = $definition->getClassDependencies();

        $this->assertSame([], $classDependencies);
    }

    public function testInstantiateWithoutDefaultWhenNoParent(): void
    {
        $definition = new ContextDependentDefinition("", null, []);

        $this->expectException(ContainerException::class);

        $definition->instantiate($this->createDefinitionInstantiation([]), "");
    }

    public function testInstantiateWhenDefault(): void
    {
        $definition = new ContextDependentDefinition(
            "X\\A",
            ClassDefinition::singleton(ConstructorD::class, true),
            []
        );

        $object = $definition->instantiate(
            $this->createDefinitionInstantiation(
                [
                    "X\\A" => $definition,
                ]
            ),
            ""
        );

        $this->assertInstanceOf(ConstructorD::class, $object);
    }

    public function testInstantiateWhenNotDefault(): void
    {
        $definition = new ContextDependentDefinition(
            "X\\A",
            null,
            [
                "" => ClassDefinition::singleton(ConstructorD::class, true),
            ]
        );

        $object = $definition->instantiate(
            $this->createDefinitionInstantiation(
                [
                    "X\\A" => $definition,
                ]
            ),
            ""
        );

        $this->assertInstanceOf(ConstructorD::class, $object);
    }

    public function testCompileWithoutDefaultWhenNoParent(): void
    {
        $definition = new ContextDependentDefinition("", null, []);

        $this->expectException(ContainerException::class);

        $definition->compile(
            new DefinitionCompilation(
                FileBasedDefinitionConfig::disabledGlobally(),
                []
            ),
            "",
            0,
            false
        );
    }

    public function testCompileWithDefaultWhenParentNotExists(): void
    {
        $definition = new ContextDependentDefinition(
            "X\\A",
            ClassDefinition::singleton("X\\H", true),
            [
                "X\\B" => ClassDefinition::singleton("X\\C"),
            ]
        );

        $compiledDefinition = $definition->compile(
            new DefinitionCompilation(
                FileBasedDefinitionConfig::disabledGlobally(),
                [
                    "X\\B" => ClassDefinition::singleton("X\\C"),
                ]
            ),
            "X\\Y",
            0,
            false
        );

        $this->assertEquals($this->getDefinitionSourceCode("ContextDependentDefinitionWithDefault.php"), $compiledDefinition);
    }

    public function testCompileWhenParentExists(): void
    {
        $definition = new ContextDependentDefinition(
            "X\\A",
            null,
            [
                "X\\B" => ClassDefinition::singleton("X\\C", true),
                "X\\D" => ClassDefinition::singleton("X\\E"),
                "X\\F" => ClassDefinition::singleton("X\\G"),
            ]
        );

        $compiledDefinition = $definition->compile(
            new DefinitionCompilation(
                FileBasedDefinitionConfig::disabledGlobally(),
                [
                    "X\\B" => ClassDefinition::singleton("X\\C", true),
                    "X\\D" => ClassDefinition::singleton("X\\E"),
                    "X\\F" => ClassDefinition::singleton("X\\G"),
                ]
            ),
            "X\\B",
            0,
            false
        );

        $this->assertEquals($this->getDefinitionSourceCode("ContextDependentDefinitionWhenParentExists.php"), $compiledDefinition);
    }

    public function testCompileWhenIndented(): void
    {
        $definition = new ContextDependentDefinition(
            "X\\A",
            null,
            [
                "X\\B" => ClassDefinition::singleton("X\\C", true),
            ]
        );

        $compiledDefinition = $definition->compile(
            new DefinitionCompilation(
                FileBasedDefinitionConfig::disabledGlobally(),
                [
                    "X\\B" => ClassDefinition::singleton("X\\C", true),
                ]
            ),
            "X\\B",
            2,
            false
        );

        $this->assertEquals($this->getDefinitionSourceCode("ContextDependentDefinitionWhenIndented.php"), $compiledDefinition);
    }

    public function testCompileWhenInlined(): void
    {
        $definition = new ContextDependentDefinition(
            "X\\A",
            null,
            [
                "X\\B" => ClassDefinition::singleton("X\\C", true),
            ]
        );

        $compiledDefinition = $definition->compile(
            new DefinitionCompilation(
                FileBasedDefinitionConfig::disabledGlobally(),
                [
                    "X\\B" => ClassDefinition::singleton("X\\C", true),
                ]
            ),
            "X\\B",
            0,
            true
        );

        $this->assertEquals($this->getInlinedDefinitionSourceCode("ContextDependentDefinitionWhenInlined.php"), $compiledDefinition);
    }

    public function testCompileWhenFileBased(): void
    {
        $definition = new ContextDependentDefinition(
            "X\\A",
            null,
            [
                "X\\Z" => ClassDefinition::singleton("X\\C", true, true),
            ]
        );

        $compiledDefinition = $definition->compile(
            new DefinitionCompilation(
                FileBasedDefinitionConfig::disabledGlobally("Definitions"),
                [
                    "X\\Z" => ClassDefinition::singleton("X\\C", true, true),
                ]
            ),
            "X\\Z",
            0,
            false
        );

        $this->assertEquals($this->getDefinitionSourceCode("ContextDependentDefinitionWhenFileBased.php"), $compiledDefinition);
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
