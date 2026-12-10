# Woohoo Labs. Zen

[![Latest Version on Packagist][ico-version]][link-version]
[![Software License][ico-license]](LICENSE)
[![Build Status][ico-build]][link-build]
[![Coverage Status][ico-coverage]][link-coverage]
[![Total Downloads][ico-downloads]][link-downloads]
[![Gitter][ico-support]][link-support]

**Woohoo Labs. Zen is a very fast and easy-to-use, PSR-11 (former Container-Interop) compliant DI Container.**

## Table of Contents

* [Introduction](#introduction)
* [Install](#install)
* [Basic Usage](#basic-usage)
* [Advanced Usage](#advanced-usage)
* [Examples](#examples)
* [Versioning](#versioning)
* [Change Log](#change-log)
* [Testing](#testing)
* [Contributing](#contributing)
* [Support](#support)
* [Credits](#credits)
* [License](#license)

## Introduction

### Rationale

Although Dependency Injection is one of the most fundamental principles of Object Oriented Programming, it doesn't
get as much attention as it should. To make things even worse, there are quite some misbeliefs around the topic which
can prevent people from applying the theory correctly.

Besides using Service Location, the biggest misbelief certainly is that Dependency Injection requires very complex tools
called DI Containers. And we all deem to know that their performance is ridiculously low. Woohoo Labs. Zen was born after
the realization of the fact that these fallacies were true indeed back in 2016.

That's why I tried to create a DI container which makes configuration as explicit and convenient as possible,
which enforces the correct usage of Dependency Injection while providing
[outstanding performance](https://rawgit.com/kocsismate/php-di-container-benchmarks/master/var/benchmark.html) according
to [my benchmarks](https://github.com/kocsismate/php-di-container-benchmarks). That's how Zen was born. Although
I imagined a very simple container initially, with only the essential feature set, over the time, Zen managed to feature
the most important capabilities of the most popular DI Containers currently available.

Fortunately, since the birth of Zen a lot of progress have been made in the DI Container ecosystem: many containers almost
doubled their performance, autowiring and compilation became more popular, but one thing didn't change: Zen is still
one of the fastest PHP containers out there.

### Features

- [PSR-11](https://www.php-fig.org/psr/psr-11/) (former Container-Interop) compliance
- Supports compilation for [maximum performance](https://rawgit.com/kocsismate/php-di-container-benchmarks/master/var/benchmark.html)
- Supports constructor and property injection
- Supports the notion of scopes (Singleton and Prototype)
- Supports autowiring, including [intersection types](#intersection-types)
- Supports scalar and context-dependent injection
- Supports dynamic usage for development
- Supports generating a [preload file](https://wiki.php.net/rfc/preload)

## Install

The only thing you need is [Composer](https://getcomposer.org) before getting started. Then run the command below to get
the latest version:

```bash
$ composer require woohoolabs/zen
```

> Note: The tests and examples won't be downloaded by default. You have to use `composer require woohoolabs/zen --prefer-source`
or clone the repository if you need them.

Zen 4 requires PHP 8.1 or later. When upgrading from Zen 3, rebuild your compiled container and preload file.
If you extend the generated container, make sure your overrides accept string IDs for `get()` and `has()` and
declare return types compatible with the generated entry methods.
For PHP 8.0, use Zen 3.1. For PHP 7.4, use Zen 2.8.0, and for PHP 7.1, use Zen 2.7.2.

## Basic Usage

### Using the container

As Zen is a PSR-11 compliant container, it supports the `$container->has()` and
`$container->get()` methods as defined by [`ContainerInterface`](https://www.php-fig.org/psr/psr-11/).

### Types of injection

Only constructor and property injection of objects and scalar types are supported by Zen.

In order to use constructor injection, you have to declare the type of the parameters or add a `@param` PHPDoc tag for them. If a
parameter has a default value then this value will be injected. Here is an example of a constructor with valid parameters:

```php
/**
 * @param B $b
 */
public function __construct(A $a, $b, $c = true)
{
    // ...
}
```

In order to use property injection, you have to annotate your properties with `#[Inject]` (mind case-sensitivity!), and
provide their type via either a type declaration or a `@var` PHPDoc tag, as shown below:

```php
#[Inject]
/** @var A */
private $a;

#[Inject]
private B $b;
```

As a rule of thumb, you should only rely on constructor injection, because using test doubles in your unit tests
instead of your real dependencies becomes much easier this way. Property injection can be acceptable for those classes
that aren't unit tested. I prefer this type of injection in my controllers, but nowhere else.

### Intersection types

Both the compiled container and `RuntimeContainer` can inject a single object that satisfies every member of an
intersection. For example, this constructor requires a collection that supports both indexed access and counting.

```php
class Cart
{
    public function __construct(
        private readonly ArrayAccess&Countable $items
    ) {
    }
}
```

Bind either member to an implementation of both interfaces in your [container configuration](#configuring-the-container).

```php
protected function getDefinitionHints(): array
{
    return [
        Countable::class => ArrayObject::class,
    ];
}
```

The same rule applies to properties marked with `#[Inject]`. Zen considers the [hints](#hints) for the declared
members and any concrete class in the intersection. For example, `ArrayObject&Countable` works without a hint.
Zen does not scan unrelated services. Multiple bindings to the same implementation count as one match.
If no class satisfies all members, or if several different classes match, Zen throws a `ContainerException`
that identifies the parameter or property. Use a [context-dependent hint](#context-dependent-dependency-injection)
to select an implementation for a specific consumer.

On PHP 8.2 and later, Zen also resolves `(ArrayAccess&Countable)|null`. A constructor parameter with a default
value still uses that default. Zen does not choose between alternatives such as `A|B`. The
[preload generator](#generating-a-preload-file) follows all members of both unions and intersections.

### Building the container

Zen is a compiled DI Container which means that every time you update a dependency of a class, you have to recompile
the container in order for it to reflect the changes. This is a major weakness of compiled containers during development,
but that's why Zen also offers a dynamic container implementation which is introduced [later](#dynamic-container).

Compilation is possible by running the following command from your project's root directory:

```bash
$ ./vendor/bin/zen build CONTAINER_PATH COMPILER_CONFIG_CLASS_NAME
```

> Please make sure you escape the `COMPILER_CONFIG_CLASS_NAME` argument when using namespaces, like below:

```bash
./vendor/bin/zen build /var/www/app/Container/Container.php "App\\Container\\CompilerConfig"
```

This results in a new file `CONTAINER_PATH` (e.g.: "/var/www/app/Container/Container.php") which can be directly
instantiated (assuming autoloading is properly set up) in your project. No other configuration is needed during runtime
by default.

```php
$container = new Container();
```

In case of very big projects, you might run out of memory when building the container. You can circumvent this issue by manually
setting the memory limit:

 ```bash
 ./vendor/bin/zen --memory-limit="128M" build /var/www/app/Container/Container.php "App\\Container\\CompilerConfig"
 ```

Besides via the CLI, you can also build the Container via PHP itself:

```php
$builder = new FileSystemContainerBuilder(new CompilerConfig(), "/var/www/src/Container/Container.php", "");
$builder->build();
```

> It's up to you where you generate the container but please be aware that file system speed can affect the time consumption
of the compilation as well as the performance of your application. On the other hand, it's much more convenient to put
the container in a place where it is easily reachable as you might occasionally need to debug it.

### Configuring the compiler

What about the `COMPILER_CONFIG_CLASS_NAME` argument? This must be the fully qualified name of a class which extends
`AbstractCompilerConfig`. Let's see an [example](https://github.com/woohoolabs/zen/blob/master/examples/CompilerConfig.php)!

```php
class CompilerConfig extends AbstractCompilerConfig
{
    public function getContainerNamespace(): string
    {
        return "App\\Container";
    }

    public function getContainerClassName(): string
    {
        return "Container";
    }

    public function useConstructorInjection(): bool
    {
        return true;
    }

    public function usePropertyInjection(): bool
    {
        return true;
    }

    public function getContainerConfigs(): array
    {
        return [
            new ContainerConfig(),
        ];
    }
}
```

By providing the prior configuration to the build command, an `App\Container\Container` class will be
generated and the compiler will resolve constructor dependencies via type hinting and PHPDoc comments as well as property
dependencies marked with `#[Inject]`.

### Configuring the container

We only mentioned so far how to configure the compiler, but we haven't talked about container configuration. This can
be done by returning an array of `AbstractContainerConfig` child instances in the `getContainerConfigs()`
method of the compiler config. Let's see an [example]((https://github.com/woohoolabs/zen/blob/master/examples/ContainerConfig.php))
for the container configuration too:

```php
class ContainerConfig extends AbstractContainerConfig
{
    protected function getEntryPoints(): array
    {
        return [
            // Define all classes in a PSR-4 namespace as Entry Points
            Psr4NamespaceEntryPoint::create('WoohooLabs\Zen\Examples\Controller'),

            // Define all classes in a directory as Entry Points
            WildcardEntryPoint::create(__DIR__ . "/Controller"),

            // Define a class as Entry Point
            ClassEntryPoint::create(UserController::class),
        ];
    }

    protected function getDefinitionHints(): array
    {
        return [
            // Bind the Container class to the ContainerInterface (Singleton scope by default)
            ContainerInterface::class => Container::class,

            // Bind the Request class to the RequestInterface (Prototype scope)
            RequestInterface::class => DefinitionHint::prototype(Request::class),

            // Bind the Response class to the ResponseInterface (Singleton scope)
            ResponseInterface::class => DefinitionHint::singleton(Response::class),
        ];
    }

    protected function getWildcardHints(): array
    {
        return [
            // Bind all classes in the specified PSR-4 namespaces to each other based on patterns
            new Psr4WildcardHint(
                'WoohooLabs\Zen\Examples\Domain\*RepositoryInterface',
                'WoohooLabs\Zen\Examples\Infrastructure\Mysql*Repository'
            ),

            // Bind all classes in the specified directories to each other based on patterns
            new WildcardHint(
                __DIR__ . "/Domain",
                'WoohooLabs\Zen\Examples\Domain\*RepositoryInterface',
                'WoohooLabs\Zen\Examples\Infrastructure\Mysql*Repository'
            ),
        ];
    }
}
```

Configuring the container consist of the following two things: defining your Entry Points (in the `getEntryPoints()`
method) and passing Hints for the compiler (via the `getDefinitionHints()` and `getWildcardHints()` methods).

### Entry Points

Entry Points are such classes that are to be directly retrieved from the DI Container (for instance Controllers and
Middleware usually fall in this category). This means that you can __only__ fetch Entry Points from the Container with
the `$container->get()` method and nothing else.

Entry Points are not only special because of this, but also because their dependencies are automatically discovered during
the compilation phase resulting in the full object graph (this feature is usually called as "autowiring").

The following example shows a configuration which instructs the compiler to recursively search for all classes in the
`Controller` directory and discover all of their dependencies. Please note that only concrete classes are included by default,
and detection is done recursively.

```php
protected function getEntryPoints(): array
{
    return [
        new WildcardEntryPoint(__DIR__ . "/Controller"),
    ];
}
```

If you use PSR-4, there is a more convenient and performant way to define multiple Entry Points at once:

```php
protected function getEntryPoints(): array
{
    return [
        new Psr4NamespaceEntryPoint('Src\Controller'),
    ];
}
```

This way, you can define all classes in a specific PSR-4 namespace as Entry Point. Please note that only concrete
classes are included by default and detection is done recursively.

For immutable deployments, you can reuse PSR-4 discovery results across PHP processes. Set
`ZEN_NAMESPACE_CACHE_DIR` to an existing, application-owned directory for the current release, for example
`/var/cache/my-app/releases/$RELEASE_ID/zen`. The first lookup writes the class list. Later builds and runtime
containers reuse it. Give each new application or dependency revision a fresh directory, or clear the cache
when changing classes or autoload mappings. Leave the variable unset during development for live discovery.

Last but not least, you are able to define Entry Points individually too:

```php
protected function getEntryPoints(): array
{
    return [
        new ClassEntryPoint(UserController::class),
    ];
}
```

### Hints

Hints tell the compiler how to properly resolve a dependency. This can be necessary when you depend on an
interface or an abstract class because they are obviously not instantiatable. With hints, you are able to bind
implementations to your interfaces or concretions to your abstract classes. The following example binds the
`Container` class to `ContainerInterface` (in fact, you don't have to bind these two classes together, because this
very configuration is automatically set during compilation).

```php
protected function getDefinitionHints(): array
{
    return [
        ContainerInterface::class => Container::class,
    ];
}
```

A closure in `getDefinitionHints()` creates a singleton on first use. Wrap it in `FactoryHint::prototype()` to
create a service for each lookup. For example, an HTTP application can build a request from the current PHP globals
and give each response its own body stream.

```php
use Laminas\Diactoros\Response;
use Laminas\Diactoros\ServerRequestFactory;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use WoohooLabs\Zen\Config\Hint\FactoryHint;

// Inside your container config
protected function getDefinitionHints(): array
{
    return [
        ServerRequestInterface::class => static fn (): ServerRequestInterface => ServerRequestFactory::fromGlobals(),
        ResponseInterface::class => FactoryHint::prototype(static fn (): ResponseInterface => new Response("php://temp")),
    ];
}
```

Zen resolves required class and interface parameters on the factory, including supported intersection types.
For example, `static fn (LoggerInterface $logger): Worker => new Worker($logger, 4)` injects the configured logger.
Optional parameters keep their PHP defaults. The factory supplies the fully initialized object.

To compile an anonymous factory, define it in a PHP source file, start each closure on its own line, and pass dependencies
as parameters. Captured local variables and `$this` are available in the runtime container only. The compiler copies
the closure into a strict-types PHP file. If the closure accesses private members of its declaring class, that class must
be autoloadable when the service is created. A named function or a public static method can also be supplied as a
first-class callable, for example `ServerRequestFactory::fromGlobals(...)`.

Wildcard Hints can be used when you want to bind your classes in masses. Basically, they recursively search for all your
classes in a directory specified by the first parameter, and bind those classes together which can be matched by the
provided patterns. The following example

```php
protected function getWildcardHints(): array
{
    return [
        new WildcardHint(
            __DIR__ . "/Domain",
            'WoohooLabs\Zen\Examples\Domain\*RepositoryInterface',
            'WoohooLabs\Zen\Examples\Infrastructure\Mysql*Repository'
        ),
    ];
}
```

will bind

`UserRepositoryInterface` to `MysqlUserRepository`.

If you use PSR-4, there is another - more convenient and performant - way to define the above settings:

```php
protected function getWildcardHints(): array
{
    return [
        new Psr4WildcardHint(
            'WoohooLabs\Zen\Examples\Domain\*RepositoryInterface',
            'WoohooLabs\Zen\Examples\Infrastructure\Mysql*Repository'
        ),
    ];
}
```

This does exactly the same thing as what `WildcardHint` did.

> Note that currently, namespace detection is not recursive; you are only able to use the wildcard character in the class name part,
but not in the namespace (so `WoohooLabs\Zen\Examples\*\UserRepositoryInterface` is invalid); and only `*` supported as
a wildcard character.

### Scopes

Zen is able to control the lifetime of your container entries via the notion of scopes. By default, all entries retrieved
from the container have `Singleton` scope, meaning that they are only instantiated at the first retrieval, and the same
instance will be returned on the subsequent fetches. `Singleton` scope works well for stateless objects.

On the other hand, container entries of `Prototype` scope are instantiated at every retrieval, so that is makes it
possible to store stateful objects in the container. You can hint a container entry as `Prototype` with the
`DefinitionHint::prototype()` construct as follows:

```php
protected function getDefinitionHints(): array
{
    return [
        ContainerInterface::class => DefinitionHint::prototype(Container::class),
    ];
}
```

You can use `WildcardHint::prototype()` to hint your Wildcard Hints the same way too.

## Advanced Usage

### Scalar injection

Scalar injection makes it possible to pass scalar values to an object in the form of constructor arguments or properties.
As of v2.5, Zen supports scalar injection natively. You can use [Hints](#hints) for this purpose as you can see in the
following example:

```php
protected function getDefinitionHints(): array
{
    return [
        UserRepositoryInterface::class => DefinitionHint::singleton(MySqlUserRepository::class)
            ->setParameter("mysqlUser", "root")
            ->setParameter("mysqlPassword", "root")
            ->setParameter("mysqlPort", 3306)
            ->setProperty("mysqlModes", ["ONLY_FULL_GROUP_BY", "STRICT_TRANS_TABLES", "NO_ZERO_IN_DATE"]),
    ];
}
```

Here, we instructed the DI Container to pass MySQL connection details as constructor arguments to the `MySqlUserRepository`
class. Also, we initialized the `MySqlUserRepository::$mysqlModes` property with an array.

Alternatively, you can use the following technique to simulate scalar injection: extend the class whose constructor parameters
contain scalar types, and provide the arguments in question via `parent::__construct()` in the constructor of the child class.
Finally, add the appropriate [Hint](#hints) to the container configuration so that the child class should be used instead of
the parent class.

### Context-dependent dependency injection

Sometimes - usually for bigger projects - it can be useful to be able to inject different implementations of the same
interface as dependency. Before Zen 2.4.0, you couldn't achieve this unless you used some trick (like extending the
original interface and configuring the container accordingly). Now, context-dependent injection is supported out of the
box by Zen!

Imagine the following case:

```php
class NewRelicHandler implements LoggerInterface {}

class PhpConsoleHandler implements LoggerInterface {}

class MailHandler implements LoggerInterface {}

class ServiceA
{
    public function __construct(LoggerInterface $logger) {}
}

class ServiceB
{
    public function __construct(LoggerInterface $logger) {}
}

class ServiceC
{
    public function __construct(LoggerInterface $logger) {}
}
```

If you would like to use `NewRelicHandler` in `ServiceA`, but `PhpConsoleHandler` in `ServiceB` and `MailHandler` in any
other classes (like `ServiceC`) then you have to configure the [definition hints](#hints) this way:

```php
protected function getDefinitionHints(): array
{
    return [
        LoggerInterface::class => ContextDependentDefinitionHint::create()
            ->setClassContext(
                NewRelicHandler::class,
                [
                    ServiceA::class,
                ]
            )
            ->setClassContext(
                new DefinitionHint(PhpConsoleHandler::class),
                [
                    ServiceB::class,
                ]
            )
            ->setDefaultClass(MailHandler::class),
    ];
}
```

The code above can be read the following way: when the classes listed in the second parameter of the `setClassContext()` methods
depend on the class/interface in the key of the specified array item (`ServiceA` depends on `LoggerInterface` in the example),
then the class/[definition hint](#hints) in the first parameter will be resolved by the container. If any other class depends
on it, then the class/[definition hint](#hints) in the first parameter of the `setDefaultClass()` method will be resolved.

> Note that if you don't set a default implementation (either via the `setDefaultClass()` method or via constructor parameter)
then a `ContainerException` will be thrown if the interface is injected as a dependency of any class other than the listed
ones in the second parameter of the `setClassContext()` method calls.

### Generating a preload file

Preloading is a [feature](https://wiki.php.net/rfc/preload) introduced in PHP 7.4 for optimizing performance by compiling
PHP files and loading them into shared memory when PHP starts up using a dedicated preload file.

According to an [initial benchmark](https://github.com/composer/composer/issues/7777#issuecomment-440268416), the best speedup
can be achieved by only preloading the "hot" files: those ones which are used the most often. Another gotcha is that in order
for preload to work, every class dependency of a preloaded file must also be preloaded. Zen follows parent classes,
interfaces, traits, and the types declared on properties, parameters and return values. For both union types (`A|B`)
and intersection types (`A&B`), Zen includes both `A` and `B` in the preload file.

If you want to create a preload file, first, configure your [Compiler Configuration](#configuring-the-compiler) by adding
the following method:

```php
public function getPreloadConfig(): PreloadConfigInterface
{
    return PreloadConfig::create()
        ->setPreloadedClasses(
            [
                Psr4NamespacePreload::create('WoohooLabs\Zen\Examples\Domain'),
                ClassPreload::create('WoohooLabs\Zen\Examples\Utils\AnimalUtil'),
            ]
        )
        ->setPreloadedFiles(
            [
                __DIR__ . "/examples/Utils/UserUtil.php",
            ]
        );
}
```

This configuration indicates that we want to preload the following:
- All classes and all their dependencies in the `WoohooLabs\Zen\Examples\Domain` namespace
- The `WoohooLabs\Zen\Examples\Utils\AnimalUtil` class and all its dependencies
- The `examples/Utils/UserUtil.php` file (dependency resolution isn't performed in case of files)

By default, the PHP files in the preload file will be referenced absolutely. However, if you provide a base path for the
`PreloadConfig` (either via its constructor, or via the `PreloadConfig::setRelativeBasePath()` method), file references will
become relative.

In order to create the preload file, you have two possibilities:

1. Build the preload file along with the container:
```bash
./vendor/bin/zen --preload="/var/www/examples/preload.php" build /var/www/examples/Container.php "WoohooLabs\\Zen\\Examples\\CompilerConfig"
```

Zen generates `/var/www/examples/preload.php` first and uses the resulting class list when compiling `/var/www/examples/Container.php`.

2. Build the preload file separately:
```bash
./vendor/bin/zen preload /var/www/examples/preload.php "WoohooLabs\\Zen\\Examples\\CompilerConfig"
```

This way, only the preload file is created as `/var/www/examples/Container.php`.

### File-based definitions

This is another optimization which was [inspired by Symfony](https://github.com/symfony/symfony/pull/23678): if you have
hundreds or even thousands of entries in the compiled container, then you may be better off separating the content
of the container into different files.

There are two ways of enabling this feature:

- Globally: Configure your [Compiler Configuration](#configuring-the-compiler) by adding this method:
```php
public function getFileBasedDefinitionConfig(): FileBasedDefinitionConfigInterface
{
    return FileBasedDefinitionConfig::enabledGlobally("Definitions");
}
```

This way, all definitions will be in separate files. Note that the first parameter in the example above is the directory
where the definitions are generated, relative to the container itself. This directory is automatically deleted and created
during compilation, so be cautious with it.

- To store only selected entry points in separate files, return `FileBasedDefinitionConfig::disabledGlobally("Definitions")`
  from `getFileBasedDefinitionConfig()` and mark those entry points with `fileBased()`.

```php
protected function getEntryPoints(): array
{
    return [
        Psr4NamespaceEntryPoint::create('Src\Controller')
            ->fileBased(),

        WildcardEntryPoint::create(__DIR__ . "/Controller")
            ->fileBased(),

        ClassEntryPoint::create(Class10::class)
            ->disableFileBased(),
    ];
}
```

### Dynamic container

You probably don't want to recompile the container all the time during development. That's where a dynamic container
helps you:

```php
$container = new RuntimeContainer(new CompilerConfig());
```

> Note that the dynamic container is only suitable for development purposes because it is much slower than the
compiled one - however it is still faster than some of the most well-known DI Containers.

## Examples

If you want to see how Zen works, have a look at the [examples](https://github.com/woohoolabs/zen/tree/master/examples)
folder, where you can find an example configuration (`CompilerConfig`). If `docker-compose` and `make` is available
on your system, then just run the following commands in order to build a container:

```bash
make composer-install  # Install the Composer dependencies
make build             # Build the container into the examples/Container.php
```

## Versioning

This library follows [SemVer v2.0.0](https://semver.org/).

## Change Log

Please see [CHANGELOG](CHANGELOG.md) for more information what has changed recently.

## Testing

Run `composer install` to install the locked dependencies. On PHP 8.1 through 8.4.0, run `composer update` instead
so Composer can select a compatible version of PHPUnit. Then run the test suite from the project folder.

``` bash
$ composer test
```

Additionally, you may run `docker-compose up` or `make test` in order to execute the tests.

## Contributing

Please see [CONTRIBUTING](CONTRIBUTING.md) for details.

## Support

Please see [SUPPORT](SUPPORT.md) for details.

## Credits

- [Máté Kocsis][link-author]
- [All Contributors][link-contributors]

## License

The MIT License (MIT). Please see the [License File](LICENSE) for more information.

[ico-version]: https://img.shields.io/packagist/v/woohoolabs/zen.svg
[ico-license]: https://img.shields.io/badge/license-MIT-brightgreen.svg
[ico-build]: https://github.com/woohoolabs/zen/actions/workflows/continuous-integration.yml/badge.svg
[ico-coverage]: https://img.shields.io/codecov/c/github/woohoolabs/zen
[ico-downloads]: https://img.shields.io/packagist/dt/woohoolabs/zen.svg
[ico-support]: https://badges.gitter.im/woohoolabs/zen.svg

[link-version]: https://packagist.org/packages/woohoolabs/zen
[link-build]: https://github.com/woohoolabs/zen/actions
[link-coverage]: https://codecov.io/gh/woohoolabs/zen
[link-downloads]: https://packagist.org/packages/woohoolabs/zen
[link-author]: https://github.com/kocsismate
[link-contributors]: https://github.com/woohoolabs/zen/graphs/contributors
[link-support]: https://gitter.im/woohoolabs/zen?utm_source=badge&utm_medium=badge&utm_campaign=pr-badge
