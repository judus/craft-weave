<?php

declare(strict_types=1);

namespace Maduser\Craft\Weave;

use Twig\Extension\AbstractExtension;
use Twig\Extension\GlobalsInterface;

final class WeaveExtension extends AbstractExtension implements GlobalsInterface
{
    public function __construct(private readonly Renderer $renderer, private readonly SourceLoader $loader)
    {
    }

    public function getNodeVisitors(): array
    {
        return [new SourceVisitor($this->loader)];
    }

    public function getGlobals(): array
    {
        return ['weave' => $this->renderer];
    }
}
