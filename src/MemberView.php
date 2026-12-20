<?php

declare(strict_types=1);

namespace Maduser\Craft\Weave;

use InvalidArgumentException;

/** Normalize the Twig shorthand before consuming any rows. */
final readonly class MemberView
{
    private function __construct(public bool $native, public ?PresentationName $variant)
    {
    }

    public static function from(mixed $view, ?PresentationName $collection): self
    {
        return match (true) {
            $view === false => new self(false, $collection),
            $view === true => new self(true, null),
            is_string($view) => new self(true, PresentationName::variant($view)),
            default => throw new InvalidArgumentException('Weave items view must be false, true or a variant string.'),
        };
    }

    public function describe(): string
    {
        if (!$this->native) {
            return 'item';
        }
        return $this->variant === null ? 'view' : 'view--' . $this->variant->value;
    }
}
