<?php

declare(strict_types=1);

namespace WoohooLabs\Zen\Tests\Fixture\DependencyGraph\ContextDependent;

final class ConfigurableService implements InterfaceA
{
    public string $label;

    public function __construct(
        public readonly int $value
    ) {
    }
}
