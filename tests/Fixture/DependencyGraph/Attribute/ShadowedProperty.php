<?php

declare(strict_types=1);

namespace WoohooLabs\Zen\Tests\Fixture\DependencyGraph\Attribute;

use WoohooLabs\Zen\Attribute\Inject;

class ShadowedProperty extends AttributeC
{
    #[Inject]
    private readonly AttributeD $e1;

    public function getChildProperty(): AttributeD
    {
        return $this->e1;
    }
}
