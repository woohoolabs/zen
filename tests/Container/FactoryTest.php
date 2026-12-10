<?php

declare(strict_types=1);

namespace WoohooLabs\Zen\Tests\Container;

use ArrayAccess;
use ArrayObject as Collection;
use Closure;
use Countable;
use DateTimeImmutable;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;
use stdClass;
use WoohooLabs\Zen\Config\Hint\FactoryHint;
use WoohooLabs\Zen\Container\Builder\FileSystemContainerBuilder;
use WoohooLabs\Zen\Exception\ContainerException;
use WoohooLabs\Zen\RuntimeContainer;
use WoohooLabs\Zen\Tests\Double\StubCompilerConfig;
use WoohooLabs\Zen\Tests\Double\StubContainerConfig;
use WoohooLabs\Zen\Tests\Fixture\DependencyGraph\Intersection\Consumer;
use WoohooLabs\Zen\Tests\Fixture\DependencyGraph\Intersection\FactoryCollection;

use function bin2hex;
use function date_create_immutable;
use function glob;
use function is_dir;
use function is_file;
use function mkdir;
use function random_bytes;
use function rmdir;
use function sys_get_temp_dir;
use function unlink;

final class FactoryTest extends TestCase
{
    private const SERVICE_VALUE = 42;

    private string $path;

    protected function setUp(): void
    {
        $this->path = sys_get_temp_dir() . "/zen-factory-" . bin2hex(random_bytes(6));
        mkdir($this->path);
    }

    protected function tearDown(): void
    {
        foreach (glob($this->path . "/Definitions/*.php") as $file) {
            unlink($file);
        }
        if (is_dir($this->path . "/Definitions")) {
            rmdir($this->path . "/Definitions");
        }
        if (is_file($this->path . "/container.php")) {
            unlink($this->path . "/container.php");
        }
        rmdir($this->path);
    }

    #[TestWith(["runtime"])]
    #[TestWith(["compiled"])]
    #[TestWith(["files"])]
    public function testFactoriesAutowirePrivateDependenciesAndPreserveScopes(string $mode): void
    {
        $container = $this->container($mode, [Countable::class, "prototype", Consumer::class], [
            stdClass::class => static fn () => (object) ["value" => 42],
            Countable::class => static function (stdClass $item, string $label = "item"): Collection {
                return new Collection([$label => $item]);
            },
            "prototype" => FactoryHint::prototype(static fn (Countable&ArrayAccess $items, ContainerInterface $container) => (object) [
                "items" => $items,
                "container" => $container,
            ]),
        ]);

        $items = $container->get(Countable::class);
        self::assertSame($items, $container->get(Countable::class));
        self::assertSame(42, $items["item"]->value);
        self::assertFalse($container->has(stdClass::class));
        $first = $container->get("prototype");
        self::assertNotSame($first, $container->get("prototype"));
        self::assertSame($items, $first->items);
        self::assertSame($container, $first->container);
        self::assertSame($items, $container->get(Consumer::class)->argument);
    }

    #[TestWith(["runtime"])]
    #[TestWith(["compiled"])]
    public function testPublicStaticMethodCanBeUsedAsAFactory(string $mode): void
    {
        $container = $this->container($mode, [stdClass::class], [stdClass::class => self::makeService(...)]);
        self::assertSame(42, $container->get(stdClass::class)->value);
    }

    public static function makeService(): stdClass
    {
        return (object) ["value" => 42];
    }

    #[TestWith(["runtime"])]
    #[TestWith(["compiled"])]
    public function testFactoryResultMustImplementTheRegisteredInterface(string $mode): void
    {
        $container = $this->container($mode, [Countable::class], [Countable::class => static fn () => new stdClass()]);
        $this->expectException(ContainerException::class);
        $container->get(Countable::class);
    }

    #[TestWith(["runtime"])]
    #[TestWith(["compiled"])]
    public function testFactoryCanSupplyAnIntersectionWithAPrivateConstructor(string $mode): void
    {
        $container = $this->container($mode, [Consumer::class], [
            Countable::class => FactoryCollection::create(...),
        ]);
        self::assertSame(["created"], $container->get(Consumer::class)->argument->getArrayCopy());
    }

    #[TestWith(["runtime"])]
    #[TestWith(["compiled"])]
    public function testDeclaredFactoryIntersectionCanSatisfyAConsumer(string $mode): void
    {
        $container = $this->container($mode, [Consumer::class], [
            Countable::class => static fn (): Countable&ArrayAccess => FactoryCollection::create(),
        ]);
        self::assertInstanceOf(FactoryCollection::class, $container->get(Consumer::class)->getProperty());
    }

    #[TestWith(["runtime"])]
    #[TestWith(["compiled"])]
    public function testPrototypeFactoryRetainsLocalStaticState(string $mode): void
    {
        $container = $this->container($mode, [stdClass::class], [
            stdClass::class => FactoryHint::prototype(static function (): stdClass {
                static $count = 0;

                return (object) ["count" => ++$count];
            }),
        ]);
        self::assertSame(1, $container->get(stdClass::class)->count);
        self::assertSame(2, $container->get(stdClass::class)->count);
    }

    public function testSimpleFactoryFromAnonymousConfigCanBeCompiled(): void
    {
        $config = new class {
            public function factory(): Closure
            {
                return static fn (): stdClass => new stdClass();
            }
        };
        $container = $this->container("compiled", [stdClass::class], [stdClass::class => $config->factory()]);
        self::assertInstanceOf(stdClass::class, $container->get(stdClass::class));
    }

    #[TestWith(["compiled"])]
    #[TestWith(["files"])]
    public function testFactoryPreservesAccessToItsDeclaringClass(string $mode): void
    {
        $container = $this->container($mode, [stdClass::class], [
            stdClass::class => static fn (): stdClass => (object) ["value" => self::SERVICE_VALUE],
        ]);
        self::assertSame(42, $container->get(stdClass::class)->value);
    }

    public function testNamedFunctionCanBeCompiledAsAFactory(): void
    {
        $container = $this->container("compiled", [DateTimeImmutable::class], [
            DateTimeImmutable::class => date_create_immutable(...),
        ]);
        self::assertInstanceOf(DateTimeImmutable::class, $container->get(DateTimeImmutable::class));
    }

    public function testBoundMethodFailsAtCompilation(): void
    {
        $collection = new Collection();
        $this->expectException(ContainerException::class);
        $this->expectExceptionMessage("public and static");
        $this->container("compiled", ["iterator"], ["iterator" => $collection->getIterator(...)]);
    }

    public function testFactoryReturnTypeMustProveAllIntersectionMembers(): void
    {
        $this->expectException(ContainerException::class);
        $this->expectExceptionMessage("Cannot inject");
        $this->container("compiled", [Consumer::class], [
            Countable::class => static fn () => new Collection(),
        ]);
    }

    public function testFactoriesOnTheSameSourceLineAreRejected(): void
    {
        $factories = [static fn () => new stdClass(), static fn () => new Collection()];
        $this->expectException(ContainerException::class);
        $this->expectExceptionMessage("own source line");
        $this->container("compiled", [stdClass::class], [stdClass::class => $factories[0]]);
    }

    public function testCapturingALocalVariableFailsAtCompileTime(): void
    {
        $value = new stdClass();
        $this->expectException(ContainerException::class);
        $this->expectExceptionMessage("captures variables");
        $this->container("compiled", [stdClass::class], [stdClass::class => static fn () => $value]);
    }

    public function testFactoryBoundToTheConfigObjectFailsAtCompileTime(): void
    {
        $this->expectException(ContainerException::class);
        $this->expectExceptionMessage("depends on an object");
        $this->container("compiled", [self::class], [self::class => fn () => $this]);
    }

    public function testScalarFactoryParametersNeedDefaults(): void
    {
        $this->expectException(ContainerException::class);
        $this->expectExceptionMessage("needs a class or interface type");
        $this->container("compiled", [stdClass::class], [stdClass::class => static fn (int $i) => (object) [$i]]);
    }

    /**
     * @param list<string> $entries
     * @param array<string, FactoryHint|Closure> $hints
     */
    private function container(string $mode, array $entries, array $hints): ContainerInterface
    {
        $config = new StubCompilerConfig(
            [new StubContainerConfig($entries, $hints)],
            __NAMESPACE__,
            "Factories" . bin2hex(random_bytes(6)),
            useFileBasedDefinition: $mode === "files"
        );
        if ($mode === "runtime") {
            return new RuntimeContainer($config);
        }

        $file = $this->path . "/container.php";
        (new FileSystemContainerBuilder($config, $file, ""))->build();
        require $file;
        $class = $config->getContainerFqcn();

        return new $class();
    }
}
