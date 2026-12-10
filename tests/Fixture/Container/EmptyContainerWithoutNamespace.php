<?php

declare(strict_types=1);

use WoohooLabs\Zen\AbstractCompiledContainer;
use WoohooLabs\Zen\Exception\NotFoundException;

class EmptyContainerWithoutNamespace extends AbstractCompiledContainer
{
    public function has(string $id): bool
    {
        return match ($id) {
            default => false,
        };
    }

    /**
     * @throws NotFoundException
     */
    public function get(string $id): mixed
    {
        return $this->publicSingletonEntries[$id] ?? match ($id) {
            default => throw new NotFoundException($id),
        };
    }
}
