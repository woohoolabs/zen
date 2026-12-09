<?php

declare(strict_types=1);

namespace WoohooLabs\Zen\Config\EntryPoint;

use WoohooLabs\Zen\Utils\NamespaceUtil;

use function trim;

class Psr4NamespaceEntryPoint extends AbstractEntryPoint
{
    private readonly string $namespace;

    public static function create(string $namespace, bool $recursive = true, bool $onlyInstantiable = true): Psr4NamespaceEntryPoint
    {
        return new Psr4NamespaceEntryPoint($namespace, $recursive, $onlyInstantiable);
    }

    public function __construct(
        string $namespace,
        private readonly bool $recursive = true,
        private readonly bool $onlyInstantiable = true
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
