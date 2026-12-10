<?php

declare(strict_types=1);

namespace WoohooLabs\Zen\Tests\Fixture\DependencyGraph\Constructor;

class DefaultConsumer
{
    /** @var string[] */
    public readonly array $tags;

    public function __construct(
        public readonly ConstructorB $service = new ConstructorB(),
        public readonly string $label = "default",
        string ...$tags
    ) {
        $this->tags = $tags;
    }
}
