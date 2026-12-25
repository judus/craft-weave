<?php

declare(strict_types=1);

namespace Maduser\Craft\Weave\Tests\Integration;

use craft\elements\Entry;
use craft\elements\User;
use craft\web\View;
use Maduser\Craft\Weave\Tests\Support\Host;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

final class DiagnosticsTest extends TestCase
{
    /** @param array<string, mixed> $settings */
    private function siteView(bool $dev, array $settings): View
    {
        $_SERVER['CRAFT_DEV_MODE'] = $_ENV['CRAFT_DEV_MODE'] = $dev ? 'true' : 'false';
        putenv('CRAFT_DEV_MODE=' . $_SERVER['CRAFT_DEV_MODE']);
        $view = Host::boot(config: '<?php return ' . var_export($settings, true) . ';')->getView();
        self::assertSame($dev, \craft\helpers\App::devMode());
        $view->setTemplateMode(View::TEMPLATE_MODE_SITE);
        return $view;
    }

    #[TestWith([true, true, false])]
    #[TestWith([true, false, false])]
    #[TestWith([false, true, false])]
    #[TestWith([false, true, true])]
    #[TestWith([true, false, true])]
    public function testMissingMarkersRequireDevelopmentHints(bool $dev, bool $hints, bool $publicHints): void
    {
        $view = $this->siteView($dev, [
            'hints' => $hints,
            'publicHints' => $publicHints,
            'fieldTypes' => [\craft\fields\PlainText::class => 'custom-type'],
        ]);
        $member = new User(['email' => 'private@example.test']);
        $page = Entry::find()->section('home')->status(null)->one();
        self::assertInstanceOf(Entry::class, $page);
        $page->setFieldValue('heading', 'Private heading');
        $vars = compact('member', 'page');
        $code = '{{ weave.view(member, "profile") }}{{ weave.field(page, "heading") }}';
        $html = $view->renderString($code, $vars);
        if ($dev && $hints) {
            self::assertSame(2, substr_count($html, 'data-weave-missing'), $html);
            self::assertStringContainsString('users/user--profile.twig', $html);
            self::assertStringContainsString('fields/field--custom-type--heading.twig', $html);
            self::assertStringNotContainsString('private@example.test', $html);
            self::assertStringNotContainsString('Private heading', $html);
        } else {
            self::assertSame('', $html);
        }
        $page->setFieldValue('heading', '');
        self::assertSame('', trim($view->renderString(
            '{{ weave.field(page, "heading") }}{{ weave.view(page, "blank") }}',
            $vars
        )));
        $twig = '{% cache globally using key "diagnostics" %}{{ stamp }}' . $code . '{% endcache %}';
        self::assertSame('1', $view->renderString($twig, $vars + ['stamp' => 1]));
        self::assertSame('1', $view->renderString($twig, $vars + ['stamp' => 2]));
    }

    #[TestWith([false, true, false])]
    #[TestWith([true, true, false])]
    #[TestWith([false, false, true])]
    #[TestWith([true, true, true])]
    #[TestWith([false, false, false])]
    public function testTemplateCommentsInFreshAndCachedMarkup(bool $dev, bool $hints, bool $publicHints): void
    {
        $view = $this->siteView($dev, compact('hints', 'publicHints'));
        $page = Entry::find()->section('home')->status(null)->one();
        self::assertInstanceOf(Entry::class, $page);
        $page->setFieldValue('heading', 'A & B');
        $page->setFieldValue('editorNote', 'Private note');
        $code = '{{ weave.view(page) }}';
        $html = $view->renderString($code, compact('page'));
        self::assertStringContainsString('A &amp; B', $html);
        self::assertStringNotContainsString('Private note', $html);
        self::assertStringNotContainsString('editor-note', $html);
        self::assertStringNotContainsString(\Craft::getAlias('@root'), $html);
        if ($publicHints || ($dev && $hints)) {
            self::assertSame(2, substr_count($html, '<!-- Weave | theme default'));
            self::assertStringContainsString('[x] @weave/weave/entries/entry.twig', $html);
            self::assertStringContainsString('[ ] @weave/default/fields/field--heading.twig', $html);
            self::assertStringContainsString('[x] @weave/weave/fields/types/plain-text.twig', $html);
        } else {
            self::assertStringNotContainsString('<!-- Weave', $html);
        }

        $cached = '{% cache globally using key "trace" %}{{ stamp }}' . $code . '{% endcache %}';
        $cold = $view->renderString($cached, ['page' => $page, 'stamp' => 'cold']);
        self::assertSame($publicHints, str_contains($cold, '<!-- Weave'));
        self::assertStringContainsString('A &amp; B', $cold);
        self::assertSame($cold, $view->renderString($cached, ['page' => $page, 'stamp' => 'warm']));
    }

    public function testNewFieldOverrideReplacesStockTemplateBetweenRenders(): void
    {
        $view = $this->siteView(true, ['hints' => true]);
        $page = Entry::find()->section('home')->status(null)->one();
        self::assertInstanceOf(Entry::class, $page);
        $page->setFieldValue('heading', 'A & B');
        $render = static fn() => $view->renderString('{{ weave.view(page) }}', ['page' => $page]);
        self::assertStringContainsString('[x] @weave/weave/fields/types/plain-text.twig', $render());

        $path = \Craft::getAlias('@root') . '/themes/default/twig/fields/field--heading.twig';
        self::assertFileDoesNotExist($path);
        try {
            file_put_contents($path, '<h1{{ attr(attributes) }}>{{ value|e }}</h1>');
            $html = $render();
            self::assertStringContainsString('[x] @weave/default/fields/field--heading.twig', $html);
            self::assertStringContainsString('<h1 class="field--heading">A &amp; B</h1>', $html);
        } finally {
            unlink($path);
        }
    }

    public function testStockViewsKeepWorkingWithAnOverriddenVariable(): void
    {
        $app = Host::boot(config: <<<'PHP'
        <?php
        return ['elementTypes' => [craft\elements\Entry::class => ['variable' => 'story']]];
        PHP);
        $view = $app->getView();
        $view->setTemplateMode(View::TEMPLATE_MODE_SITE);
        $page = Entry::find()->section('home')->status(null)->one();
        self::assertInstanceOf(Entry::class, $page);
        $page->setFieldValue('heading', 'Public text');
        $field = new \craft\fields\Matrix(['handle' => 'services']);
        $html = $view->renderString('{{ weave.view(page) }}{{ weave.item(page, field) }}', compact('page', 'field'));
        self::assertSame(2, substr_count($html, 'Public text'));
    }

    public function testProjectOverridesAreAppliedToNativeAndBespokeViews(): void
    {
        $app = Host::boot(config: <<<'PHP'
        <?php
        return ['elementTypes' => [
            craft\elements\User::class => [
                'family' => 'person',
                'folder' => 'people',
                'variable' => 'person',
                'identity' => static fn(craft\elements\User $user) => 'guestAuthor',
            ],
        ]];
        PHP);
        $view = $app->getView();
        $view->setTemplateMode(View::TEMPLATE_MODE_SITE);
        $html = $view->renderString(
            '{{ weave.view(member, "mini") }}{{ weave.item(member, "authors") }}',
            ['member' => new User()]
        );
        self::assertSame('person--guest-author--mini:item--authors', trim($html));
    }
}
