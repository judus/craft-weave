<?php

declare(strict_types=1);

namespace Maduser\Craft\Weave\console\controllers;

use Craft;
use craft\console\Controller;
use Maduser\Craft\Weave\Plugin;
use Maduser\Craft\Weave\Sources;
use yii\console\Exception;
use yii\console\ExitCode;
use yii\helpers\FileHelper;

/**
 * Copy stock theme resources into a local project theme.
 */
final class PublishController extends Controller
{
    /**
     * Copy the stock Twig templates into themes/<theme>/twig.
     */
    public function actionTwig(string $theme): int
    {
        return $this->publish($theme, 'twig');
    }

    /**
     * Copy the stock CSS and Vite setup into themes/<theme>/frontend.
     */
    public function actionFrontend(string $theme): int
    {
        return $this->publish($theme, 'frontend');
    }

    private function publish(string $theme, string $resource): int
    {
        if (!$this->module instanceof Plugin) {
            throw new \LogicException('Expected the Weave module.');
        }
        if (!Sources::validHandle($theme) || $theme === 'weave') {
            throw new Exception("Invalid or reserved theme handle: $theme.");
        }

        $source = $this->module->getSources()->roots['weave'] . "/$resource";
        $files = $resource === 'twig'
            ? FileHelper::findFiles($source, ['only' => ['*.twig']])
            : [
                "$source/package.json",
                "$source/vite.config.js",
                ...FileHelper::findFiles("$source/css", ['only' => ['*.css']]),
            ];
        $resources = ['WEAVE-LICENSE.md' => dirname(__DIR__, 3) . '/LICENSE.md'];
        foreach ($files as $file) {
            $resources[str_replace('\\', '/', substr($file, strlen($source) + 1))] = $file;
        }
        $root = Craft::getAlias('@root');
        $target = "themes/$theme/$resource";
        // Check the entire set first. A conflict must leave even unrelated new paths untouched.
        $copies = [];
        foreach ($resources as $path => $file) {
            if (!is_file($file) || !is_readable($file)) {
                throw new Exception("Missing or unreadable stock file: $file.");
            }
            $relative = "$target/$path";
            $dir = $root;
            foreach (explode('/', dirname($relative)) as $part) {
                $dir .= "/$part";
                if (is_link($dir) || (file_exists($dir) && !is_dir($dir))) {
                    throw new Exception("Expected a local directory at $dir.");
                }
            }
            $destination = "$root/$relative";
            if (file_exists($destination) || is_link($destination)) {
                throw new Exception("Refusing to overwrite $destination.");
            }
            $copies[$destination] = $file;
        }

        foreach ($copies as $destination => $file) {
            FileHelper::createDirectory(dirname($destination));
            $contents = file_get_contents($file);
            if ($contents === false) {
                throw new Exception("Could not read $file.");
            }
            // Exclusive creation also protects files created after the preflight.
            $output = fopen($destination, 'xb');
            if ($output === false) {
                throw new Exception("Could not create $destination.");
            }
            try {
                if (fwrite($output, $contents) !== strlen($contents)) {
                    throw new Exception("Incomplete write to $destination.");
                }
            } finally {
                fclose($output);
            }
        }
        $this->stdout('Published ' . count($copies) . " files to $target.\n");
        return ExitCode::OK;
    }
}
