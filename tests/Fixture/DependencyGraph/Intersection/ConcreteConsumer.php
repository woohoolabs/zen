<?php

declare(strict_types=1);

namespace WoohooLabs\Zen\Tests\Fixture\DependencyGraph\Intersection;

use ArrayObject;
use Countable;
use WoohooLabs\Zen\Attribute\Inject;

final class ConcreteConsumer
{
    #[Inject]
    public ArrayObject&Countable $property;
}
