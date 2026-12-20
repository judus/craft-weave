<?php

declare(strict_types=1);

namespace Maduser\Craft\Weave;

use craft\web\View;
use RuntimeException;
use Twig\Markup;

final class Templates
{
    /** @var list<string> */
    private readonly array $roots;

    /** @param list<string> $namespaces */
    public function __construct(
        private readonly View $view,
        array $namespaces,
        private readonly bool $hints
    ) {
        $this->roots = ['', ...array_map(static fn(string $ns): string => "$ns/", $namespaces)];
    }

    /** @param array<string, mixed> $variables */
    public function render(Presentation $presentation, array $variables): Markup
    {
        $variables['variant'] = $presentation->variant;
        if ($presentation->type !== null) {
            $variables['type'] = $presentation->type;
        }
        $variables['name'] = $presentation->name;
        $variables['className'] = $presentation->className;
        $variables['attributes'] = ['class' => [$presentation->className]];
        $candidates = $presentation->candidates;
        $tried = [];
        foreach ($candidates as $candidate) {
            foreach ($this->roots as $root) {
                $path = $root . $candidate;
                if (!$this->view->doesTemplateExist($path, View::TEMPLATE_MODE_SITE)) {
                    $tried[] = $path;
                    continue;
                }

                $html = $this->view->renderTemplate($path, $variables, View::TEMPLATE_MODE_SITE);
                if ($this->hints && trim($html) !== '') {
                    $misses = implode('', array_map(static fn(string $p): string => "  miss $p.twig\n", $tried));
                    $html = "<!-- Weave\n$misses  used $path.twig\n  override $candidates[0].twig\n-->\n$html";
                }
                return new Markup($html, 'UTF-8');
            }
        }

        throw new RuntimeException("No Weave template. Tried: " . implode(', ', $tried));
    }
}
