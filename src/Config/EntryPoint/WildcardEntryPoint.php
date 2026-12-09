<?php

declare(strict_types=1);

namespace WoohooLabs\Zen\Config\EntryPoint;

use WoohooLabs\Zen\Utils\FileSystemUtil;

use function rtrim;

class WildcardEntryPoint extends AbstractEntryPoint
{
    private readonly string $directoryName;

    public static function create(string $directoryName, bool $onlyConcreteClasses = true): WildcardEntryPoint
    {
        return new WildcardEntryPoint($directoryName, $onlyConcreteClasses);
    }

    public function __construct(
        string $directoryName,
        private readonly bool $onlyConcreteClasses = true
    ) {
        $this->directoryName = rtrim($directoryName, "\\/");
    }

    /**
     * @internal
     *
     * @return string[]
     */
    public function getClassNames(): array
    {
        return FileSystemUtil::getClassesInPath($this->directoryName, $this->onlyConcreteClasses);
    }
}
