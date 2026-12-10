<?php
declare(strict_types=1);

namespace WoohooLabs\Zen\Examples\Service;

use WoohooLabs\Zen\Examples\Utils\PlantUtil;

class PlantService implements PlantServiceInterface
{
    public function __construct(
        private PlantUtil $util,
        private string $plantType
    ) {
    }
}
