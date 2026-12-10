<?php

declare(strict_types=1);

namespace WoohooLabs\Zen;

use Closure;
use Psr\Container\ContainerInterface;
use WoohooLabs\Zen\Container\PropertyInjector;

abstract class AbstractCompiledContainer implements ContainerInterface
{
    /** @var array<string, object> */
    protected array $singletonEntries = [];
    /** @var array<string, object> */
    protected array $publicSingletonEntries = [];

    /** @var array<string, Closure> */
    // @phpstan-ignore missingType.callable (The compiler generates calls with the matching signature for each entry.)
    protected array $factoryClosures = [];

    /** @param array<string, mixed> $properties */
    protected function setClassProperties(object $object, array $properties): object
    {
        return PropertyInjector::inject($object::class, $object, $properties);
    }
}
