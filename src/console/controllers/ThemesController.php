<?php

declare(strict_types=1);

namespace Maduser\Craft\Weave\console\controllers;

use Craft;
use craft\console\Controller;
use Maduser\Craft\Weave\Plugin;
use yii\console\ExitCode;

/** Inspect registered source order and local themes without enabling them. */
final class ThemesController extends Controller
{
    public function actionIndex(): int
    {
        if (!$this->module instanceof Plugin) {
            throw new \LogicException("Expected the Weave module.");
        }
        $sources = $this->module->getSources();
        foreach ($sources->directories as $name => $directory) {
            if ($name === 'weave') {
                continue;
            }
            $label = $name === $sources->defaultTheme ? ' (default)' : '';
            $this->stdout($name . $label . '  ' . implode(' -> ', $sources->order($name)) . "\n");
        }
        $local = Craft::getAlias('@root/themes');
        foreach (glob("$local/*/templates", GLOB_ONLYDIR) ?: [] as $directory) {
            if (!in_array(realpath($directory), $sources->directories, true)) {
                $this->stdout(basename(dirname($directory)) . " (unregistered)\n");
            }
        }
        return ExitCode::OK;
    }
}
