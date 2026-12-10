<?php

declare(strict_types=1);

namespace WoohooLabs\Zen\Tests\Double;

use WoohooLabs\Zen\AbstractCompiledContainer;
use WoohooLabs\Zen\Exception\NotFoundException;

class StubSingletonContainer extends AbstractCompiledContainer
{
    public function has(string $id): bool
    {
        return match ($id) {
            'WoohooLabs\Zen\Tests\Double\StubContainerEntry' => true,
            default => false,
        };
    }

    /**
     * @throws NotFoundException
     */
    public function get(string $id): mixed
    {
        return $this->singletonEntries[$id] ?? match ($id) {
            'WoohooLabs\Zen\Tests\Double\StubContainerEntry' => $this->singletonEntries['WoohooLabs\Zen\Tests\Double\StubContainerEntry'] = new \WoohooLabs\Zen\Tests\Double\StubContainerEntry(),
            default => throw new NotFoundException($id),
        };
    }
}
