<?php

declare(strict_types=1);

namespace Maduser\Craft\Weave;

use Craft;
use craft\base\Plugin as BasePlugin;
use craft\events\CreateTwigEvent;
use craft\helpers\App;
use craft\web\View;
use Twig\Loader\ChainLoader;
use yii\base\InvalidConfigException;

final class Plugin extends BasePlugin
{
    public string $schemaVersion = '1.0.0';

    private Sources $sources;

    public function getSources(): Sources
    {
        return $this->sources;
    }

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
        $this->sources = new Sources($settings->sources, Craft::getAlias('@root'), $settings->defaultTheme);
        $loader = new SourceLoader($this->sources);
        $view->on(View::EVENT_AFTER_CREATE_TWIG, static function (CreateTwigEvent $event) use ($loader): void {
            if ($event->templateMode === View::TEMPLATE_MODE_SITE) {
                $event->twig->setLoader(new ChainLoader([$loader, $event->twig->getLoader()]));
            }
        });
        $templates = new Templates($view, $loader, $settings->hints && App::devMode());
        $fields = new FieldRenderer($templates, $settings->contentTab, new FieldTypes($settings->fieldTypes));
        $renderer = new Renderer($templates, $fields, $this->sources, $this->sources->defaultTheme);
        $view->registerSiteTwigExtension(new WeaveExtension($renderer));
    }

    protected function createSettingsModel(): Settings
    {
        return new Settings();
    }
}
