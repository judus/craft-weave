<?php

declare(strict_types=1);

namespace Maduser\Craft\Weave\Tests\Integration;

use Craft;
use craft\events\CreateTwigEvent;
use craft\services\Plugins;
use craft\web\View;
use Maduser\Craft\Weave\Tests\Support\Host;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use Twig\Error\LoaderError;
use Twig\Error\RuntimeError;
use Twig\Loader\ArrayLoader;
use Twig\Loader\ChainLoader;
use yii\base\Event;

final class TemplatesTest extends TestCase
{
    private const STYLES = '{% include weave.template("layout/styles") %}';

    public function testSiteInheritanceSurvivesTwigRecreationAndStaysOutOfControlPanel(): void
    {
        $view = Host::boot()->getView();
        $view->setTemplateMode(View::TEMPLATE_MODE_SITE);
        $template = '{% set weave = weave.theme("forest") %}' . self::STYLES;
        self::assertSame('/themes/default/base.css|/themes/forest/site.css', trim($view->renderString($template)));
        $view->setTwig($view->createTwig());
        self::assertSame('/themes/default/base.css|/themes/forest/site.css', trim($view->renderString($template)));
        $view->setTemplateMode(View::TEMPLATE_MODE_CP);
        self::assertArrayNotHasKey('weave', $view->getTwig()->getGlobals());
    }

    public function testRegistrationIsLazyAndControlPanelHasNoPrivateLoader(): void
    {
        $modes = [];
        Event::on(View::class, View::EVENT_AFTER_CREATE_TWIG, static function (CreateTwigEvent $event) use (&$modes) {
            $modes[] = $event->templateMode;
        });
        $view = Host::boot()->getView();
        $view->setTemplateMode(View::TEMPLATE_MODE_CP);
        $cp = $view->getTwig();
        self::assertNotContains(View::TEMPLATE_MODE_SITE, $modes);
        self::assertFalse($cp->getLoader()->exists('@weave/default/layout/styles.twig'));
        $view->setTemplateMode(View::TEMPLATE_MODE_SITE);
        self::assertSame('header', trim($view->getTwig()->render('@weave/default/layout/header.twig')));
        self::assertFalse($view->doesTemplateExist('@weave/default/layout/header.twig', publicOnly: true));
    }

    public function testEarlierLoaderIsPreservedOutsideThePrivateNamespace(): void
    {
        Event::on(View::class, View::EVENT_AFTER_CREATE_TWIG, static function (CreateTwigEvent $event): void {
            $external = new ArrayLoader([
                '@other/partial.twig' => 'external',
                '@weave/default/layout/missing.twig' => 'shadow',
            ]);
            $event->twig->setLoader(new ChainLoader([$external, $event->twig->getLoader()]));
        });
        $view = $this->earlyView(false);
        self::assertSame('external', $view->renderString('{% include "@other/partial.twig" %}'));
        $this->expectException(LoaderError::class);
        $view->renderString('{% include "@weave/default/layout/missing.twig" %}');
    }

    private function earlyView(bool $render): View
    {
        $called = false;
        Event::on(Plugins::class, Plugins::EVENT_BEFORE_LOAD_PLUGINS, static function () use (&$called, $render): void {
            $view = Craft::$app?->getView();
            self::assertInstanceOf(View::class, $view);
            $mode = $view->getTemplateMode();
            $view->setTemplateMode(View::TEMPLATE_MODE_SITE);
            $view->getTwig();
            if ($render) {
                self::assertSame('ready', $view->renderString('{{ "READY"|lower }}'));
            }
            $view->setTemplateMode($mode);
            $called = true;
        });
        $view = Host::boot()->getView();
        self::assertTrue($called);
        return $view;
    }

    public function testSiteTwigAlreadyRenderedBeforePluginLoad(): void
    {
        self::assertSame('/themes/default/base.css', trim($this->earlyView(true)->renderString(self::STYLES)));
    }

    public function testEarlyTwigCanIncludeResolvedTemplate(): void
    {
        $view = $this->earlyView(false);
        self::assertSame('header', trim($view->renderString('{% include weave.template("layout/header") %}')));
    }

    public function testEarlyTwigDoesNotSubstituteANativeFile(): void
    {
        self::assertSame('/themes/default/base.css', trim($this->earlyView(false)->renderString(self::STYLES)));
    }

    public function testNativeSitePathBelongsToCraft(): void
    {
        $view = Host::boot()->getView();
        self::assertSame('native', trim($view->renderString('{% include "_default/layout/styles" %}')));
    }

    public function testNativeSitePathHasNoImplicitSource(): void
    {
        $view = Host::boot()->getView();
        $this->expectException(RuntimeError::class);
        $this->expectExceptionMessage('sourceUrl');
        $view->renderString('{% include "_default/native-url" %}');
    }

    public function testResolvedNameIsAnExplicitReference(): void
    {
        $view = Host::boot()->getView();
        $path = $view->renderString('{{ weave.template("layout/styles") }}');
        self::assertSame('@weave/default/layout/styles.twig', $path);
    }

    public function testExplicitReferenceLoadsPrivateFile(): void
    {
        $view = Host::boot()->getView();
        $html = $view->renderString('{% include "@weave/default/layout/styles.twig" %}');
        self::assertSame('/themes/default/base.css', trim($html));
    }

    #[TestWith(['@weave/default/layout/styles'])]
    #[TestWith(['@weave/default/layout/missing.twig'])]
    public function testInvalidExplicitReferencesNeverFallBack(string $path): void
    {
        $view = Host::boot()->getView();
        $this->expectException(LoaderError::class);
        $view->renderString('{% include path %}', compact('path'));
    }
}
