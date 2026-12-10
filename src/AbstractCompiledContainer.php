<?php

declare(strict_types=1);

namespace WoohooLabs\Zen;

use Psr\Container\ContainerInterface;
use WoohooLabs\Zen\Container\PropertyInjector;

abstract class AbstractCompiledContainer implements ContainerInterface
{
    /** @var array<string, object> */
    protected array $singletonEntries = [];
    /** @var array<string, object> */
    protected array $publicSingletonEntries = [];

    /** @param array<string, mixed> $properties */
    protected function setClassProperties(object $object, array $properties): object
    {
        return PropertyInjector::inject($object::class, $object, $properties);
    }
}
