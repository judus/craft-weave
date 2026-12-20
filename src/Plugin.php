<?php

declare(strict_types=1);

namespace Maduser\Craft\Weave;

use Craft;
use craft\base\Plugin as BasePlugin;
use craft\helpers\App;
use craft\services\Elements;
use craft\web\View;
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
        if (!$settings instanceof Settings) {
            throw new InvalidConfigException('Weave requires its settings model.');
        }

        [$this->sources, $fieldTypes] = $settings->resolve();
        $view = Craft::$app?->getView();
        $elements = Craft::$app?->get('elements');
        if (!$view instanceof View || !$elements instanceof Elements) {
            throw new InvalidConfigException('Weave requires Craft’s Twig view and elements service.');
        }
        $loader = new SourceLoader($this->sources);
        $templates = new Templates($view, $loader, $settings->hints && App::devMode());
        $fields = new FieldRenderer($templates, $settings->contentTab, $fieldTypes);
        $renderer = new Renderer(
            $templates,
            $fields,
            $this->sources,
            $elements,
            $this->sources->defaultTheme
        );
        (new SiteTwig($loader))->register($view, $renderer);
    }

    protected function createSettingsModel(): Settings
    {
        return new Settings();
    }
}
