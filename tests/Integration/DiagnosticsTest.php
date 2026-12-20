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
    #[TestWith([true, true])]
    #[TestWith([true, false])]
    #[TestWith([false, true])]
    public function testOnlyMissingPresentationsShowDiagnosticsInDevelopment(bool $dev, bool $hints): void
    {
        $_SERVER['CRAFT_DEV_MODE'] = $_ENV['CRAFT_DEV_MODE'] = $dev ? 'true' : 'false';
        putenv('CRAFT_DEV_MODE=' . $_SERVER['CRAFT_DEV_MODE']);
        $app = Host::boot(config: '<?php return ' . var_export([
            'hints' => $hints,
            'fieldTypes' => [\craft\fields\PlainText::class => 'custom-type'],
        ], true) . ';');
        self::assertSame($dev, \craft\helpers\App::devMode());
        $view = $app->getView();
        $view->setTemplateMode(View::TEMPLATE_MODE_SITE);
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
