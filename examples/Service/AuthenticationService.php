<?php
declare(strict_types=1);

namespace WoohooLabs\Zen\Examples\Service;

use WoohooLabs\Zen\Examples\Utils\UserUtil;

class AuthenticationService
{
    public function __construct(
        private UserUtil $util
    ) {
    }
}
