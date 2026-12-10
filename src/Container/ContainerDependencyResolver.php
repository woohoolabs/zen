<?php

declare(strict_types=1);

namespace WoohooLabs\Zen\Container;

use PhpDocReader\PhpDocReader;
use Psr\Container\ContainerInterface;
use ReflectionClass;
use ReflectionException;
use ReflectionIntersectionType;
use ReflectionNamedType;
use ReflectionProperty;
use ReflectionType;
use ReflectionUnionType;
use WoohooLabs\Zen\Attribute\Inject;
use WoohooLabs\Zen\Config\AbstractCompilerConfig;
use WoohooLabs\Zen\Config\EntryPoint\EntryPointInterface;
use WoohooLabs\Zen\Config\FileBasedDefinition\FileBasedDefinitionConfigInterface;
use WoohooLabs\Zen\Config\Hint\ContextDependentDefinitionHint;
use WoohooLabs\Zen\Config\Hint\DefinitionHint;
use WoohooLabs\Zen\Config\Hint\DefinitionHintInterface;
use WoohooLabs\Zen\Config\Hint\FactoryHint;
use WoohooLabs\Zen\Container\Definition\ClassDefinition;
use WoohooLabs\Zen\Container\Definition\ContextDependentDefinition;
use WoohooLabs\Zen\Container\Definition\DefinitionInterface;
use WoohooLabs\Zen\Container\Definition\FactoryDefinition;
use WoohooLabs\Zen\Container\Definition\ReferenceDefinition;
use WoohooLabs\Zen\Container\Definition\SelfDefinition;
use WoohooLabs\Zen\Exception\ContainerException;
use WoohooLabs\Zen\Exception\NotFoundException;

use function array_diff;
use function array_flip;
use function array_key_exists;
use function array_keys;
use function class_exists;
use function count;
use function end;
use function implode;
use function is_a;
use function reset;
use function sort;

final class ContainerDependencyResolver
{
    private readonly PhpDocReader $typeHintReader;
    private readonly bool $useConstructorInjection;
    private readonly bool $usePropertyInjection;
    /** @var EntryPointInterface[] */
    private readonly array $entryPoints;
    /** @var DefinitionHintInterface[] */
    private readonly array $definitionHints;
    /** @var DefinitionInterface[] */
    private array $definitions = [];
    private readonly FileBasedDefinitionConfigInterface $fileBasedDefinitionConfig;
    /** @var array<string, int> */
    private readonly array $excludedFileBasedDefinitions;

    public function __construct(
        private readonly AbstractCompilerConfig $compilerConfig
    ) {
        $this->typeHintReader = new PhpDocReader();

        $this->useConstructorInjection = $compilerConfig->useConstructorInjection();
        $this->usePropertyInjection = $compilerConfig->usePropertyInjection();
        $this->entryPoints = $compilerConfig->getEntryPointMap();
        $this->definitionHints = $compilerConfig->getDefinitionHints();

        $this->fileBasedDefinitionConfig = $compilerConfig->getFileBasedDefinitionConfig();
        $this->excludedFileBasedDefinitions = array_flip($this->fileBasedDefinitionConfig->getExcludedDefinitions());
    }

    /**
     * @return DefinitionInterface[]
     */
    public function resolveEntryPoints(): array
    {
        $this->resetDefinitions();

        foreach ($this->entryPoints as $id => $entryPoint) {
            $this->resolve($id, "", $entryPoint, false);
        }

        return $this->definitions;
    }

    public function hasEntryPoint(string $id): bool
    {
        return isset($this->entryPoints[$id]);
    }

    /**
     * @return DefinitionInterface[]
     * @throws NotFoundException
     */
    public function resolveEntryPoint(string $id): array
    {
        $this->resetDefinitions();

        if (!$this->hasEntryPoint($id)) {
            throw new NotFoundException($id);
        }

        $this->resolve($id, "", $this->entryPoints[$id], true);

        return $this->definitions;
    }

    private function resolve(string $id, string $parentId, EntryPointInterface $parentEntryPoint, bool $runtime): void
    {
        if (array_key_exists($id, $this->definitions)) {
            return;
        }

        $isFileBased = $runtime ? false : $this->isFileBased($id, $parentEntryPoint);

        if (array_key_exists($id, $this->definitionHints)) {
            $definitions = $this->definitionHints[$id]->toDefinitions(
                $this->entryPoints,
                $this->definitionHints,
                $id,
                $isFileBased
            );

            foreach ($definitions as $definitionId => $definition) {
                if (array_key_exists($definitionId, $this->definitions) === false) {
                    $this->definitions[$definitionId] = $definition;
                    if ($definition instanceof ContextDependentDefinition) {
                        foreach ($definition->getDefinitions() as $context) {
                            $this->resolveDependencies($context, $parentId, $parentEntryPoint, $runtime);
                        }
                    } else {
                        $this->resolveDependencies($definition, $parentId, $parentEntryPoint, $runtime);
                    }
                } elseif ($definitions[$id] instanceof ReferenceDefinition) {
                    // A previously resolved entry point still needs a factory method for this alias.
                    $this->definitions[$definitionId]->increaseReferenceCount($id, $definitions[$id]->isSingleton());
                }
            }

            return;
        }

        $this->definitions[$id] = new ClassDefinition($id, true, array_key_exists($id, $this->entryPoints), $isFileBased);
        $this->resolveDependencies($this->definitions[$id], $parentId, $parentEntryPoint, $runtime);
    }

    /**
     * @throws ContainerException
     */
    private function resolveDependencies(DefinitionInterface $definition, string $parentId, EntryPointInterface $parentEntryPoint, bool $runtime): void
    {
        if (!$definition->needsDependencyResolution()) {
            return;
        }

        $definition->resolveDependencies();

        if ($definition instanceof ClassDefinition === false) {
            return;
        }

        $id = $definition->getClassName();
        if ($this->useConstructorInjection || $definition instanceof FactoryDefinition) {
            $this->resolveConstructorArguments($id, $parentId, $definition, $parentEntryPoint, $runtime);
        }

        if ($this->usePropertyInjection && !$definition instanceof FactoryDefinition) {
            $this->resolveProperties($id, $parentId, $definition, $parentEntryPoint, $runtime);
        }
    }

    /**
     * @throws ContainerException
     */
    private function resolveConstructorArguments(
        string $id,
        string $parentId,
        ClassDefinition $definition,
        EntryPointInterface $parentEntryPoint,
        bool $runtime
    ): void {
        if ($definition instanceof FactoryDefinition) {
            $constructor = $definition->reflectFactory();
            $location = "factory for $id";
        } else {
            try {
                $constructor = (new ReflectionClass($id))->getConstructor();
            } catch (ReflectionException) {
                throw new ContainerException("Cannot inject class: " . $id);
            }
            $location = "$id::__construct";
        }
        if ($constructor === null) {
            return;
        }

        $paramNames = [];
        $omittedDefault = false;
        $parameters = $constructor->getParameters();
        $last = end($parameters);
        $hasVariadicOverride = $last !== false && $last->isVariadic() && $definition->isConstructorParameterOverridden($last->getName());
        foreach ($parameters as $parameter) {
            $paramName = $parameter->getName();
            $paramNames[] = $paramName;

            if ($definition->isConstructorParameterOverridden($paramName)) {
                if ($omittedDefault) {
                    $definition->addNamedConstructorArgumentFromOverride($paramName);
                } else {
                    $definition->addConstructorArgumentFromOverride($paramName);
                }
                continue;
            }

            if ($parameter->isVariadic()) {
                continue;
            }

            if ($parameter->isOptional()) {
                if ($hasVariadicOverride) {
                    // A positional variadic argument needs all preceding slots filled.
                    $definition->addConstructorArgumentFromDefault($parameter);
                } else {
                    $omittedDefault = true;
                }
                continue;
            }

            $parameterType = $parameter->getType();
            $parameterClass = $parameterType === null
                ? $this->typeHintReader->getParameterClass($parameter)
                : $this->resolveType($parameterType, $id, "$location(\$$paramName)");

            if ($parameterClass === null && $definition instanceof FactoryDefinition) {
                throw new ContainerException("Factory parameter \$$paramName of '$id' needs a class or interface type");
            }
            if ($parameterClass === null) {
                throw new ContainerException(
                    "Type declaration or PHPDoc type hint for constructor parameter $paramName of " .
                    "class {$definition->getClassName()} is missing or it is not a class!"
                );
            }

            $definition->addConstructorArgumentFromClass($parameterClass);
            $this->resolve($parameterClass, $id, $parentEntryPoint, $runtime);
            $this->definitions[$parameterClass]->increaseReferenceCount($id, $definition->isSingleton($parentId));
        }

        $invalidConstructorParameterOverrides = array_diff($definition->getOverriddenConstructorParameters(), $paramNames);
        if ($invalidConstructorParameterOverrides !== []) {
            throw new ContainerException(
                "Class {$definition->getClassName()} has the following overridden constructor parameters which don't exist: " .
                implode(", ", $invalidConstructorParameterOverrides) . "!"
            );
        }
    }

    /**
     * @throws ContainerException
     */
    private function resolveProperties(
        string $id,
        string $parentId,
        ClassDefinition $definition,
        EntryPointInterface $parentEntryPoint,
        bool $runtime
    ): void {
        $class = new ReflectionClass($id);

        $propertyNames = [];
        foreach ($this->getProperties($class) as $property) {
            $declaringClass = $property->getDeclaringClass()->getName();
            $propertyName = $property->getName();

            $propertyNames[] = $propertyName;

            if ($definition->isPropertyOverridden($propertyName)) {
                $definition->addResolvedProperty($declaringClass, $propertyName, null);
                continue;
            }

            if ($property->getAttributes(Inject::class) === []) {
                continue;
            }

            if ($property->isStatic()) {
                throw new ContainerException(
                    "Property {$class->getName()}::\$$propertyName is static and can't be injected upon!"
                );
            }

            $propertyType = $property->getType();
            $propertyClass = $propertyType === null
                ? $this->typeHintReader->getPropertyClass($property)
                : $this->resolveType($propertyType, $id, "$id::\$$propertyName");

            if ($propertyClass === null) {
                throw new ContainerException(
                    "Type declaration or PHPDoc type hint for property $id::\$$propertyName is missing or it is not a class!"
                );
            }

            $definition->addResolvedProperty($declaringClass, $propertyName, $propertyClass);
            $this->resolve($propertyClass, $id, $parentEntryPoint, $runtime);
            $this->definitions[$propertyClass]->increaseReferenceCount($id, $definition->isSingleton($parentId));
        }

        $invalidPropertyOverrides = array_diff($definition->getOverriddenProperties(), $propertyNames);
        if ($invalidPropertyOverrides !== []) {
            throw new ContainerException(
                "Class $id has the following overridden properties which don't exist: " .
                implode(", ", $invalidPropertyOverrides) . "!"
            );
        }
    }

    /**
     * @param ReflectionClass<object> $class
     * @return iterable<ReflectionProperty>
     */
    private function getProperties(ReflectionClass $class): iterable
    {
        yield from $class->getProperties();
        while (($class = $class->getParentClass()) !== false) {
            yield from $class->getProperties(ReflectionProperty::IS_PRIVATE);
        }
    }

    private function resolveType(ReflectionType $type, string $parentId, string $location): ?string
    {
        if ($type instanceof ReflectionNamedType) {
            return $type->isBuiltin() ? null : $type->getName();
        }

        // PHP 8.2 represents (A&B)|null as a union rather than a nullable named type.
        if ($type instanceof ReflectionUnionType && $type->allowsNull() && count($type->getTypes()) === 2) {
            foreach ($type->getTypes() as $member) {
                if ($member instanceof ReflectionIntersectionType) {
                    $type = $member;
                    break;
                }
            }
        }

        if (!$type instanceof ReflectionIntersectionType) {
            return null;
        }

        $members = [];
        foreach ($type->getTypes() as $member) {
            $members[] = $member->getName();
        }
        sort($members);

        // Keep the service ID so the normal resolver still handles scope and overrides.
        $matches = [];
        foreach ($members as $id) {
            $class = $this->getIntersectionCandidate($id, $parentId, $members);
            if ($class === null) {
                continue;
            }

            // Prefer a configured service over the same concrete class without a binding.
            if (!isset($matches[$class]) || !isset($this->definitionHints[$matches[$class]])) {
                $matches[$class] = $id;
            }
        }

        if ($matches === []) {
            throw new ContainerException("Cannot inject $type at $location. Bind one of its members to a class satisfying all of them.");
        }
        if (count($matches) > 1) {
            throw new ContainerException("Ambiguous intersection $type at $location. Matching classes: " . implode(", ", array_keys($matches)));
        }

        return reset($matches);
    }

    /** @param list<string> $members */
    private function getIntersectionCandidate(string $id, string $parentId, array $members): ?string
    {
        $visited = [];
        while (isset($this->definitionHints[$id])) {
            $hint = $this->definitionHints[$id];
            if ($hint instanceof FactoryHint) {
                return $hint->satisfiesIntersection($id, $members) ? $id : null;
            }
            if ($hint instanceof ContextDependentDefinitionHint) {
                $id = $hint->getClassNameFor($parentId);
                break;
            }
            if (!$hint instanceof DefinitionHint || isset($visited[$id])) {
                return null;
            }
            if ($hint->getClassName() === $id) {
                break;
            }
            $visited[$id] = true;
            $parentId = $id;
            $id = $hint->getClassName();
        }

        if ($id === null || !class_exists($id) || !(new ReflectionClass($id))->isInstantiable()) {
            return null;
        }
        foreach ($members as $required) {
            if (!is_a($id, $required, true)) {
                return null;
            }
        }

        return $id;
    }

    private function isFileBased(string $id, EntryPointInterface $parentEntryPoint): bool
    {
        if (array_key_exists($id, $this->excludedFileBasedDefinitions)) {
            return false;
        }

        return $parentEntryPoint->isFileBased($this->fileBasedDefinitionConfig);
    }

    private function resetDefinitions(): void
    {
        $this->definitions = [
            ContainerInterface::class => ReferenceDefinition::singleton(
                ContainerInterface::class,
                $this->compilerConfig->getContainerFqcn(),
                true
            ),
            $this->compilerConfig->getContainerFqcn() => new SelfDefinition($this->compilerConfig->getContainerFqcn()),
        ];
    }
}
