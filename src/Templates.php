<?php

declare(strict_types=1);

namespace Maduser\Craft\Weave;

use craft\services\Elements;
use craft\web\View;
use LogicException;
use Twig\Loader\LoaderInterface;
use Twig\Markup;
use yii\BaseYii;

final class Templates
{
    /** @var array<string, TemplateResolution>|null */
    private ?array $resolutions = null;

    public function __construct(
        private readonly View $view,
        private readonly LoaderInterface $loader,
        private readonly Elements $elements,
        private readonly bool $devHints,
        private readonly bool $publicHints = false,
        private readonly RenderStack $stack = new RenderStack()
    ) {
    }

    /** @param callable(): Markup $render */
    public function batch(callable $render): Markup
    {
        // The outermost collection owns these choices, even when nested Twig switches themes.
        if ($this->resolutions !== null) {
            return $render();
        }
        $this->resolutions = [];
        try {
            return $render();
        } finally {
            $this->resolutions = null;
        }
    }

    /** @param non-empty-list<string> $order */
    public function exact(array $order, string $path): string
    {
        return (string)$this->resolve($order, [$path])->winner;
    }

    /** @param non-empty-list<string> $order */
    public function parent(array $order, string $origin): string
    {
        $name = TemplateName::parse($origin) ?? throw new LogicException(
            'Use weave.parentTemplate() in a Weave source template.'
        );
        $index = array_search($name->source, $order, true);
        if ($index === false || !isset($order[$index + 1])) {
            throw new LogicException("No parent source for $name in theme $order[0].");
        }
        return (string)$this->resolve($order, [$name->path], $index + 1)->winner;
    }

    /**
     * @param non-empty-list<string> $order
     * @param non-empty-list<string> $candidates
     */
    private function resolve(array $order, array $candidates, int $start = 0): TemplateResolution
    {
        // Presentation, exact and parent lookups share one batch. A parent skips earlier sources.
        if ($this->resolutions !== null) {
            $key = serialize([$order, $candidates, $start]);
            if (isset($this->resolutions[$key])) {
                return $this->resolutions[$key];
            }
        }
        $misses = [];
        $sources = array_slice($order, $start);
        foreach ($candidates as $candidate) {
            foreach ($sources as $source) {
                $name = TemplateName::inSource($source, $candidate);
                if ($this->loader->exists((string)$name)) {
                    $resolution = new TemplateResolution($order[0], $name, $misses);
                    if (isset($key)) {
                        $this->resolutions[$key] = $resolution;
                    }
                    return $resolution;
                }
                $misses[] = $name;
            }
        }
        throw new MissingTemplate("No Weave template for theme $order[0]. Tried: " . implode(', ', $misses));
    }

    /** @param array<string, mixed> $variables */
    public function render(RenderRequest $request, array $variables): Markup
    {
        $presentation = $request->presentation;
        $variables['weave'] = $request->renderer;
        $variables['variant'] = $presentation->variant;
        if ($presentation->family === 'field') {
            $variables['type'] = $presentation->type;
        }
        $variables['name'] = $presentation->name;
        $variables['className'] = $presentation->className;
        $variables['attributes'] = ['class' => [$presentation->className]];
        $order = $request->renderer->order;
        $diagnostics = $this->devHints && !$this->elements->getIsCollectingCacheInfo();
        try {
            $resolution = $this->resolve($order, $presentation->candidates);
        } catch (MissingTemplate $error) {
            // Bespoke items promise a specific template. Explicit paths and broken Twig also stay strict.
            if ($presentation->family === 'item') {
                throw new MissingTemplate(
                    $error->getMessage() . ' Supply an item template or use view: true.',
                    0,
                    $error
                );
            }
            if (!$diagnostics) {
                return new Markup('', 'UTF-8');
            }
            $resolution = $this->resolve($order, ['diagnostics/missing']);
        }
        if ($diagnostics) {
            $subject = $variables['field'] ?? $variables['item'] ?? null;
            $variables['diagnostic'] = $presentation->candidates[0] . '.twig (' . get_debug_type($subject) . ')';
        }
        $html = $this->stack->render(
            $request,
            fn(): string => $this->view->renderTemplate(
                (string)$resolution->winner,
                $variables,
                View::TEMPLATE_MODE_SITE
            )
        );
        // Public traces are part of the rendered page. Development diagnostics stay out of caches.
        if ($diagnostics || $this->publicHints) {
            if (trim($html) !== '') {
                $html = $resolution->hint() . $html;
            } elseif ($diagnostics) {
                // A comment alone would turn an empty item into a visible card.
                BaseYii::debug($resolution->hint(), __METHOD__);
            }
        }
        return new Markup($html, 'UTF-8');
    }
}
