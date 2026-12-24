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
    /** @var array<string, string> Registered roots, independent of symlinks inside templates/. */
    public readonly array $roots;
    /** @var array<string, string> */
    private array $urls = [];
    /** @var array<string, non-empty-list<string>> */
    private array $orders = [];

    /** @param array<array-key, mixed> $definitions */
    public function __construct(array $definitions, string $base, public readonly string $defaultTheme = 'default')
    {
        $roots = ['weave' => dirname(__DIR__) . '/themes/weave'];
        $directories = ['weave' => $roots['weave'] . '/templates'];
        $parents = $libraries = [];
        $implicit = $definitions === [];
        if ($implicit) {
            $definitions = ['default' => []];
        }
        foreach ($definitions as $name => $options) {
            if (!is_string($name) || !self::validHandle($name) || $name === 'weave') {
                throw new InvalidConfigException("Invalid or reserved Weave source: $name.");
            }
            if (!is_array($options)) {
                throw new InvalidConfigException("Expected an options array at sources.$name.");
            }
            $unknown = array_diff(array_keys($options), ['path', 'publicUrl', 'extends', 'uses']);
            if ($unknown !== []) {
                $key = reset($unknown);
                throw new InvalidConfigException("Invalid options for $name. Unknown key sources.$name.$key.");
            }
            // Array union preserves explicit invalid values, including null.
            $options += ['path' => "$base/themes/$name", 'publicUrl' => "/themes/$name", 'uses' => []];
            $path = self::expand($options['path'], "sources.$name.path");
            // An unconfigured installation can render built-ins before its first local override.
            $directory = "$path/templates";
            if (!$implicit || file_exists($directory)) {
                $directory = realpath($directory);
                if ($directory === false || !is_dir($directory)) {
                    throw new InvalidConfigException("Missing templates directory at sources.$name.path ($path).");
                }
            }
            if (in_array($directory, $directories, true)) {
                throw new InvalidConfigException("Duplicate Weave template directory at sources.$name.path.");
            }
            $roots[$name] = $path;
            $directories[$name] = $directory;
            $url = self::expand($options['publicUrl'], "sources.$name.publicUrl");
            if (!preg_match('~^(?:/(?!/)|https?://[^/?#\s]+(?:/|$))[^?#\s]*$~iD', $url)) {
                throw new InvalidConfigException("Invalid publicUrl at sources.$name.publicUrl.");
            }
            $this->urls[$name] = rtrim($url, '/');
            $parent = null;
            if (array_key_exists('extends', $options)) {
                $parent = $options['extends'];
                if (!is_string($parent) || trim($parent) === '') {
                    throw new InvalidConfigException("Expected a source handle at sources.$name.extends.");
                }
                if (!array_key_exists($parent, $definitions)) {
                    throw new InvalidConfigException("Unknown parent $parent at sources.$name.extends.");
                }
            }
            $parents[$name] = $parent;
            $uses = $options['uses'];
            if (!is_array($uses) || !array_is_list($uses)) {
                throw new InvalidConfigException("Expected an ordered list at sources.$name.uses.");
            }
            foreach ($uses as $index => $library) {
                if (!is_string($library) || !isset($definitions[$library]) || $library === $name) {
                    throw new InvalidConfigException("Invalid library at sources.$name.uses[$index].");
                }
            }
            $libraries[$name] = $uses;
        }
        $this->roots = $roots;
        $this->directories = $directories;
        $this->buildOrders($parents, $libraries);
        if (!isset($this->orders[$defaultTheme])) {
            throw new InvalidConfigException("Unknown default theme '$defaultTheme'. Check defaultTheme.");
        }
    }

    private static function expand(mixed $value, string $option): string
    {
        if (!is_string($value) || trim($value) === '') {
            throw new InvalidConfigException("Expected a nonempty string at $option.");
        }
        $expanded = BaseYii::getAlias($value, false);
        if ($expanded === false) {
            throw new InvalidConfigException("Unknown alias $value at $option.");
        }
        if (str_contains($expanded, "\0")) {
            throw new InvalidConfigException("Unexpected null byte at $option.");
        }
        return $expanded;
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

    /** @return non-empty-list<string> */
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

    public static function validHandle(string $name): bool
    {
        return (bool)preg_match('/^[a-z][a-z0-9]*(?:-[a-z0-9]+)*$/D', $name);
    }

    public static function validPath(string $path): bool
    {
        return (bool)preg_match('~^[a-zA-Z0-9_@-][a-zA-Z0-9_@.\-]*(?:/[a-zA-Z0-9_@-][a-zA-Z0-9_@.\-]*)*$~D', $path);
    }
}
