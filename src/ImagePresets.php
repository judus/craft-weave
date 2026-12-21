<?php

declare(strict_types=1);

namespace Maduser\Craft\Weave;

use InvalidArgumentException;
use yii\base\InvalidConfigException;

/** One optional, trusted PHP file per source. Every definition is a complete replacement. */
final class ImagePresets
{
    /** @var array<string, array<string, ImagePreset>> */
    private array $loaded = [];

    public function __construct(private readonly Sources $sources)
    {
    }

    /** @param non-empty-list<string> $order */
    public function resolve(array $order, string $key): ImagePreset
    {
        if (!Sources::validHandle($key)) {
            throw new InvalidArgumentException("Expected a kebab-case Weave image preset, got '$key'.");
        }
        $available = [];
        foreach ($order as $source) {
            $presets = $this->loaded[$source] ??= $this->load($source);
            if (isset($presets[$key])) {
                return $presets[$key];
            }
            $available += $presets;
        }
        throw new InvalidArgumentException(
            "Unknown Weave image preset '$key' in theme '$order[0]'. Searched " . implode(' -> ', $order)
            . '. Available presets: ' . ($available ? implode(', ', array_keys($available)) : '(none)') . '.'
        );
    }

    /** @return array<string, ImagePreset> */
    private function load(string $source): array
    {
        $path = $this->sources->roots[$source] . '/images.php';
        if (!file_exists($path)) {
            return [];
        }
        if (!is_file($path) || !is_readable($path)) {
            throw new InvalidConfigException("Cannot read $source/images.php.");
        }
        $definitions = (static fn(string $file): mixed => require $file)($path);
        if (!is_array($definitions)) {
            throw new InvalidConfigException("Expected an array of presets in $source/images.php.");
        }
        $presets = [];
        foreach ($definitions as $name => $options) {
            if (!is_string($name) || !Sources::validHandle($name) || !is_array($options)) {
                throw new InvalidConfigException("Invalid image preset '$name' in $source/images.php.");
            }
            $presets[$name] = new ImagePreset("$source/images.php.$name", $options);
        }
        return $presets;
    }
}
