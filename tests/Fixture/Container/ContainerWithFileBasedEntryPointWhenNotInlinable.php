<?php

declare(strict_types=1);

namespace WoohooLabs\Zen\Tests\Fixture\Container;

use WoohooLabs\Zen\AbstractCompiledContainer;
use WoohooLabs\Zen\Exception\NotFoundException;

class ContainerWithFileBasedEntryPointWhenNotInlinable extends AbstractCompiledContainer
{
    public function has(string $id): bool
    {
        return match ($id) {
            'WoohooLabs\Zen\Tests\Double\StubSingletonDefinition' => true,
            default => false,
        };
    }

    /**
     * @throws NotFoundException
     */
    public function get(string $id): mixed
    {
        return $this->publicSingletonEntries[$id] ?? match ($id) {
            'WoohooLabs\Zen\Tests\Double\StubSingletonDefinition' => $this->singletonEntries['WoohooLabs\Zen\Tests\Double\StubSingletonDefinition'] ?? $this->WoohooLabs__Zen__Tests__Double__StubSingletonDefinition(),
            default => throw new NotFoundException($id),
        };
    }

    public function WoohooLabs__Zen__Tests__Double__StubSingletonDefinition(): mixed
    {
        return require __DIR__ . '/Definitions/WoohooLabs__Zen__Tests__Double__StubSingletonDefinition.php';
    }
}
