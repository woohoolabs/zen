<?php
declare(strict_types=1);

namespace WoohooLabs\Zen\Examples\Service;

use WoohooLabs\Zen\Examples\Utils\AnimalUtil;

class AnimalService implements AnimalServiceInterface
{
    public function __construct(
        private AnimalUtil $util
    ) {
    }
}
