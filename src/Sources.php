<?php

declare(strict_types=1);

namespace Maduser\Craft\Weave;

use InvalidArgumentException;
use yii\BaseYii;
use yii\base\InvalidConfigException;

final class Sources
{
    /** @var array<string, string> */
    public readonly array $directories;
    /** @var array<string, string> */
    private array $urls = [];
    /** @var array<string, list<string>> */
    private array $orders = [];

    /** @param array<array-key, mixed> $definitions */
    public function __construct(array $definitions, string $base, public readonly string $defaultTheme = 'default')
    {
        $directories = ['weave' => dirname(__DIR__) . '/templates'];
        $parents = $libraries = [];
        $implicit = $definitions === [];
        if ($implicit) {
            $definitions = ['default' => []];
        }
        foreach ($definitions as $name => $options) {
            if (!is_string($name) || !preg_match('/^[a-z][a-z0-9]*(?:-[a-z0-9]+)*$/D', $name) || $name === 'weave') {
                throw new InvalidConfigException("Invalid or reserved Weave source: $name.");
            }
            if (!is_array($options) || array_diff(array_keys($options), ['path', 'publicUrl', 'extends', 'uses'])) {
                throw new InvalidConfigException("Invalid options for source $name.");
            }
            foreach (['path', 'publicUrl', 'extends'] as $key) {
                if (array_key_exists($key, $options) && (!is_string($options[$key]) || trim($options[$key]) === '')) {
                    throw new InvalidConfigException("Expected a nonempty $key for $name.");
                }
            }
            $path = BaseYii::getAlias($options['path'] ?? "$base/themes/$name");
            // An unconfigured installation can render built-ins before its first local override.
            $directory = "$path/templates";
            if (!$implicit || file_exists($directory)) {
                $directory = realpath($directory);
                if ($directory === false || !is_dir($directory)) {
                    throw new InvalidConfigException("Missing templates directory for $name: $path/templates.");
                }
            }
            if (in_array($directory, $directories, true)) {
                throw new InvalidConfigException("Duplicate Weave template directory for $name.");
            }
            $directories[$name] = $directory;
            $url = BaseYii::getAlias($options['publicUrl'] ?? "/themes/$name");
            if (!preg_match('~^(?:/(?!/)|https?://[^/?#\s]+(?:/|$))[^?#\s]*$~iD', $url)) {
                throw new InvalidConfigException("Invalid publicUrl for $name.");
            }
            $this->urls[$name] = rtrim($url, '/');
            $parents[$name] = $options['extends'] ?? null;
            $uses = array_key_exists('uses', $options) ? $options['uses'] : [];
            if (!is_array($uses) || !array_is_list($uses)) {
                throw new InvalidConfigException("Expected an ordered uses list for $name.");
            }
            foreach ($uses as $library) {
                if (!is_string($library) || !isset($definitions[$library]) || $library === $name) {
                    throw new InvalidConfigException("Invalid library in uses for $name.");
                }
            }
            $libraries[$name] = $uses;
        }
        $this->directories = $directories;
        $this->buildOrders($parents, $libraries);
        if (!isset($this->orders[$defaultTheme])) {
            throw new InvalidConfigException("Unknown default theme $defaultTheme.");
        }
    }

    /**
     * @param array<string, string|null> $parents
     * @param array<string, list<string>> $libraries
     */
    private function buildOrders(array $parents, array $libraries): void
    {
        foreach (array_keys($parents) as $name) {
            $chain = $used = [];
            for ($current = $name; $current !== null; $current = $parents[$current]) {
                if (!array_key_exists($current, $parents)) {
                    throw new InvalidConfigException("Unknown parent $current in theme $name.");
                }
                if (isset($chain[$current])) {
                    $trace = implode(' -> ', array_keys($chain));
                    throw new InvalidConfigException("Circular Weave inheritance: $trace -> $current.");
                }
                $chain[$current] = true;
                foreach ($libraries[$current] as $library) {
                    $used[$library] = true;
                }
            }
            $this->orders[$name] = [...array_keys($chain + $used), 'weave'];
        }
    }

    /** @return list<string> */
    public function order(string $theme): array
    {
        return $this->orders[$theme] ?? throw new InvalidArgumentException("Unknown Weave theme $theme.");
    }

    public function url(string $name, string $path): string
    {
        $base = $this->urls[$name] ?? throw new InvalidArgumentException("No public URL for source $name.");
        if (!self::validPath($path)) {
            throw new InvalidArgumentException("Invalid relative asset path: $path.");
        }
        return "$base/$path";
    }

    public static function validPath(string $path): bool
    {
        return (bool)preg_match('~^[a-zA-Z0-9_@-][a-zA-Z0-9_@.\-]*(?:/[a-zA-Z0-9_@-][a-zA-Z0-9_@.\-]*)*$~D', $path);
    }
}
