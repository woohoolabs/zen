<?php

declare(strict_types=1);

namespace WoohooLabs\Zen\Tests\Fixture\DependencyGraph\Mixed;

use WoohooLabs\Zen\Attribute\Inject;

class MixedA
{
    /** @var MixedD */
    #[Inject]
    private $d;

    /**
     * @param MixedC $c
     */
    public function __construct(MixedB $b, $c)
    {
    }
}
