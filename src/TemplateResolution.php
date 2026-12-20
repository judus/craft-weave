<?php

declare(strict_types=1);

namespace Maduser\Craft\Weave;

final readonly class TemplateResolution
{
    /** @param list<TemplateName> $misses */
    public function __construct(
        public TemplateName $requested,
        public TemplateName $winner,
        public array $misses,
    ) {
    }

    public function hint(): string
    {
        $trace = "<!-- Weave\n  theme {$this->requested->source}\n";
        foreach ($this->misses as $miss) {
            $trace .= "  miss $miss\n";
        }
        return $trace . "  used $this->winner\n  override $this->requested\n-->\n";
    }
}
