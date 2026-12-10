<?php

declare(strict_types=1);

namespace WoohooLabs\Zen\Tests\Fixture\DependencyGraph\Exception;

use WoohooLabs\Zen\Attribute\Inject;

class ExceptionF
{
    /** @var ExceptionA */
    #[Inject]
    protected static $a;
}
