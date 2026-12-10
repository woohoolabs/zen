<?php

declare(strict_types=1);

namespace WoohooLabs\Zen\Tests\Fixture\DependencyGraph\Preload;

/** @template T */
class GenericPreload
{
    /** @var T */
    private $value;

    /** @var PreloadH */
    private $dependency;

    /** @param T $value */
    public function __construct($value)
    {
        $this->value = $value;
    }
}
