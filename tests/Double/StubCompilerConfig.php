<?php

declare(strict_types=1);

namespace WoohooLabs\Zen\Tests\Double;

use WoohooLabs\Zen\Config\AbstractCompilerConfig;
use WoohooLabs\Zen\Config\AbstractContainerConfig;
use WoohooLabs\Zen\Config\FileBasedDefinition\FileBasedDefinitionConfig;
use WoohooLabs\Zen\Config\FileBasedDefinition\FileBasedDefinitionConfigInterface;
use WoohooLabs\Zen\Config\Preload\PreloadConfig;
use WoohooLabs\Zen\Config\Preload\PreloadConfigInterface;

class StubCompilerConfig extends AbstractCompilerConfig
{
    private PreloadConfigInterface $preloadConfig;

    /**
     * @param AbstractContainerConfig[] $containerConfigs
     */
    public function __construct(
        array $containerConfigs = [],
        private string $namespace = "",
        private string $className = "",
        private bool $useConstructorInjection = true,
        private bool $usePropertyInjection = true,
        private bool $useFileBasedDefinition = false,
        ?PreloadConfigInterface $preloadConfig = null
    ) {
        $this->containerConfigs = $containerConfigs;
        $this->preloadConfig = $preloadConfig ?? new PreloadConfig();
        parent::__construct();
    }

    public function getContainerNamespace(): string
    {
        return $this->namespace;
    }

    public function getContainerClassName(): string
    {
        return $this->className;
    }

    public function useConstructorInjection(): bool
    {
        return $this->useConstructorInjection;
    }

    public function usePropertyInjection(): bool
    {
        return $this->usePropertyInjection;
    }

    public function getPreloadConfig(): PreloadConfigInterface
    {
        return $this->preloadConfig;
    }

    public function getFileBasedDefinitionConfig(): FileBasedDefinitionConfigInterface
    {
        return FileBasedDefinitionConfig::create($this->useFileBasedDefinition, "Definitions/");
    }

    /**
     * @return AbstractContainerConfig[]
     */
    public function getContainerConfigs(): array
    {
        return $this->containerConfigs;
    }
}
