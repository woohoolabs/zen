<?php

declare(strict_types=1);

namespace WoohooLabs\Zen\Container;

use PhpDocReader\PhpDocReader;
use ReflectionClass;
use ReflectionException;
use ReflectionIntersectionType;
use ReflectionNamedType;
use ReflectionType;
use ReflectionUnionType;
use WoohooLabs\Zen\Config\AbstractCompilerConfig;
use WoohooLabs\Zen\Config\Preload\PreloadInterface;

use function array_key_exists;
use function in_array;

final class PreloadDependencyResolver
{
    private readonly PhpDocReader $typeHintReader;
    /** @var PreloadInterface[] */
    private readonly array $preloads;
    /** @var string[] */
    private array $classes = [];

    public function __construct(AbstractCompilerConfig $compilerConfig)
    {
        $this->typeHintReader = new PhpDocReader(ignorePhpDocErrors: true);

        $this->preloads = $compilerConfig->getPreloadMap();
    }

    /**
     * @return string[]
     */
    public function resolvePreloads(): array
    {
        $this->resetClasses();

        foreach ($this->preloads as $id => $preload) {
            $this->resolve($id);
        }

        return $this->classes;
    }

    private function resolve(string $id): void
    {
        if (array_key_exists($id, $this->classes)) {
            return;
        }

        try {
            $reflectionClass = new ReflectionClass($id);

            if ($reflectionClass->isInternal()) {
                return;
            }

            if (in_array($reflectionClass->getName(), ["self", "static", "parent"], true)) {
                return;
            }

            $filename = $reflectionClass->getFileName();
            $this->classes[$id] = $filename !== false ? $filename : "";
            $this->resolveParents($reflectionClass);
            $this->resolveTraits($reflectionClass);
            $this->resolveConstructorArguments($reflectionClass);
            $this->resolveProperties($reflectionClass);
            $this->resolveMethods($reflectionClass);
        } catch (ReflectionException) {
        }
    }

    /**
     * @param ReflectionClass<object> $reflectionClass
     */
    private function resolveParents(ReflectionClass $reflectionClass): void
    {
        foreach ($reflectionClass->getInterfaceNames() as $interface) {
            $this->resolve($interface);
        }

        $parent = $reflectionClass->getParentClass();
        if ($parent === false) {
            return;
        }

        $this->resolve($parent->getName());
    }

    /**
     * @param ReflectionClass<object> $reflectionClass
     */
    private function resolveTraits(ReflectionClass $reflectionClass): void
    {
        foreach ($reflectionClass->getTraitNames() as $trait) {
            $this->resolve($trait);
        }
    }

    /**
     * @param ReflectionClass<object> $reflectionClass
     */
    private function resolveConstructorArguments(ReflectionClass $reflectionClass): void
    {
        $constructor = $reflectionClass->getConstructor();
        if ($constructor === null) {
            return;
        }

        foreach ($constructor->getParameters() as $param) {
            $paramClass = $this->typeHintReader->getParameterClass($param);
            if ($paramClass === null) {
                continue;
            }

            $this->resolve($paramClass);
        }
    }

    /**
     * @param ReflectionClass<object> $reflectionClass
     */
    private function resolveProperties(ReflectionClass $reflectionClass): void
    {
        foreach ($reflectionClass->getProperties() as $property) {
            $propertyType = $property->getType();

            if ($propertyType === null) {
                $propertyClass = $this->typeHintReader->getPropertyClass($property);
                if ($propertyClass !== null) {
                    $this->resolve($propertyClass);
                }
            } else {
                $this->resolveType($propertyType);
            }
        }
    }

    /**
     * @param ReflectionClass<object> $reflectionClass
     */
    private function resolveMethods(ReflectionClass $reflectionClass): void
    {
        foreach ($reflectionClass->getMethods() as $method) {
            foreach ($method->getParameters() as $parameter) {
                $type = $parameter->getType();
                if ($type === null) {
                    $class = $this->typeHintReader->getParameterClass($parameter);
                    if ($class !== null) {
                        $this->resolve($class);
                    }
                } else {
                    $this->resolveType($type);
                }
            }

            $this->resolveType($method->getReturnType());
        }
    }

    private function resolveType(?ReflectionType $type): void
    {
        if ($type instanceof ReflectionNamedType) {
            if ($type->isBuiltin() === false) {
                $this->resolve($type->getName());
            }
        } elseif ($type instanceof ReflectionUnionType || $type instanceof ReflectionIntersectionType) {
            foreach ($type->getTypes() as $member) {
                $this->resolveType($member);
            }
        }
    }

    private function resetClasses(): void
    {
        $this->classes = [];
    }
}
