<?php

declare(strict_types=1);

namespace WoohooLabs\Zen\Container;

use WoohooLabs\Zen\Config\AbstractCompilerConfig;
use WoohooLabs\Zen\Container\Definition\ClassDefinition;
use WoohooLabs\Zen\Container\Definition\DefinitionInterface;
use WoohooLabs\Zen\Container\Definition\FactoryDefinition;
use WoohooLabs\Zen\Container\Definition\ReferenceDefinition;

use function array_key_exists;
use function array_keys;
use function class_exists;
use function count;
use function interface_exists;
use function ltrim;
use function str_replace;

final class ContainerCompiler
{
    /**
     * @param DefinitionInterface[] $definitions
     * @param string[]              $preloadedClasses
     * @return array{container: string, definitions: array<string, string>}
     */
    public function compile(AbstractCompilerConfig $compilerConfig, array $definitions, array $preloadedClasses): array
    {
        $fileBasedDefinitionConfig = $compilerConfig->getFileBasedDefinitionConfig();
        $fileBasedDefinitionDirectory = $fileBasedDefinitionConfig->getRelativeDefinitionDirectory();
        $entryPointIds = array_keys($compilerConfig->getEntryPointMap());
        $publicSingletons = [];
        foreach ($entryPointIds as $id) {
            $definition = $definitions[$id] ?? null;
            // Custom definitions can emit their own storage code in compile().
            if (
                $definition !== null
                && (
                    $definition::class === ClassDefinition::class
                    || $definition::class === ReferenceDefinition::class
                    || $definition instanceof FactoryDefinition
                )
                && $definition->isSingleton()
            ) {
                $publicSingletons[$id] = true;
            }
        }
        $definitionCompilation = new DefinitionCompilation($fileBasedDefinitionConfig, $definitions, $publicSingletons);

        $definitionFiles = [];

        $container = "<?php\n";
        $container .= "\ndeclare(strict_types=1);\n";

        if ($compilerConfig->getContainerNamespace() !== "") {
            $container .= "\nnamespace " . $compilerConfig->getContainerNamespace() . ";\n";
        }
        $container .= "\nuse WoohooLabs\\Zen\\AbstractCompiledContainer;\n";
        $container .= "use WoohooLabs\\Zen\\Exception\\NotFoundException;\n\n";
        $container .= "class " . $compilerConfig->getContainerClassName() . " extends AbstractCompiledContainer\n";
        $container .= "{\n";

        // ContainerInterface::has()

        $container .= "    public function has(string \$id): bool\n";
        $container .= "    {\n";
        $container .= "        return match (\$id) {\n";

        $entryPointCount = count($entryPointIds);
        foreach ($entryPointIds as $i => $id) {
            if (array_key_exists($id, $definitions) === false) {
                continue;
            }

            $container .= "            '$id'" . ($i === $entryPointCount - 1 ? " => true" : "") . ",\n";
        }
        $container .= "            default => false,\n";
        $container .= "        };\n";
        $container .= "    }\n\n";

        // ContainerInterface::get()

        $container .= "    /**\n";
        $container .= "     * @throws NotFoundException\n";
        $container .= "     */\n";
        $container .= "    public function get(string \$id): mixed\n";
        $container .= "    {\n";
        $container .= "        return \$this->publicSingletonEntries[\$id] ?? match (\$id) {\n";

        foreach ($entryPointIds as $id) {
            if (array_key_exists($id, $definitions) === false) {
                continue;
            }

            $definition = $definitions[$id];

            $container .= "            '$id' => ";
            if (!isset($publicSingletons[$id]) && $definition->isSingleton("")) {
                $container .= "\$this->singletonEntries['$id'] ?? ";
            }

            if ($definition->isDefinitionInlinable("")) {
                if ($definition->isFileBased("")) {
                    $filename = $this->getHash($id) . ".php";
                    $container .= "require __DIR__ . '/$fileBasedDefinitionDirectory/$filename',\n";
                } else {
                    $container .= $definition->compile(
                        $definitionCompilation,
                        "",
                        3,
                        true,
                        $preloadedClasses
                    );
                    $container .= ",\n";
                }
            } else {
                $methodName = $this->getHash($id);
                $container .= "\$this->$methodName(),\n";
            }
        }
        $container .= "            default => throw new NotFoundException(\$id),\n";
        $container .= "        };\n";
        $container .= "    }\n";

        // Entry Points
        foreach ($entryPointIds as $id) {
            if (array_key_exists($id, $definitions) === false) {
                continue;
            }

            $definition = $definitions[$id];
            $filename = $this->getHash($id) . ".php";

            if ($definition->isFileBased()) {
                $definitionFiles[$filename] = "<?php\n\ndeclare(strict_types=1);\n\n";
                $definitionFiles[$filename] .= $definition->compile($definitionCompilation, "", 0, false, $preloadedClasses);
            }

            if ($definition->isDefinitionInlinable("")) {
                continue;
            }

            $returnType = $this->getEntryReturnType($definition);
            $container .= "\n    public function " . $this->getHash($id) . "(): $returnType\n    {\n";
            if ($definition->isFileBased()) {
                $container .= "        return require __DIR__ . '/$fileBasedDefinitionDirectory/$filename';\n";
            } else {
                $container .= $definition->compile($definitionCompilation, "", 2, false, $preloadedClasses);
            }
            $container .= "    }\n";
        }

        $container .= "}\n";

        return [
            "container" => $container,
            "definitions" => $definitionFiles,
        ];
    }

    private function getEntryReturnType(DefinitionInterface $definition): string
    {
        if ($definition::class === ClassDefinition::class) {
            return "\\" . ltrim($definition->getClassName(), "\\");
        }

        if ($definition instanceof FactoryDefinition) {
            $id = $definition->getClassName();
            return class_exists($id) || interface_exists($id) ? "\\" . ltrim($id, "\\") : "object";
        }

        return "mixed";
    }

    private function getHash(string $id): string
    {
        return str_replace("\\", "__", $id);
    }
}
