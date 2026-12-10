<?php

declare(strict_types=1);

namespace WoohooLabs\Zen\Config\Hint;

use Closure;
use ReflectionClass;
use ReflectionFunction;
use ReflectionIntersectionType;
use ReflectionNamedType;
use WoohooLabs\Zen\Container\Definition\FactoryDefinition;

use function is_a;

final class FactoryHint extends AbstractHint implements DefinitionHintInterface
{
    // @phpstan-ignore missingType.callable (Each factory declares its own autowired parameter list.)
    public static function singleton(Closure $factory): self
    {
        return new self(new ReflectionFunction($factory), "singleton");
    }

    // @phpstan-ignore missingType.callable (Each factory declares its own autowired parameter list.)
    public static function prototype(Closure $factory): self
    {
        return new self(new ReflectionFunction($factory), "prototype");
    }

    private function __construct(
        private readonly ReflectionFunction $factory,
        string $scope
    ) {
        parent::__construct($scope);
    }

    public function toDefinitions(array $entryPoints, array $definitionHints, string $id, bool $isFileBased): array
    {
        return [$id => new FactoryDefinition($id, $this->factory, $this->singleton, isset($entryPoints[$id]), $isFileBased)];
    }

    /**
     * @internal
     *
     * @param list<string> $members
     */
    public function satisfiesIntersection(string $id, array $members): bool
    {
        $type = $this->factory->getReturnType();
        $classes = [$id];
        foreach ($type instanceof ReflectionIntersectionType ? $type->getTypes() : [$type] as $part) {
            if (!$part instanceof ReflectionNamedType || $part->isBuiltin()) {
                continue;
            }

            $scope = $this->factory->getClosureScopeClass();
            $parent = $scope?->getParentClass();
            $class = match ($part->getName()) {
                "self" => $scope?->getName(),
                "static" => $this->factory->getClosureCalledClass()?->getName(),
                "parent" => $parent instanceof ReflectionClass ? $parent->getName() : null,
                default => $part->getName(),
            };
            if ($class !== null) {
                $classes[] = $class;
            }
        }

        foreach ($members as $required) {
            foreach ($classes as $class) {
                if (is_a($class, $required, true)) {
                    continue 2;
                }
            }

            return false;
        }

        return true;
    }
}
