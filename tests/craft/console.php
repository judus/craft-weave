<?php

declare(strict_types=1);

use Maduser\Craft\Weave\Tests\Support\Host;

require __DIR__ . '/vendor/autoload.php';
require __DIR__ . '/../Support/Host.php';

$database = $_SERVER['argv'][1];
array_splice($_SERVER['argv'], 1, 1);
$app = Host::boot($database);
if ($database === 'weave' && $_SERVER['argv'][1] === 'install/craft') {
    // This new site has no stored schema. Materialize only its disposable fixture for this host.
    if (!defined('CRAFT_BASE_PATH')) {
        throw new RuntimeException('Missing isolated Craft base path.');
    }
    $path = CRAFT_BASE_PATH . '/config/project/project.yaml';
    $yaml = file_get_contents($path);
    if ($yaml === false || substr_count($yaml, '__CRAFT_SCHEMA__') !== 1) {
        throw new RuntimeException('Expected a fresh Weave project fixture.');
    }
    $yaml = str_replace('__CRAFT_SCHEMA__', $app->schemaVersion, $yaml);
    if (file_put_contents($path, $yaml) !== strlen($yaml)) {
        throw new RuntimeException('Could not write the temporary Craft schema.');
    }
}
exit($app->run());
