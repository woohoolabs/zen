<?php

declare(strict_types=1);

namespace WoohooLabs\Zen\Container\Definition;

use ReflectionParameter;
use WoohooLabs\Zen\Container\DefinitionCompilation;
use WoohooLabs\Zen\Container\DefinitionInstantiation;
use WoohooLabs\Zen\Container\PropertyInjector;

use function array_key_exists;
use function array_keys;
use function array_reverse;
use function is_string;
use function var_export;

class ClassDefinition extends AbstractDefinition
{
    /** @var array<int|string, array{class?: string, value?: mixed, default?: ReflectionParameter}> */
    private array $constructorArguments = [];
    /** @var array<class-string|'', array<string, array{class?: string, value?: mixed}>> */
    private array $properties = [];
    private bool $needsDependencyResolution = true;

    /**
     * @param array<string, string|int|float|bool|array<mixed, mixed>|null> $overriddenConstructorParameters
     * @param array<string, string|int|float|bool|array<mixed, mixed>|null> $overriddenProperties
     */
    public static function singleton(
        string $className,
        bool $isEntryPoint = false,
        bool $isFileBased = false,
        array $overriddenConstructorParameters = [],
        array $overriddenProperties = [],
        int $singletonReferenceCount = 0,
        int $prototypeReferenceCount = 0
    ): ClassDefinition {
        return new self(
            $className,
            true,
            $isEntryPoint,
            $isFileBased,
            $overriddenConstructorParameters,
            $overriddenProperties,
            $singletonReferenceCount,
            $prototypeReferenceCount
        );
    }

    /**
     * @param array<string, string|int|float|bool|array<mixed, mixed>|null> $overriddenConstructorParameters
     * @param array<string, string|int|float|bool|array<mixed, mixed>|null> $overriddenProperties
     */
    public static function prototype(
        string $className,
        bool $isEntryPoint = false,
        bool $isFileBased = false,
        array $overriddenConstructorParameters = [],
        array $overriddenProperties = [],
        int $singletonReferenceCount = 0,
        int $prototypeReferenceCount = 0
    ): ClassDefinition {
        return new self(
            $className,
            false,
            $isEntryPoint,
            $isFileBased,
            $overriddenConstructorParameters,
            $overriddenProperties,
            $singletonReferenceCount,
            $prototypeReferenceCount
        );
    }

    /**
     * @param array<string, string|int|float|bool|array<mixed, mixed>|null> $overriddenConstructorParameters
     * @param array<string, string|int|float|bool|array<mixed, mixed>|null> $overriddenProperties
     */
    public function __construct(
        string $className,
        bool $isSingleton = true,
        bool $isEntryPoint = false,
        bool $isFileBased = false,
        private readonly array $overriddenConstructorParameters = [],
        private readonly array $overriddenProperties = [],
        int $singletonReferenceCount = 0,
        int $prototypeReferenceCount = 0
    ) {
        parent::__construct(
            $className,
            $isSingleton,
            $isEntryPoint,
            $isFileBased,
            $singletonReferenceCount,
            $prototypeReferenceCount
        );
    }

    public function getClassName(): string
    {
        return $this->id;
    }

    public function addConstructorArgumentFromClass(string $className): ClassDefinition
    {
        $this->constructorArguments[] = ["class" => $className];

        return $this;
    }

    public function addConstructorArgumentFromValue(mixed $value): ClassDefinition
    {
        $this->constructorArguments[] = ["value" => $value];

        return $this;
    }

    public function addConstructorArgumentFromDefault(ReflectionParameter $parameter): ClassDefinition
    {
        $this->constructorArguments[] = ["default" => $parameter];

        return $this;
    }

    public function addConstructorArgumentFromOverride(string $name): ClassDefinition
    {
        $this->constructorArguments[] = ["value" => $this->overriddenConstructorParameters[$name] ?? null];

        return $this;
    }

    /** @internal */
    public function addNamedConstructorArgumentFromOverride(string $name): ClassDefinition
    {
        $this->constructorArguments[$name] = ["value" => $this->overriddenConstructorParameters[$name] ?? null];

        return $this;
    }

    public function addPropertyFromClass(string $name, string $className): ClassDefinition
    {
        $this->properties[""][$name] = ["class" => $className];

        return $this;
    }

    public function addPropertyFromOverride(string $name): ClassDefinition
    {
        $this->properties[""][$name] = ["value" => $this->overriddenProperties[$name] ?? null];

        return $this;
    }

    /**
     * @internal
     *
     * @param class-string $declaringClass
     */
    public function addResolvedProperty(string $declaringClass, string $name, ?string $dependency): ClassDefinition
    {
        if ($declaringClass === $this->id) {
            return $dependency === null ? $this->addPropertyFromOverride($name) : $this->addPropertyFromClass($name, $dependency);
        }

        $this->properties[$declaringClass][$name] = $dependency === null
            ? ["value" => $this->overriddenProperties[$name] ?? null]
            : ["class" => $dependency];

        return $this;
    }

    public function needsDependencyResolution(): bool
    {
        return $this->needsDependencyResolution;
    }

    public function resolveDependencies(): DefinitionInterface
    {
        $this->needsDependencyResolution = false;

        return $this;
    }

    public function isDefinitionInlinable(string $parentId = ""): bool
    {
        if ($this->isFileBased($parentId)) {
            return true;
        }

        if ($this->getSingletonReferenceCount() >= 1 || $this->getPrototypeReferenceCount() >= 1) {
            return false;
        }

        return true;
    }

    public function isConstructorParameterOverridden(string $name): bool
    {
        return array_key_exists($name, $this->overriddenConstructorParameters);
    }

    /**
     * @return list<string>
     */
    public function getOverriddenConstructorParameters(): array
    {
        return array_keys($this->overriddenConstructorParameters);
    }

    public function isPropertyOverridden(string $name): bool
    {
        return array_key_exists($name, $this->overriddenProperties);
    }

    /**
     * @return list<string>
     */
    public function getOverriddenProperties(): array
    {
        return array_keys($this->overriddenProperties);
    }

    /**
     * @return string[]
     */
    public function getClassDependencies(): array
    {
        $dependencies = [];

        foreach ($this->constructorArguments as $constructorArgument) {
            if (array_key_exists("class", $constructorArgument)) {
                $dependencies[] = $constructorArgument["class"];
            }
        }

        foreach ($this->properties as $properties) {
            foreach ($properties as $property) {
                if (array_key_exists("class", $property)) {
                    $dependencies[] = $property["class"];
                }
            }
        }

        return $dependencies;
    }

    public function instantiate(DefinitionInstantiation $instantiation, string $parentId): mixed
    {
        if ($this->singleton === false) {
            return $this->instantiateClass($instantiation);
        }

        return $instantiation->singletonEntries[$this->id] ?? $instantiation->singletonEntries[$this->id] = $this->instantiateClass($instantiation);
    }

    /**
     * @param string[] $preloadedClasses
     */
    public function compile(
        DefinitionCompilation $compilation,
        string $parentId,
        int $indentationLevel,
        bool $inline = false,
        array $preloadedClasses = []
    ): string {
        $indent = $this->indent($indentationLevel);
        $tab = $this->indent(1);
        $hasConstructorArguments = $this->constructorArguments !== [];

        $code = "";

        if ($inline === false) {
            $code .= "{$indent}return ";
        }

        if ($this->isSingletonCheckEliminable($parentId) === false) {
            $code .= $compilation->singletonSlot($this->id) . " = ";
        }

        $constructorIndentationLevel = $indentationLevel;
        foreach (array_reverse(array_keys($this->properties)) as $scope) {
            $code .= $scope === ""
                ? "\$this->setClassProperties(\n"
                : "\\" . PropertyInjector::class . "::inject('$scope',\n";
            $code .= $this->indent(++$constructorIndentationLevel);
        }

        $arguments = "";
        $constructorIndent = $this->indent($constructorIndentationLevel);

        foreach ($this->constructorArguments as $key => $constructorArgument) {
            if (array_key_exists("class", $constructorArgument)) {
                $definition = $compilation->getDefinition($constructorArgument["class"]);

                $arguments .= "\n{$constructorIndent}{$tab}" . $this->compileEntryReference(
                    $definition,
                    $compilation,
                    $constructorIndentationLevel + 1,
                    $preloadedClasses
                ) . ",";
            } elseif (isset($constructorArgument["default"])) {
                $name = $constructorArgument["default"]->getName();
                $arguments .= "\n{$constructorIndent}{$tab}(new \\ReflectionParameter([\\{$this->id}::class, '__construct'], '$name'))->getDefaultValue(),";
            } elseif (array_key_exists("value", $constructorArgument)) {
                $name = is_string($key) ? "$key: " : "";
                $arguments .= "\n{$constructorIndent}{$tab}$name" . $this->serializeValue($constructorArgument["value"]) . ",";
            }
        }

        if ($hasConstructorArguments) {
            $arguments .= "\n{$constructorIndent}";
        }
        $code .= $this->compileInstance($arguments);

        $propertyLevel = $constructorIndentationLevel;
        foreach ($this->properties as $properties) {
            $indent = $this->indent(--$propertyLevel);
            $code .= ",\n";
            $code .= "{$indent}{$tab}[\n";
            foreach ($properties as $propertyName => $property) {
                if (array_key_exists("class", $property)) {
                    $definition = $compilation->getDefinition($property["class"]);

                    $code .= "{$indent}{$tab}{$tab}'$propertyName' => " . $this->compileEntryReference(
                        $definition,
                        $compilation,
                        $propertyLevel + 2,
                        $preloadedClasses
                    ) . ",\n";
                } elseif (array_key_exists("value", $property)) {
                    $code .= "{$indent}{$tab}{$tab}'$propertyName' => " . $this->serializeValue($property["value"]) . ",\n";
                }
            }
            $code .= "{$indent}{$tab}]\n";
            $code .= "{$indent})";
        }

        if ($inline === false) {
            $code .= ";\n";
        }

        return $code;
    }

    private function instantiateClass(DefinitionInstantiation $instantiation): object
    {
        $arguments = [];
        foreach ($this->constructorArguments as $key => $argument) {
            if (array_key_exists("class", $argument)) {
                $arguments[$key] = $instantiation->definitions[$argument["class"]]->instantiate($instantiation, $this->id);
            } elseif (isset($argument["default"])) {
                $arguments[$key] = $argument["default"]->getDefaultValue();
            } elseif (array_key_exists("value", $argument)) {
                $arguments[$key] = $argument["value"];
            }
        }

        $className = $this->id;
        $object = $this->createInstance($arguments);

        foreach ($this->properties as $scope => $properties) {
            $values = [];
            foreach ($properties as $name => $property) {
                if (array_key_exists("class", $property)) {
                    $values[$name] = $instantiation->definitions[$property["class"]]->instantiate($instantiation, $className);
                } elseif (array_key_exists("value", $property)) {
                    $values[$name] = $property["value"];
                }
            }
            PropertyInjector::inject($scope === "" ? $object::class : $scope, $object, $values);
        }

        return $object;
    }

    /** @param array<int|string, mixed> $arguments */
    protected function createInstance(array $arguments): object
    {
        $class = $this->id;

        return new $class(...$arguments);
    }

    protected function compileInstance(string $arguments): string
    {
        return "new \\" . $this->getClassName() . "(" . $arguments . ")";
    }

    private function serializeValue(mixed $value): string
    {
        return var_export($value, true);
    }
}
