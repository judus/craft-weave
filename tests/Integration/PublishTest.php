<?php

declare(strict_types=1);

namespace Maduser\Craft\Weave\Tests\Integration;

use Craft;
use craft\console\Application;
use Maduser\Craft\Weave\Plugin;
use Maduser\Craft\Weave\Tests\Support\Host;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use yii\console\Exception;
use yii\helpers\FileHelper;

final class PublishTest extends TestCase
{
    private function publish(Application $app, string $resource, string $theme): int
    {
        $route = $app->createController("weave/publish/$resource");
        self::assertIsArray($route);
        [$controller, $id] = $route;
        $action = $controller->createAction($id);
        self::assertNotNull($action);
        return $action->runWithParams([$theme]);
    }

    public function testPublishesIndependentResourcesToAnUnregisteredTheme(): void
    {
        $app = Host::boot();
        $plugin = $app->getPlugins()->getPlugin('weave');
        self::assertInstanceOf(Plugin::class, $plugin);
        $stock = $plugin->getSources()->roots['weave'];
        $theme = Craft::getAlias('@root/themes/new-site');
        $config = Craft::getAlias('@root/config/weave.php');
        $before = file_get_contents($config);

        self::assertSame(0, $this->publish($app, 'twig', 'new-site'));
        self::assertDirectoryDoesNotExist("$theme/templates");
        self::assertDirectoryDoesNotExist("$theme/frontend");
        self::assertSame(0, $this->publish($app, 'frontend', 'new-site'));
        foreach (['twig', 'frontend'] as $resource) {
            self::assertFileEquals(dirname($stock, 2) . '/LICENSE.md', "$theme/$resource/WEAVE-LICENSE.md");
        }
        $files = [
            'twig/blocks/block.twig',
            'frontend/package.json',
            'frontend/vite.config.js',
            'frontend/css/main.css',
            'frontend/css/critical.css',
            'frontend/css/base/fonts.css',
        ];
        foreach ($files as $path) {
            self::assertFileEquals("$stock/$path", "$theme/$path");
            self::assertFalse(is_link("$theme/$path"));
        }
        self::assertDirectoryDoesNotExist("$theme/frontend/node_modules");
        self::assertDirectoryDoesNotExist("$theme/dist");
        self::assertSame($before, file_get_contents($config));
        self::assertArrayNotHasKey('new-site', $plugin->getSources()->roots);
    }

    #[TestWith(['weave'])]
    #[TestWith(['../outside'])]
    #[TestWith(['badName'])]
    public function testRejectsInvalidOrReservedHandles(string $handle): void
    {
        $app = Host::boot();
        $this->expectException(Exception::class);
        $this->expectExceptionMessage('Invalid or reserved theme handle');
        $this->publish($app, 'frontend', $handle);
    }

    public function testCollisionAbortsBeforeWritingAnything(): void
    {
        $app = Host::boot();
        $target = Craft::getAlias('@root/themes/existing/frontend');
        FileHelper::createDirectory("$target/css");
        file_put_contents("$target/css/main.css", 'custom');
        try {
            $this->publish($app, 'frontend', 'existing');
            self::fail('Overwrote project file.');
        } catch (Exception $error) {
            self::assertStringContainsString('Refusing to overwrite', $error->getMessage());
        }
        self::assertSame('custom', file_get_contents("$target/css/main.css"));
        self::assertSame(["$target/css/main.css"], FileHelper::findFiles($target));
    }

    public function testRefusesNestedSymlinks(): void
    {
        $app = Host::boot();
        $target = Craft::getAlias('@root/themes/linked/twig');
        $outside = Craft::getAlias('@root/storage/elsewhere');
        FileHelper::createDirectory($target);
        FileHelper::createDirectory($outside);
        symlink($outside, "$target/blocks");
        try {
            $this->publish($app, 'twig', 'linked');
            self::fail('Followed a symlink.');
        } catch (Exception $error) {
            self::assertStringContainsString('local directory', $error->getMessage());
        }
        self::assertSame([], FileHelper::findFiles($outside));
        self::assertDirectoryDoesNotExist("$target/fields");
    }
}
