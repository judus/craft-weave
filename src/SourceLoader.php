<?php

declare(strict_types=1);

namespace Maduser\Craft\Weave;

use Twig\Error\LoaderError;
use Twig\Loader\LoaderInterface;
use Twig\Source;

/** Site Twig only. These directories never become routable Craft template roots. */
final class SourceLoader implements LoaderInterface
{
    public function __construct(private readonly Sources $sources)
    {
    }

    private function file(string $name): ?string
    {
        if (!str_starts_with($name, '_') || !str_contains($name, '/')) {
            return null;
        }
        [$source, $path] = explode('/', substr($name, 1), 2);
        $root = $this->sources->directories[$source] ?? null;
        if ($root === null || !Sources::validPath($path)) {
            return null;
        }
        if (!str_ends_with($path, '.twig') && !str_ends_with($path, '.svg')) {
            $path .= '.twig';
        }
        $file = realpath("$root/$path");
        return $file && str_starts_with($file, "$root/") && is_file($file) ? $file : null;
    }

    public function exists(string $name): bool
    {
        return $this->file($name) !== null;
    }

    public function getCacheKey(string $name): string
    {
        return 'weave:' . $name . ':' . $this->requireFile($name);
    }

    private function requireFile(string $name): string
    {
        return $this->file($name) ?? throw new LoaderError("Unknown Weave template $name.");
    }

    public function getSourceContext(string $name): Source
    {
        $file = $this->requireFile($name);
        $code = file_get_contents($file);
        if ($code === false) {
            throw new LoaderError("Cannot read Weave template $name.");
        }
        return new Source($code, $name, $file);
    }

    public function isFresh(string $name, int $time): bool
    {
        $modified = filemtime($this->requireFile($name));
        return $modified !== false && $modified <= $time;
    }
}
