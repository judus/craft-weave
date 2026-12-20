<?php

declare(strict_types=1);

namespace Maduser\Craft\Weave;

use craft\base\ElementInterface;
use LogicException;

final class RenderStack
{
    /** @var array<string, true> */
    private array $active = [];

    /** @param callable(): string $render */
    public function render(object $subject, string $presentation, callable $render): string
    {
        $id = $subject instanceof ElementInterface && $subject->id !== null
            ? $subject->id . '@' . $subject->siteId
            : 'object-' . spl_object_id($subject);
        $key = "$presentation($id)";
        if (isset($this->active[$key])) {
            $trace = implode(' -> ', array_keys($this->active));
            throw new LogicException("Circular Weave render: $trace -> $key.");
        }
        $this->active[$key] = true;
        try {
            return $render();
        } finally {
            unset($this->active[$key]);
        }
    }
}
