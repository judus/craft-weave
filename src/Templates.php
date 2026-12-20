<?php

declare(strict_types=1);

namespace Maduser\Craft\Weave;

use craft\web\View;
use RuntimeException;
use Twig\Loader\LoaderInterface;
use Twig\Markup;

final class Templates
{
    public function __construct(
        private readonly View $view,
        private readonly LoaderInterface $loader,
        private readonly bool $hints,
        private readonly RenderStack $stack = new RenderStack()
    ) {
    }

    /** @param list<string> $order */
    public function exact(array $order, string $path): string
    {
        if (!Sources::validPath($path)) {
            throw new RuntimeException("Invalid Weave template path: $path.");
        }
        $misses = [];
        return $this->resolve($order, [$path], $misses);
    }

    /**
     * @param list<string> $order
     * @param list<string> $candidates
     * @param list<string> $misses
     */
    private function resolve(array $order, array $candidates, array &$misses): string
    {
        foreach ($candidates as $candidate) {
            foreach ($order as $source) {
                $path = "_$source/$candidate";
                if ($this->loader->exists($path)) {
                    return $path;
                }
                $misses[] = $path;
            }
        }
        throw new RuntimeException('No Weave template. Tried: ' . implode(', ', $misses));
    }

    /** @param array<string, mixed> $variables */
    public function render(Renderer $renderer, Presentation $presentation, array $variables): Markup
    {
        $variables['weave'] = $renderer;
        $variables['variant'] = $presentation->variant;
        if ($presentation->type !== null) {
            $variables['type'] = $presentation->type;
        }
        $variables['name'] = $presentation->name;
        $variables['className'] = $presentation->className;
        $variables['attributes'] = ['class' => [$presentation->className]];
        $misses = [];
        $path = $this->resolve($renderer->order, $presentation->candidates, $misses);
        $subject = $variables['element'] ?? $variables['entry'] ?? $variables['asset'] ?? $variables['field'];
        $html = $this->stack->render(
            $subject,
            $presentation->className,
            fn(): string => $this->view->renderTemplate($path, $variables, View::TEMPLATE_MODE_SITE)
        );
        if ($this->hints && trim($html) !== '') {
            $trace = implode('', array_map(static fn(string $p): string => "  miss $p.twig\n", $misses));
            $override = "_{$renderer->order[0]}/{$presentation->candidates[0]}";
            $html = "<!-- Weave\n$trace  used $path.twig\n  override $override.twig\n-->\n$html";
        }
        return new Markup($html, 'UTF-8');
    }
}
