<?php

declare(strict_types=1);

namespace Maduser\Craft\Weave;

use craft\helpers\StringHelper;
use InvalidArgumentException;

/** One normalized segment of a presentation, independent of content or template availability. */
final readonly class PresentationName
{
    public string $value;

    private function __construct(string $input, string $role)
    {
        if (!preg_match('/^[a-zA-Z0-9_]+(?:-[a-zA-Z0-9_]+)*$/D', $input)) {
            throw new InvalidArgumentException(
                "Invalid Weave $role '$input'. Use letters, digits, underscores or single hyphens."
            );
        }
        $this->value = StringHelper::toKebabCase($input);
        if ($this->value === '') {
            throw new InvalidArgumentException("Invalid Weave $role '$input'. The normalized name is empty.");
        }
    }

    public static function handle(string $input): self
    {
        return new self($input, 'handle');
    }

    public static function variant(mixed $input): ?self
    {
        if ($input !== null && !is_string($input)) {
            throw new InvalidArgumentException(
                'Weave variant must be a string or null, got ' . get_debug_type($input) . '.'
            );
        }
        return $input === null ? null : new self($input, 'variant');
    }
}
