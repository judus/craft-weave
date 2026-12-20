<?php

declare(strict_types=1);

namespace Maduser\Craft\Weave;

use craft\helpers\StringHelper;
use InvalidArgumentException;

/** The CSS identity belongs to the request, independently of the winning file. */
final readonly class Presentation
{
    /** @param non-empty-list<string> $candidates */
    private function __construct(
        public string $name,
        public string $className,
        public array $candidates
    ) {
    }

    public static function field(string $type, string $handle): self
    {
        $type = self::slug($type);
        $name = self::slug($handle);
        return new self($name, "field--$name", [
            "fields/field--$type--$name",
            "fields/field--$name",
            "fields/field--$type",
            'fields/field',
        ]);
    }

    public static function entry(string $handle, ?string $mode): self
    {
        // A missing named view must never fall through to a full entry.
        return self::make('entries', 'entry', $handle, $mode, $mode === null);
    }

    public static function block(string $handle, ?string $variant): self
    {
        return self::make('blocks', 'block', $handle, $variant);
    }

    public static function item(string $fieldHandle): self
    {
        return self::make('items', 'item', $fieldHandle);
    }

    public static function asset(string $kind, ?string $variant): self
    {
        return self::make('assets', 'asset', $kind, $variant);
    }

    private static function make(
        string $folder,
        string $family,
        string $handle,
        ?string $variant = null,
        bool $allowGeneric = true
    ): self {
        $name = self::slug($handle);
        $base = "$family--$name";
        $class = $variant === null ? $base : $base . '--' . self::slug($variant);
        $paths = ["$folder/$class"];
        if ($allowGeneric) {
            if ($variant !== null) {
                $paths[] = "$folder/$base";
            }
            $paths[] = "$folder/$family";
        }
        return new self($name, $class, $paths);
    }

    private static function slug(string $value): string
    {
        if (!preg_match('/^[a-zA-Z0-9_]+(?:-[a-zA-Z0-9_]+)*$/D', $value)) {
            throw new InvalidArgumentException("Invalid Weave identity: $value.");
        }
        $name = StringHelper::toKebabCase($value);
        if ($name === '') {
            throw new InvalidArgumentException('Weave requires a nonempty identity.');
        }
        return $name;
    }
}
