<?php

declare(strict_types=1);

namespace WoohooLabs\Zen\Container;

use Closure;

/** @internal */
final class PropertyInjector
{
    /**
     * @param class-string $scope
     * @param array<string, mixed> $properties
     */
    public static function inject(string $scope, object $object, array $properties): object
    {
        Closure::bind(
            static function () use ($object, $properties): void {
                foreach ($properties as $name => $value) {
                    $object->$name = $value;
                }
            },
            null,
            $scope
        )->__invoke();

        return $object;
    }
}
