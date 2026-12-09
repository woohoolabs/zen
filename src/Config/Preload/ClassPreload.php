<?php

declare(strict_types=1);

namespace WoohooLabs\Zen\Config\Preload;

class ClassPreload extends AbstractPreload
{
    public static function create(string $className): ClassPreload
    {
        return new ClassPreload($className);
    }

    public function __construct(
        private readonly string $className
    ) {
    }

    /**
     * @internal
     *
     * @return string[]
     */
    public function getClassNames(): array
    {
        return [
            $this->className,
        ];
    }
}
