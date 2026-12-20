<?php

declare(strict_types=1);

namespace Maduser\Craft\Weave;

use Craft;
use craft\base\Plugin as BasePlugin;
use craft\events\RegisterTemplateRootsEvent;
use craft\helpers\App;
use craft\web\View;
use yii\base\InvalidConfigException;

final class Plugin extends BasePlugin
{
    public string $schemaVersion = '1.0.0';

    public function init(): void
    {
        parent::init();
        $settings = $this->getSettings();
        if (!$settings instanceof Settings || !$settings->validate()) {
            throw new InvalidConfigException('Invalid Weave settings. Check config/weave.php.');
        }

        $view = Craft::$app?->getView();
        if (!$view instanceof View) {
            throw new InvalidConfigException('Weave requires Craft’s Twig view.');
        }
        $roots = [];
        foreach ($settings->templateRoots as $name => $path) {
            if (!preg_match('/^[a-z][a-z0-9-]*$/D', $name) || $name === 'weave') {
                throw new InvalidConfigException("Invalid or reserved Weave template namespace: $name.");
            }
            $directory = Craft::getAlias($path);
            if (!is_dir($directory)) {
                throw new InvalidConfigException("Missing template directory: $directory.");
            }
            $roots['_' . $name] = $directory;
        }

        $roots['_weave'] = dirname(__DIR__) . '/templates';
        $register = static function (RegisterTemplateRootsEvent $event) use ($roots): void {
            foreach ($roots as $namespace => $directory) {
                if (isset($event->roots[$namespace])) {
                    throw new InvalidConfigException("Template namespace already in use: $namespace.");
                }
                $event->roots[$namespace] = $directory;
            }
        };
        $view->on(View::EVENT_REGISTER_SITE_TEMPLATE_ROOTS, $register);
        $templates = new Templates(
            $view,
            array_keys($roots),
            $settings->hints && App::devMode()
        );
        $fields = new FieldRenderer($templates, $settings->contentTab, new FieldTypes($settings->fieldTypes));
        $renderer = new Renderer($templates, $fields);
        $view->registerTwigExtension(new WeaveExtension($renderer));
    }

    protected function createSettingsModel(): Settings
    {
        return new Settings();
    }
}
