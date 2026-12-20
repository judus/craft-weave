<?php

declare(strict_types=1);

namespace Maduser\Craft\Weave;

use InvalidArgumentException;

/** A logical path within one source, with one spelling at the Twig boundary. */
final readonly class TemplateName
{
    private const PREFIX = '@weave/';
    private const EXTENSION = '.twig';

    private function __construct(public string $source, public string $path)
    {
    }

    public static function owns(string $name): bool
    {
        return str_starts_with($name, self::PREFIX);
    }

    public static function parse(string $name): ?self
    {
        if (!self::owns($name) || !str_ends_with($name, self::EXTENSION)) {
            return null;
        }
        $relative = substr($name, strlen(self::PREFIX), -strlen(self::EXTENSION));
        [$source, $path] = explode('/', $relative, 2) + [1 => ''];
        return self::valid($source, $path) ? new self($source, $path) : null;
    }

    public static function inSource(string $source, string $path): self
    {
        if (!self::valid($source, $path)) {
            throw new InvalidArgumentException("Expected a logical Weave path without .twig in $source, got '$path'.");
        }
        return new self($source, $path);
    }

    private static function valid(string $source, string $path): bool
    {
        return Sources::validHandle($source) && Sources::validPath($path)
            && !str_starts_with($path, '@') && !str_ends_with($path, self::EXTENSION);
    }

    public function filename(): string
    {
        return $this->path . self::EXTENSION;
    }

    public function __toString(): string
    {
        return self::PREFIX . $this->source . '/' . $this->filename();
    }
}
