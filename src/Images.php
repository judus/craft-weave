<?php

declare(strict_types=1);

namespace Maduser\Craft\Weave;

use craft\elements\Asset;
use craft\helpers\Image;
use craft\services\Elements;
use InvalidArgumentException;
use RuntimeException;

/**
 * @phpstan-import-type Size from ImagePreset
 * @phpstan-type Data array{sources: list<array<string, mixed>>, attributes: array<string, mixed>}
 */
final readonly class Images
{
    public function __construct(private ImagePresets $presets, private Elements $elements)
    {
    }

    /**
     * @param non-empty-list<string> $order
     * @return Data
     */
    public function prepare(Asset $asset, ?string $key, array $order): array
    {
        if ($asset->kind !== Asset::KIND_IMAGE) {
            throw new InvalidArgumentException('weave.image() requires an image asset.');
        }
        $preset = $key === null ? null : $this->presets->resolve($order, $key);
        $extension = strtolower($asset->getExtension());
        if ($preset && ($extension === 'svg' || !Image::canManipulateAsImage($extension))) {
            throw new InvalidArgumentException("Cannot apply image preset '$key' to " . $asset->getFilename() . '.');
        }

        $this->elements->collectCacheInfoForElement($asset);
        // Craft otherwise reuses a transform set on the caller's asset when passed null.
        if ($preset === null) {
            $asset = $asset->copyWithTransform(null);
        }

        $sources = [];
        $transform = null;
        $densities = [];
        if ($preset !== null) {
            $formats = $preset->formats;
            $fallback = array_key_last($formats);
            foreach ($preset->sources as $media => $size) {
                if (!$formats) {
                    $sources[] = self::source($asset, $size, null) + ['media' => $media];
                }
                foreach ($formats as $format => $mime) {
                    $sources[] = self::source($asset, $size, $format) + ['media' => $media, 'type' => $mime];
                }
            }
            // For the default size, the last format lives on img, never in a redundant source.
            foreach ($formats as $format => $mime) {
                if ($format !== $fallback) {
                    $sources[] = self::source($asset, $preset->base, $format) + ['type' => $mime];
                }
            }
            $transform = $preset->base['transform'];
            if ($fallback !== null) {
                $transform['format'] = $fallback;
            }
            $densities = $preset->base['densities'];
        }

        $attributes = ['src' => self::url($asset, $transform)];
        $width = $asset->getWidth($transform);
        $height = $asset->getHeight($transform);
        if ($width && $height) {
            $attributes += compact('width', 'height');
        }
        if ($densities) {
            $attributes['srcset'] = self::srcset($asset, $transform, $densities);
        }
        return compact('sources', 'attributes');
    }

    /**
     * @param Size $size
     * @return array<string, mixed>
     */
    private static function source(Asset $asset, array $size, ?string $format): array
    {
        $transform = $size['transform'];
        if ($format !== null) {
            $transform['format'] = $format;
        }
        return [
            'srcset' => self::srcset($asset, $transform, $size['densities']),
            'width' => $asset->getWidth($transform),
            'height' => $asset->getHeight($transform),
        ];
    }

    /**
     * @param array<string, mixed>|null $transform
     * @param list<string> $densities
     */
    private static function srcset(Asset $asset, ?array $transform, array $densities): string
    {
        if (!$densities) {
            return self::url($asset, $transform);
        }
        return $asset->getSrcset($densities, $transform)
            ?: throw new RuntimeException('Craft could not generate an image srcset for asset ' . $asset->id . '.');
    }

    /** @param array<string, mixed>|null $transform */
    private static function url(Asset $asset, ?array $transform): string
    {
        return $asset->getUrl($transform)
            ?? throw new RuntimeException('No public image URL for asset ' . $asset->id . '.');
    }
}
