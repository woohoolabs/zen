<?php

declare(strict_types=1);

namespace WoohooLabs\Zen\Container;

use WoohooLabs\Zen\Config\FileBasedDefinition\FileBasedDefinitionConfigInterface;
use WoohooLabs\Zen\Container\Definition\DefinitionInterface;

final class DefinitionCompilation
{
    /**
     * @param DefinitionInterface[] $definitions
     * @param array<true> $publicSingletons
     */
    public function __construct(
        private readonly FileBasedDefinitionConfigInterface $fileBasedDefinitionConfig,
        private readonly array $definitions,
        private readonly array $publicSingletons = []
    ) {
    }

    public function getFileBasedDefinitionConfig(): FileBasedDefinitionConfigInterface
    {
        return $this->fileBasedDefinitionConfig;
    }

    /**
     * @return DefinitionInterface[]
     */
    public function getDefinitions(): array
    {
        return $this->definitions;
    }

    public function singletonSlot(string $id): string
    {
        $cache = isset($this->publicSingletons[$id]) ? "publicSingletonEntries" : "singletonEntries";

        return "\$this->" . $cache . "['" . $id . "']";
    }

    public function getDefinition(string $id): DefinitionInterface
    {
        return $this->definitions[$id];
    }
}
