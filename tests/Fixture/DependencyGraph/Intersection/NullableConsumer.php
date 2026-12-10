<?php

declare(strict_types=1);

namespace WoohooLabs\Zen\Tests\Fixture\DependencyGraph\Intersection;

use ArrayAccess;
use Countable;

final class NullableConsumer
{
    public function __construct(
        public readonly (ArrayAccess&Countable)|null $required,
        public readonly (Countable&ArrayAccess)|null $optional = null
    ) {
    }
}
