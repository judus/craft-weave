<?php

declare(strict_types=1);

namespace Maduser\Craft\Weave\Tests\Support;

use craft\console\Application;
use RuntimeException;

final class Host
{
    public static function boot(string $database = 'weave', ?string $config = null): Application
    {
        $root = getenv('WEAVE_TEST_RUN');
        if (
            !$root || !preg_match('~^/(?:tmp|dev/shm)/weave-[a-zA-Z0-9]{8}$~D', $root)
            || !in_array($database, ['weave', 'blank'], true) || !is_dir("$root/$database")
        ) {
            throw new RuntimeException('Launch the isolated host with composer test:craft.');
        }

        // Process-isolated PHPUnit workers run from stdin, without a Yii entry script.
        $_SERVER['SCRIPT_FILENAME'] = dirname(__DIR__) . '/craft/console.php';
        $storage = "$root/$database/storage/" . bin2hex(random_bytes(8));
        mkdir("$storage/web/media", 0700, true);
        define('CRAFT_STORAGE_PATH', $storage);
        if ($config !== null) {
            $directory = "$storage/config";
            mkdir($directory);
            copy("$root/$database/config/general.php", "$directory/general.php");
            symlink("$root/$database/config/project", "$directory/project");
            file_put_contents("$directory/weave.php", $config);
            define('CRAFT_CONFIG_PATH', $directory);
        }
        define('YII_ENABLE_ERROR_HANDLER', false);
        define('CRAFT_BASE_PATH', "$root/$database");
        define('CRAFT_VENDOR_PATH', dirname(__DIR__) . '/craft/vendor');
        putenv("CRAFT_DB_DSN=mysql:unix_socket=$root/mysql.sock;dbname=$database");

        return require CRAFT_VENDOR_PATH . '/craftcms/cms/bootstrap/console.php';
    }
}
