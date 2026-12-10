<?php

declare(strict_types=1);

namespace WoohooLabs\Zen\Tests\Fixture\DependencyGraph\Constructor;

class VariadicConsumer
{
    /** @var ConstructorB[] */
    public array $services;

    public function __construct(ConstructorB $first, ConstructorB ...$services)
    {
        $this->services = $services;
    }
}
