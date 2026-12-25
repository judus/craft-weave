<?php

declare(strict_types=1);

namespace Maduser\Craft\Weave\Tests\Integration;

use craft\fields\Link;
use Maduser\Craft\Weave\Plugin;
use Maduser\Craft\Weave\Settings;
use Maduser\Craft\Weave\Tests\Support\Host;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use yii\base\InvalidConfigException;

final class SettingsTest extends TestCase
{
    /** @param array<array-key, mixed> $settings */
    private function config(array $settings): string
    {
        return '<?php return ' . var_export($settings, true) . ';';
    }

    #[TestWith(['defualtTheme', 'forest'])]
    #[TestWith(['templateRoots', []])]
    #[TestWith(['hints', 'false'])]
    #[TestWith(['publicHints', 'true'])]
    #[TestWith(['contentTab', '   '])]
    #[TestWith(['defaultTheme', 'missing'])]
    #[TestWith(['sources', 'default'])]
    #[TestWith(['fieldTypes', null])]
    public function testInvalidSettingIsRejectedAtStartup(string $key, mixed $value): void
    {
        $settings = require __DIR__ . '/../craft/config/weave.php';
        $settings[$key] = $value;
        $this->assertInvalidConfig($settings, $key);
    }

    public function testEnvironmentOverridesAreAppliedBeforeValidation(): void
    {
        $settings = require __DIR__ . '/../craft/config/weave.php';
        $app = Host::boot(config: $this->config([
            '*' => $settings + ['contentTab' => 'Public', 'hints' => false, 'fieldTypes' => [Link::class => 'action']],
            'test' => ['defaultTheme' => 'forest', 'hints' => true],
            'production' => ['inactiveKey' => true],
        ]));
        $plugin = $app->getPlugins()->getPlugin('weave');
        self::assertInstanceOf(Plugin::class, $plugin);
        $model = $plugin->getSettings();
        self::assertInstanceOf(Settings::class, $model);
        self::assertTrue($model->hints);
        self::assertSame('Public', $model->contentTab);
        self::assertSame([Link::class => 'action'], $model->fieldTypes);
        $name = $app->getView()->renderString('{{ weave.template("layout/styles") }}');
        self::assertSame('@weave/forest/layout/styles.twig', $name);
    }

    public function testCraftRejectsInvalidNestedSettingsBeforeSavingProjectConfig(): void
    {
        $app = Host::boot();
        $plugins = $app->getPlugins();
        $plugin = $plugins->getPlugin('weave');
        self::assertInstanceOf(Plugin::class, $plugin);
        $settings = $plugin->getSettings();
        self::assertInstanceOf(Settings::class, $settings);
        $stored = $app->getProjectConfig()->get('plugins.weave');
        $invalid = [
            'sources' => ['default' => ['extends' => 'missing']],
            'fieldTypes' => [Link::class => 'WrongName'],
        ];
        self::assertFalse($plugins->savePluginSettings($plugin, $invalid));
        self::assertTrue($settings->hasErrors('sources'));
        self::assertTrue($settings->hasErrors('fieldTypes'));
        self::assertSame($stored, $app->getProjectConfig()->get('plugins.weave'));
        self::assertSame(['default', 'weave'], $plugin->getSources()->order('default'));
    }

    public function testUnknownKeyInActiveEnvironmentIsRejected(): void
    {
        $this->assertInvalidConfig(['*' => [], 'test' => ['HintS' => true]], 'HintS');
    }

    #[TestWith(['sources', ['default' => ['extends' => null]], 'sources.default.extends'])]
    #[TestWith(['sources', ['default' => ['uses' => null]], 'sources.default.uses'])]
    #[TestWith(['sources', ['default' => ['publicUrl' => null]], 'sources.default.publicUrl'])]
    #[TestWith(['sources', ['default' => ['path' => null]], 'sources.default.path'])]
    #[TestWith(['sources', ['forest' => ['extends' => 'missing']], 'sources.forest.extends'])]
    #[TestWith(['sources', ['default' => ['path' => "bad\0path"]], 'sources.default.path'])]
    #[TestWith(['sources', ['forest' => ['extend' => 'default']], 'sources.forest.extend'])]
    #[TestWith(['sources', ['default' => ['path' => '@undefinedWeavePath']], 'sources.default.path'])]
    #[TestWith(['sources', ['default' => ['publicUrl' => '@undefinedWeaveUrl']], 'sources.default.publicUrl'])]
    #[TestWith(['sources', ['default' => ['uses' => ['missing']]], 'sources.default.uses[0]'])]
    #[TestWith(['fieldTypes', ['example\Field' => 'BadName'], 'fieldTypes'])]
    public function testNestedErrorIdentifiesTheOption(string $key, mixed $value, string $option): void
    {
        $this->assertInvalidConfig([$key => $value], $option);
    }

    /** @param array<array-key, mixed> $settings */
    private function assertInvalidConfig(array $settings, string $option): void
    {
        try {
            Host::boot(config: $this->config($settings));
        } catch (InvalidConfigException $error) {
            self::assertStringContainsString('config/weave.php', $error->getMessage());
            self::assertStringContainsString($option, $error->getMessage());
            return;
        }
        self::fail("Craft booted with invalid option $option in config/weave.php.");
    }
}
