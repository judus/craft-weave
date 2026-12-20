<?php

declare(strict_types=1);

namespace Maduser\Craft\Weave;

/** The CSS identity belongs to the request, independently of the winning file. */
final readonly class Presentation
{
    /** @param non-empty-list<string> $candidates */
    private function __construct(
        public string $family,
        public string $name,
        public string $className,
        public array $candidates,
        public ?string $variant = null,
        public ?string $type = null
    ) {
    }

    public function matches(self $other): bool
    {
        return $this->family === $other->family
            && $this->name === $other->name
            && $this->type === $other->type
            && $this->variant === $other->variant;
    }

    public static function field(?string $type, string $handle): self
    {
        $name = PresentationName::handle($handle)->value;
        if ($type === null) {
            return new self('field', $name, "field--$name", ["fields/field--$name", 'fields/field']);
        }

        $type = PresentationName::handle($type)->value;
        return new self('field', $name, "field--$name", [
            "fields/field--$type--$name",
            "fields/field--$name",
            "fields/types/$type",
            'fields/field',
        ], type: $type);
    }

    public static function entry(string $handle, ?PresentationName $variant): self
    {
        // A missing named view must never fall through to a full entry.
        return self::make('entries', 'entry', $handle, $variant, $variant === null);
    }

    public static function block(string $handle, ?PresentationName $variant): self
    {
        return self::make('blocks', 'block', $handle, $variant);
    }

    public static function collection(string $fieldHandle, ?PresentationName $variant = null): self
    {
        return self::make('items', 'items', $fieldHandle, $variant);
    }

    public static function item(string $fieldHandle, ?PresentationName $variant = null): self
    {
        return self::make('items', 'item', $fieldHandle, $variant);
    }

    public static function asset(string $kind, ?PresentationName $variant): self
    {
        return self::make('assets', 'asset', $kind, $variant);
    }

    private static function make(
        string $folder,
        string $family,
        string $handle,
        ?PresentationName $variant = null,
        bool $allowGeneric = true
    ): self {
        $name = PresentationName::handle($handle)->value;
        $base = "$family--$name";
        $class = $variant === null ? $base : $base . '--' . $variant->value;
        $paths = ["$folder/$class"];
        if ($allowGeneric) {
            if ($variant !== null) {
                $paths[] = "$folder/$base";
            }
            $paths[] = "$folder/$family";
        }
        return new self($family, $name, $class, $paths, $variant?->value);
    }
}
