<?php

declare(strict_types=1);

use craft\config\GeneralConfig;

return GeneralConfig::create()->aliases(['@webroot' => '@storage/web']);
