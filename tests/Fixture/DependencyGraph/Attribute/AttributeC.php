<?php
declare(strict_types=1);

namespace WoohooLabs\Zen\Tests\Fixture\DependencyGraph\Attribute;

use WoohooLabs\Zen\Attribute\Inject;

class AttributeC
{
    /** @var AttributeE */
    #[Inject]
    private $e1;

    /** @var AttributeE */
    #[Inject]
    protected $e2;

    public function getE1(): AttributeE
    {
        return $this->e1;
    }

    public function getE2(): AttributeE
    {
        return $this->e2;
    }
}
