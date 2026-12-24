<?php

declare(strict_types=1);

namespace Maduser\Craft\Weave;

final readonly class TemplateResolution
{
    /** @param list<TemplateName> $misses */
    public function __construct(
        public string $theme,
        public TemplateName $winner,
        public array $misses,
    ) {
    }

    public function hint(): string
    {
        $trace = "<!-- Weave | theme $this->theme\n";
        foreach ($this->misses as $miss) {
            $trace .= "  [ ] $miss\n";
        }
        return $trace . "  [x] $this->winner\n-->";
    }
}
