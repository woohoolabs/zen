<?php

declare(strict_types=1);

namespace WoohooLabs\Zen\Config\Preload;

use WoohooLabs\Zen\Utils\NamespaceUtil;

use function trim;

class Psr4NamespacePreload extends AbstractPreload
{
    private readonly string $namespace;

    public static function create(string $namespace, bool $recursive = true, bool $onlyInstantiable = false): Psr4NamespacePreload
    {
        return new Psr4NamespacePreload($namespace, $recursive, $onlyInstantiable);
    }

    public function __construct(
        string $namespace,
        private readonly bool $recursive = true,
        private readonly bool $onlyInstantiable = false
    ) {
        $this->namespace = trim($namespace, "\\");
    }

    /**
     * @internal
     *
     * @return string[]
     */
    public function getClassNames(): array
    {
        return NamespaceUtil::getClassesInPsr4Namespace($this->namespace, $this->recursive, $this->onlyInstantiable);
    }
}
