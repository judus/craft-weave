<?php

declare(strict_types=1);

namespace Maduser\Craft\Weave;

use craft\helpers\Image;
use craft\models\ImageTransform;
use yii\base\InvalidConfigException;

/**
 * Each transform is independent. Only the ordered output formats belong to the whole preset.
 *
 * @phpstan-type Size array{transform: array<string, mixed>, densities: list<string>}
 */
final readonly class ImagePreset
{
    private const TYPES = [
        'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'gif' => 'image/gif',
        'webp' => 'image/webp', 'avif' => 'image/avif', 'jxl' => 'image/jxl', 'bmp' => 'image/bmp',
    ];

    /** @var array<string, string> Format => MIME in preference order. Empty uses Craft's native format. */
    public array $formats;

    /** @var Size */
    public array $base;

    /** @var array<string, Size> */
    public array $sources;

    /** @param array<array-key, mixed> $config */
    public function __construct(string $path, array $config)
    {
        foreach ($config as $key => $value) {
            if (!in_array($key, ['transform', 'sources', 'formats'], true) || !is_array($value)) {
                throw new InvalidConfigException("Invalid image preset property $path.$key.");
            }
        }
        $formats = [];
        if (isset($config['formats'])) {
            if (!$config['formats'] || !array_is_list($config['formats'])) {
                throw new InvalidConfigException("Expected an ordered nonempty list at $path.formats.");
            }
            foreach ($config['formats'] as $i => $format) {
                if (
                    !is_string($format) || !isset(self::TYPES[$format])
                    || in_array(self::TYPES[$format], $formats, true) || !Image::canManipulateAsImage($format)
                ) {
                    throw new InvalidConfigException("Unsupported or duplicate output format at $path.formats[$i].");
                }
                $formats[$format] = self::TYPES[$format];
            }
        }
        $this->formats = $formats;
        $this->base = self::size("$path.transform", $config['transform'] ?? null);
        $sources = [];
        foreach ($config['sources'] ?? [] as $media => $size) {
            if (!is_string($media) || trim($media) === '') {
                throw new InvalidConfigException("Expected a media query at $path.sources[$media].");
            }
            $sources[$media] = self::size("$path.sources[$media]", $size);
        }
        $this->sources = $sources;
    }

    /** @return Size */
    private static function size(string $path, mixed $options): array
    {
        if (!is_array($options) || (!isset($options['width']) && !isset($options['height']))) {
            throw new InvalidConfigException("Expected a transform with a width or height at $path.");
        }
        $transform = [];
        $densities = [];
        foreach ($options as $key => $value) {
            if ($key === 'densities') {
                if (!is_array($value) || !array_is_list($value) || !$value) {
                    throw new InvalidConfigException("Expected a nonempty list at $path.densities.");
                }
                foreach ($value as $i => $density) {
                    if (
                        (!is_int($density) && !is_float($density)) || $density <= 0 || !is_finite($density)
                        || in_array($density . 'x', $densities, true)
                    ) {
                        throw new InvalidConfigException("Invalid or duplicate density at $path.densities[$i].");
                    }
                    $densities[] = $density . 'x';
                }
                continue;
            }
            $valid = match ($key) {
                'width', 'height' => is_int($value) && $value > 0,
                'quality' => is_int($value) && $value > 0 && $value <= 100,
                'upscale' => is_bool($value),
                'mode', 'position', 'interlace', 'fill' => is_string($value) && trim($value) !== '',
                default => false,
            };
            if (!$valid) {
                throw new InvalidConfigException("Invalid transform property $path.$key.");
            }
            $transform[$key] = $value;
        }

        // Validate native choices with Craft, without the name and handle required by CP transforms.
        $model = new ImageTransform($transform);
        if (!$model->validate(array_keys($transform))) {
            $errors = $model->getFirstErrors();
            $property = array_key_first($errors);
            throw new InvalidConfigException("Invalid $path.$property. " . reset($errors));
        }
        return compact('transform', 'densities');
    }
}
