<?php

declare(strict_types=1);

namespace Maduser\Craft\Weave;

use LogicException;

final class RenderStack
{
    /** @var list<RenderRequest> */
    private array $active = [];

    /** @param callable(): string $render */
    public function render(RenderRequest $request, callable $render): string
    {
        foreach ($this->active as $ancestor) {
            if ($request->matches($ancestor)) {
                $trace = array_map(static fn(RenderRequest $frame): string => $frame->describe(), $this->active);
                $trace[] = $request->describe();
                throw new LogicException('Circular Weave render: ' . implode(' -> ', $trace) . '.');
            }
        }
        $this->active[] = $request;
        try {
            return $render();
        } finally {
            array_pop($this->active);
        }
    }
}
