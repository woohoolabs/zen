<?php

declare(strict_types=1);

namespace WoohooLabs\Zen\Tests\Fixture\DependencyGraph\Attribute;

use WoohooLabs\Zen\Attribute\Inject;

class AttributeB extends AttributeC
{
    /** @var AttributeD */
    #[Inject]
    public $d;

    /** @var string */
    #[Inject]
    protected $value;

    public function getD(): AttributeD
    {
        return $this->d;
    }

    public function getValue(): string
    {
        return $this->value;
    }
}
