<?php

declare(strict_types=1);

namespace WoohooLabs\Zen\Container\Definition;

use ReflectionFunction;
use WoohooLabs\Zen\Container\FactoryCompiler;
use WoohooLabs\Zen\Exception\ContainerException;

use function class_exists;
use function get_debug_type;
use function interface_exists;
use function is_object;
use function var_export;

/** @internal */
final class FactoryDefinition extends ClassDefinition
{
    public function __construct(
        string $id,
        private readonly ReflectionFunction $factory,
        bool $singleton,
        bool $entryPoint,
        bool $fileBased
    ) {
        parent::__construct($id, $singleton, $entryPoint, $fileBased);
    }

    public function reflectFactory(): ReflectionFunction
    {
        return $this->factory;
    }

    protected function createInstance(array $arguments): object
    {
        return self::checkResult($this->id, ($this->factory->getClosure())(...$arguments));
    }

    protected function compileInstance(string $arguments): string
    {
        $factory = (new FactoryCompiler($this->factory->getClosure()))->compileCallable($this->id);

        return "\\" . self::class . "::checkResult(" . var_export($this->id, true) . ", " . $factory . "(" . $arguments . "))";
    }

    public static function checkResult(string $id, mixed $result): object
    {
        if (!is_object($result) || ((class_exists($id) || interface_exists($id)) && !$result instanceof $id)) {
            throw new ContainerException("Factory for '$id' returned " . get_debug_type($result));
        }

        return $result;
    }
}
