<?php

declare(strict_types=1);

namespace Maduser\Craft\Weave;

use Twig\Error\LoaderError;
use Twig\Loader\LoaderInterface;
use Twig\Source;
use WeakMap;

/** Private source files are never registered as routable Craft template roots. */
final class SourceLoader implements LoaderInterface
{
    /** @var WeakMap<Source, TemplateName> */
    private readonly WeakMap $declarations;

    public function __construct(private readonly Sources $sources)
    {
        $this->declarations = new WeakMap();
    }

    public function declaration(Source $source): ?TemplateName
    {
        return $this->declarations[$source] ?? null;
    }

    private function file(TemplateName $name): ?string
    {
        $root = $this->sources->directories[$name->source] ?? null;
        if ($root === null) {
            return null;
        }
        $file = realpath($root . '/' . $name->filename());
        return $file && str_starts_with($file, "$root/") && is_file($file) ? $file : null;
    }

    public function exists(string $name): bool
    {
        $template = TemplateName::parse($name);
        return $template !== null && $this->file($template) !== null;
    }

    /** @return array{TemplateName, string} */
    private function requireFile(string $name): array
    {
        $template = TemplateName::parse($name) ?? throw new LoaderError(
            "Invalid Weave reference '$name'. Expected @weave/<source>/<path>.twig."
        );
        $file = $this->file($template) ?? throw new LoaderError("Unknown Weave template $name.");
        return [$template, $file];
    }

    public function getCacheKey(string $name): string
    {
        [, $file] = $this->requireFile($name);
        return "weave:$name:$file";
    }

    public function getSourceContext(string $name): Source
    {
        [$template, $file] = $this->requireFile($name);
        $code = file_get_contents($file);
        if ($code === false) {
            throw new LoaderError("Cannot read Weave template $name.");
        }
        $source = new Source($code, $name, $file);
        // Only the Source we handed to the Twig compiler may declare an implicit origin.
        $this->declarations[$source] = $template;
        return $source;
    }

    public function isFresh(string $name, int $time): bool
    {
        [, $file] = $this->requireFile($name);
        $modified = filemtime($file);
        return $modified !== false && $modified <= $time;
    }
}
