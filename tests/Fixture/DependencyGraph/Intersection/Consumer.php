<?php

declare(strict_types=1);

namespace WoohooLabs\Zen\Tests\Fixture\DependencyGraph\Intersection;

use ArrayAccess;
use Countable;
use WoohooLabs\Zen\Attribute\Inject;

final class Consumer
{
    #[Inject]
    private Countable&ArrayAccess $property;

    public function __construct(
        public readonly ArrayAccess&Countable $argument
    ) {
    }

    public function getProperty(): Countable&ArrayAccess
    {
        return $this->property;
    }
}
