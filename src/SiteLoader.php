<?php

declare(strict_types=1);

namespace Maduser\Craft\Weave;

use Twig\Loader\LoaderInterface;
use Twig\Source;

/** Route by namespace, including misses. A ChainLoader would fall through to Craft. */
final readonly class SiteLoader implements LoaderInterface
{
    public function __construct(private SourceLoader $weave, private LoaderInterface $native)
    {
    }

    private function owner(string $name): LoaderInterface
    {
        return TemplateName::owns($name) ? $this->weave : $this->native;
    }

    public function exists(string $name): bool
    {
        return $this->owner($name)->exists($name);
    }

    public function getCacheKey(string $name): string
    {
        return $this->owner($name)->getCacheKey($name);
    }

    public function getSourceContext(string $name): Source
    {
        return $this->owner($name)->getSourceContext($name);
    }

    public function isFresh(string $name, int $time): bool
    {
        return $this->owner($name)->isFresh($name, $time);
    }
}
