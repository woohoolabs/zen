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
        static $setters = [];
        $setter = $setters[$scope] ??= Closure::bind(
            static function (object $object, array $properties): void {
                foreach ($properties as $name => $value) {
                    $object->$name = $value;
                }
            },
            null,
            $scope
        );
        $setter($object, $properties);

        return $object;
    }
}
