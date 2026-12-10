<?php

declare(strict_types=1);

namespace WoohooLabs\Zen\Tests\Fixture\DependencyGraph\Intersection;

use ArrayObject;

final class FactoryCollection extends ArrayObject
{
    private function __construct()
    {
        parent::__construct(["created"]);
    }

    public static function create(): self
    {
        return new self();
    }
}
