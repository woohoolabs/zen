<?php

declare(strict_types=1);

namespace WoohooLabs\Zen\Tests\Container\Definition;

use PHPUnit\Framework\TestCase;
use WoohooLabs\Zen\Config\FileBasedDefinition\FileBasedDefinitionConfig;
use WoohooLabs\Zen\Container\Definition\DefinitionInterface;
use WoohooLabs\Zen\Container\Definition\SelfDefinition;
use WoohooLabs\Zen\Container\DefinitionCompilation;
use WoohooLabs\Zen\Container\DefinitionInstantiation;
use WoohooLabs\Zen\RuntimeContainer;
use WoohooLabs\Zen\Tests\Double\DummyCompilerConfig;

use function dirname;
use function file_get_contents;
use function str_replace;
use function substr;

class SelfDefinitionTest extends TestCase
{
    public function testIsSingleton(): void
    {
        $definition = new SelfDefinition("");

        $singleton = $definition->isSingleton("");

        $this->assertTrue($singleton);
    }

    public function testIsEntryPoint(): void
    {
        $definition = new SelfDefinition("");

        $isEntryPoint = $definition->isEntryPoint();

        $this->assertFalse($isEntryPoint);
    }

    public function testIsFileBased(): void
    {
        $definition = new SelfDefinition("");

        $isFileBased = $definition->isFileBased();

        $this->assertFalse($isFileBased);
    }

    public function testGetSingletonReferenceCount(): void
    {
        $definition = new SelfDefinition("");

        $referenceCount = $definition->getSingletonReferenceCount();

        $this->assertEquals(0, $referenceCount);
    }

    public function testIncreaseReferenceCount(): void
    {
        $definition = new SelfDefinition("");

        $definition
            ->increaseReferenceCount("", true)
            ->increaseReferenceCount("", false);

        $this->assertEquals(0, $definition->getSingletonReferenceCount());
        $this->assertEquals(0, $definition->getPrototypeReferenceCount());
    }

    public function testNeedsDependencyResolution(): void
    {
        $definition = new SelfDefinition("");

        $needsDependencyResolution = $definition->needsDependencyResolution();

        $this->assertFalse($needsDependencyResolution);
    }

    public function testResolveDependencies(): void
    {
        $definition = new SelfDefinition("");

        $result = $definition->resolveDependencies();

        $this->assertSame($definition, $result);
    }

    public function testGetClassDependencies(): void
    {
        $definition = new SelfDefinition("");

        $classDependencies = $definition->getClassDependencies();

        $this->assertSame([], $classDependencies);
    }

    public function testInstantiate(): void
    {
        $definition = new SelfDefinition("");

        $object = $definition->instantiate($this->createDefinitionInstantiation([]), "");

        $this->assertInstanceOf(RuntimeContainer::class, $object);
    }

    public function testCompile(): void
    {
        $definition = new SelfDefinition("");

        $compiledDefinition = $definition->compile(
            new DefinitionCompilation(
                FileBasedDefinitionConfig::disabledGlobally(),
                []
            ),
            "",
            0,
            false
        );

        $this->assertEquals($this->getDefinitionSourceCode("SelfDefinition.php"), $compiledDefinition);
    }

    public function testCompileWhenIndented(): void
    {
        $definition = new SelfDefinition("");

        $compiledDefinition = $definition->compile(
            new DefinitionCompilation(
                FileBasedDefinitionConfig::disabledGlobally(),
                []
            ),
            "",
            2,
            false
        );

        $this->assertEquals($this->getDefinitionSourceCode("SelfDefinitionWhenIndented.php"), $compiledDefinition);
    }

    public function testCompileWhenInlined(): void
    {
        $definition = new SelfDefinition("");

        $compiledDefinition = $definition->compile(
            new DefinitionCompilation(
                FileBasedDefinitionConfig::disabledGlobally(),
                []
            ),
            "",
            0,
            true
        );

        $this->assertEquals($this->getInlinedDefinitionSourceCode("SelfDefinitionWhenInlined.php"), $compiledDefinition);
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
