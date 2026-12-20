<?php

declare(strict_types=1);

namespace Maduser\Craft\Weave;

use craft\events\CreateTwigEvent;
use craft\web\View;
use ReflectionProperty;
use Twig\Environment;

final readonly class SiteTwig
{
    public function __construct(private SourceLoader $loader)
    {
    }

    public function register(View $view, Renderer $renderer): void
    {
        $view->on(View::EVENT_AFTER_CREATE_TWIG, function (CreateTwigEvent $event): void {
            if ($event->templateMode === View::TEMPLATE_MODE_SITE) {
                $this->attach($event->twig);
            }
        });
        $view->registerSiteTwigExtension(new WeaveExtension($renderer, $this->loader));

        // Craft 5 drops a compiled environment on extension registration but retains
        // one created earlier and still mutable. getTwig() would create one eagerly.
        $existing = (new ReflectionProperty(View::class, '_siteTwig'))->getValue($view);
        if ($existing instanceof Environment) {
            $this->attach($existing);
        }
    }

    private function attach(Environment $twig): void
    {
        $twig->setLoader(new SiteLoader($this->loader, $twig->getLoader()));
    }
}
