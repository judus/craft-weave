<?php

declare(strict_types=1);

use Maduser\Craft\Weave\Tests\Support\Host;

require __DIR__ . '/vendor/autoload.php';
require __DIR__ . '/../Support/Host.php';

$database = $_SERVER['argv'][1];
array_splice($_SERVER['argv'], 1, 1);
exit(Host::boot($database)->run());
