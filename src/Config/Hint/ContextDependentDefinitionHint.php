<?php

declare(strict_types=1);

namespace WoohooLabs\Zen\Config\Hint;

use WoohooLabs\Zen\Config\EntryPoint\EntryPointInterface;
use WoohooLabs\Zen\Container\Definition\ContextDependentDefinition;
use WoohooLabs\Zen\Container\Definition\DefinitionInterface;

use function array_key_exists;
use function is_string;
use function spl_object_id;

class ContextDependentDefinitionHint implements DefinitionHintInterface
{
    private ?DefinitionHint $defaultDefinitionHint;
    /** @var DefinitionHint[] */
    private array $definitionHints = [];

    public static function create(DefinitionHint|string|null $defaultDefinitionHint = null): ContextDependentDefinitionHint
    {
        return new self($defaultDefinitionHint);
    }

    public function __construct(DefinitionHint|string|null $defaultDefinitionHint = null)
    {
        $this->defaultDefinitionHint = $this->createDefinitionHint($defaultDefinitionHint);
    }

    public function setDefaultClass(DefinitionHint|string $defaultDefinitionHint): ContextDependentDefinitionHint
    {
        $this->defaultDefinitionHint = $this->createDefinitionHint($defaultDefinitionHint);

        return $this;
    }

    /**
     * @param string[] $parentClasses
     */
    public function setClassContext(DefinitionHint|string $definitionHint, array $parentClasses): ContextDependentDefinitionHint
    {
        $definitionHint = $this->createDefinitionHint($definitionHint);

        if ($definitionHint === null) {
            return $this;
        }

        foreach ($parentClasses as $parent) {
            $this->definitionHints[$parent] = $definitionHint;
        }

        return $this;
    }

    /**
     * @internal
     *
     * @param EntryPointInterface[]     $entryPoints
     * @param DefinitionHintInterface[] $definitionHints
     * @return DefinitionInterface[]
     */
    public function toDefinitions(array $entryPoints, array $definitionHints, string $id, bool $isFileBased): array
    {
        $isEntryPoint = array_key_exists($id, $entryPoints);

        $classes = [];
        $defaultDefinition = $this->defaultDefinitionHint?->createClassDefinition($isEntryPoint, $isFileBased);
        if ($defaultDefinition !== null) {
            $classes[$defaultDefinition->getClassName()] = $defaultDefinition;
        }

        // Two contexts may configure the same class with different scopes or arguments.
        $definitions = [];
        $byHint = [];
        foreach ($this->definitionHints as $parentId => $hint) {
            $definitions[$parentId] = $byHint[spl_object_id($hint)] ??= $hint->createClassDefinition($isEntryPoint, $isFileBased);
            $classes[$hint->getClassName()] ??= $definitions[$parentId];
        }

        return [$id => new ContextDependentDefinition($id, $defaultDefinition, $definitions)] + $classes;
    }

    /** @internal */
    public function getClassNameFor(string $parentId): ?string
    {
        return ($this->definitionHints[$parentId] ?? $this->defaultDefinitionHint)?->getClassName();
    }

    private function createDefinitionHint(DefinitionHint|string|null $definitionHint): ?DefinitionHint
    {
        return is_string($definitionHint) ? new DefinitionHint($definitionHint) : $definitionHint;
    }
}
