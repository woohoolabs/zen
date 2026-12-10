<?php

declare(strict_types=1);

namespace WoohooLabs\Zen\Container;

use Laravel\SerializableClosure\Support\ReflectionClosure;
use ReflectionMethod;
use WoohooLabs\Zen\Exception\ContainerException;

use function is_array;
use function is_file;
use function str_contains;
use function trim;
use function var_export;

use const T_FN;
use const T_FUNCTION;

/** @internal */
final class FactoryCompiler extends ReflectionClosure
{
    public function compileCallable(string $id): string
    {
        $scope = $this->getClosureScopeClass();
        $calledClass = $this->getClosureCalledClass();
        if (!str_contains($this->getName(), "{closure")) {
            if ($scope === null) {
                return "\\" . $this->getName();
            }
            $method = new ReflectionMethod($scope->getName(), $this->getName());
            if (!$method->isStatic() || !$method->isPublic() || $calledClass === null || $calledClass->isAnonymous()) {
                throw new ContainerException("Factory method for '$id' must be public and static to compile");
            }

            return "\\" . $calledClass->getName() . "::" . $method->getName();
        }

        $file = $this->getFileName();
        if ($file === false || !is_file($file)) {
            throw new ContainerException("Factory for '$id' needs a PHP source file to compile");
        }
        if ($this->getClosureUsedVariables() !== []) {
            throw new ContainerException("Factory for '$id' captures variables. Pass dependencies as typed factory parameters instead");
        }

        // Reflection exposes source lines, but cannot distinguish two closures starting on one line.
        $found = false;
        foreach ($this->getTokens() as $token) {
            if (!is_array($token) || $token[2] !== $this->getStartLine() || ($token[0] !== T_FN && $token[0] !== T_FUNCTION)) {
                continue;
            }
            if ($found) {
                throw new ContainerException("Place each factory for '$id' on its own source line");
            }
            $found = true;
        }

        if ($this->isBindingRequired()) {
            throw new ContainerException("Factory for '$id' depends on an object. Pass it as a typed factory parameter instead");
        }
        if ($scope?->isAnonymous() === true || $scope?->getName() !== $calledClass?->getName()) {
            if ($this->isScopeRequired()) {
                throw new ContainerException("Factory for '$id' needs its original class scope to compile");
            }
            if ($scope?->isAnonymous() === true) {
                $scope = null;
            }
        }

        $source = trim($this->getCode(), " \t\n\r;");
        $scopeName = var_export($scope?->getName(), true);
        if ($scope !== null && !$this->isScopeRequired()) {
            // Standalone builds may omit the config class that declared a self-contained factory.
            $scopeName = "\\class_exists($scopeName) ? $scopeName : null";
        }
        $key = var_export($id, true);

        return "(\$this->factoryClosures[$key] ??= \\Closure::bind($source, null, $scopeName))";
    }
}
