<?php

declare(strict_types=1);

namespace Maduser\Craft\Weave\Tests\Integration;

use craft\base\FieldInterface;
use craft\elements\Entry;
use craft\events\DefineShowFieldLayoutComponentInFormEvent;
use craft\events\TemplateEvent;
use craft\fields\Matrix;
use craft\web\View;
use Maduser\Craft\Weave\FieldTypes;
use Maduser\Craft\Weave\RegisterFieldTypesEvent;
use Maduser\Craft\Weave\Tests\Support\CraftTestCase;
use PHPUnit\Framework\Attributes\TestWith;
use Twig\Error\RuntimeError;
use yii\base\Event;

final class RenderingTest extends CraftTestCase
{
    /** @return array{list<Entry>, FieldInterface, Entry} */
    private function services(): array
    {
        $page = $this->entry('showcasePage', 'showcase');
        $page->setFieldValue('blocks', ['new1' => ['type' => 'serviceGrid', 'fields' => [
            'gridHeading' => 'Choices',
            'services' => [
                'new1' => ['type' => 'service', 'fields' => ['cardTitle' => 'One']],
                'new2' => ['type' => 'service', 'fields' => ['cardTitle' => 'Two']],
                'new3' => ['type' => 'service', 'fields' => ['cardTitle' => 'Three']],
            ],
        ]]]);
        $grid = $page->getFieldValue('blocks')->one();
        self::assertInstanceOf(Entry::class, $grid);
        $field = $grid->getFieldLayout()?->getFieldByHandle('services');
        self::assertNotNull($field);
        $cards = $grid->getFieldValue('services')->all();
        self::assertCount(3, $cards);
        return [$cards, $field, $grid];
    }

    #[TestWith(['custom-grid'])]
    #[TestWith(['broken'])]
    public function testOnlyAnAbsentFieldPresentationIsSkipped(string $type): void
    {
        $register = static function (RegisterFieldTypesEvent $event) use ($type): void {
            $event->register(Matrix::class, $type);
        };
        Event::on(FieldTypes::class, FieldTypes::EVENT_REGISTER_FIELD_TYPES, $register);
        try {
            [, , $grid] = $this->services();
            self::assertFalse($grid->isFieldEmpty('services'));
            if ($type === 'broken') {
                $this->expectException(RuntimeError::class);
                $this->expectExceptionMessage('missing-part');
            }
            $html = $this->view->renderString('{{ weave.fields(grid) }}', compact('grid'));
            self::assertSame('<div class="field--grid-heading">Choices</div>', trim($html));
        } finally {
            Event::off(FieldTypes::class, FieldTypes::EVENT_REGISTER_FIELD_TYPES, $register);
        }
    }

    public function testNestedMatrixHonoursLayoutHandleAndVariant(): void
    {
        $page = $this->entry('showcasePage', 'showcase');
        $page->setFieldValue('blocks', [
            'new1' => ['type' => 'serviceGrid', 'fields' => [
                'gridHeading' => 'Choices',
                'services' => ['new1' => ['type' => 'service', 'fields' => ['cardTitle' => 'One']]],
            ]],
            'new2' => ['type' => 'visit', 'fields' => [
                'visitDetails' => ['fields' => [
                    'actionLink' => ['type' => 'url', 'value' => 'https://example.test/', 'label' => 'Learn & go'],
                ]],
            ]],
        ]);
        $html = $this->view->renderString('{{ weave.blocks(page.blocks, "compact") }}', compact('page'));
        $expected = ['block--service-grid--compact', 'field--grid-heading', 'Choices', 'items--services',
            'item--services', 'One', 'field--visit-details', 'href="https://example.test/"', 'Learn &amp; go'];
        foreach ($expected as $part) {
            self::assertStringContainsString($part, $html);
        }
    }

    public function testStockWrappersAreNeutralAndContainOnlyRequestedLevels(): void
    {
        $page = $this->entry('showcasePage', 'showcase');
        $page->setFieldValue('blocks', ['new1' => ['type' => 'serviceGrid', 'fields' => [
            'services' => ['new1' => ['type' => 'service', 'fields' => ['cardTitle' => 'A & B']]],
        ]]]);

        $html = $this->view->renderString('{{ weave.view(page) }}', compact('page'));
        self::assertSame(
            '<div class="entry--showcase"><div class="block--service-grid">'
            . '<div class="field--services"><div class="items--services">'
            . '<div class="item--services"><div class="field--card-title">A &amp; B</div>'
            . '</div></div></div></div></div>',
            preg_replace('/>\s+</', '><', trim($html))
        );
    }

    public function testStockFieldContentUsesTheActiveThemesWrapper(): void
    {
        $entry = $this->entry('samplePage', 'home');
        $entry->setFieldValue('introText', 'A & B');
        $html = $this->view->renderString(
            '{{ weave.theme("forest").field(entry, "introText") }}{{ weave.field(entry, "introText") }}',
            compact('entry')
        );
        self::assertSame(1, substr_count($html, 'data-skin="forest"'));
        self::assertSame(2, substr_count($html, 'class="field--intro-text"'));
        self::assertSame(2, substr_count($html, 'A &amp; B'));
    }

    public function testDisjointGroupsCanNestOnTheSameMatrixField(): void
    {
        [$cards, $field] = $this->services();
        $this->view->on(View::EVENT_BEFORE_RENDER_TEMPLATE, static function (TemplateEvent $event) use ($cards): void {
            if (str_contains($event->template, 'items/items--services')) {
                $event->variables['lastCard'] = $cards[2];
            }
        });
        $render = '{% set weave = weave.theme("forest") %}{{ weave.items(rows, field) }}';
        $single = $this->view->renderString($render, ['rows' => [$cards[2]], 'field' => $field]);
        self::assertStringContainsString('Three', $single);
        $html = $this->view->renderString($render, ['rows' => array_slice($cards, 0, 2), 'field' => $field]);
        self::assertMatchesRegularExpression('/Three.*One.*Two/s', $html);
        self::assertSame(3, substr_count($html, 'class="item--services"'));
    }

    public function testSameEntryCanDelegateToAnotherTheme(): void
    {
        $entry = $this->entry('samplePage', 'home');
        $entry->setFieldValue('heading', 'Delegated');
        $html = $this->view->renderString('{{ weave.theme("forest").view(entry) }}', compact('entry'));
        self::assertStringContainsString('Delegated', $html);
    }

    public function testDelegationBackToTheOriginalThemeIsStillACycle(): void
    {
        $entry = $this->entry('samplePage', 'home');
        $this->assertCycle('{{ weave.view(entry, "relay") }}', compact('entry'), 'entry--home--relay');
    }

    public function testLocalizedEntryKeepsHostThemeAndHasItsOwnRenderIdentity(): void
    {
        $entry = Entry::find()->section('home')->site('default')->status(null)->one();
        self::assertInstanceOf(Entry::class, $entry);
        $template = '{{ weave.theme("forest").view(entry, "localized") }}';
        $html = $this->view->renderString($template, compact('entry'));
        self::assertStringContainsString('default:/themes/forest/logo.svg', $html);
        self::assertStringContainsString('secondary:/themes/forest/logo.svg', $html);
        self::assertStringContainsString('de-CH', $html);
        self::assertStringContainsString('en-US', $html);
    }

    public function testDraftAndCanonicalEntryKeepTheirOwnContent(): void
    {
        $page = Entry::find()->section('home')->status(null)->one();
        self::assertInstanceOf(Entry::class, $page);
        $page->setFieldValue('heading', 'Published heading');
        self::assertTrue($this->app->getElements()->saveElement($page));
        $draft = $this->app->getDrafts()->createDraft($page, null, 'Preview');
        self::assertInstanceOf(Entry::class, $draft);
        $draft->setFieldValue('heading', 'Draft heading');
        self::assertTrue($this->app->getElements()->saveElement($draft));
        $html = $this->view->renderString('{{ weave.view([draft, page]) }}', compact('draft', 'page'));
        self::assertMatchesRegularExpression('/Draft heading.*Published heading/s', $html);
        self::assertSame(2, substr_count($html, 'class="entry--home"'));
    }

    public function testTrueCycleFailsAndStackUnwindsForSiblings(): void
    {
        $entry = $this->entry('samplePage', 'home');
        $this->assertCycle('{{ weave.theme("forest").view(entry, "cycle") }}', compact('entry'), 'entry--home--cycle');
        $html = $this->view->renderString('{{ weave.view([entry, entry]) }}', compact('entry'));
        self::assertSame(2, substr_count($html, 'entry--home'));
    }

    public function testFieldRecursion(): void
    {
        $entry = $this->entry('samplePage', 'home');
        $entry->setFieldValue('heading', 'Headline');
        $this->assertCycle('{{ weave.theme("forest").field(entry, "heading") }}', compact('entry'), 'field--heading');
        $html = $this->view->renderString('{{ weave.field(entry, "heading") }}', compact('entry'));
        self::assertStringContainsString('Headline', $html);
    }

    public function testCollectionAcceptsSinglePassInputAndEmptySubsets(): void
    {
        [$cards, $field] = $this->services();
        $rows = (static function () use ($cards) {
            yield from $cards;
        })();
        $template = '{{ weave.items(rows, field) }}';
        $html = $this->view->renderString($template, compact('rows', 'field'));
        self::assertMatchesRegularExpression('/One.*Two.*Three/s', $html);
        self::assertSame('', $this->view->renderString($template, ['rows' => [], 'field' => $field]));
        self::assertSame($html, $this->view->renderString($template, ['rows' => $cards, 'field' => $field]));
    }

    /** @param list<int> $indices */
    #[TestWith([[1, 2], '/Two.*Three.*One.*Two/s'])]
    #[TestWith([[1, 0], '/Two.*One.*One.*Two/s'])]
    #[TestWith([[0], '/One.*One.*Two/s'])]
    #[TestWith([[0, 1, 1], '/One.*Two.*Two.*One.*Two/s'])]
    public function testNestedCollectionKeepsOrderAndMultiplicity(array $indices, string $expected): void
    {
        [$cards, $field] = $this->services();
        $nested = array_map(static fn(int $index): Entry => $cards[$index], $indices);
        $this->view->on(
            View::EVENT_BEFORE_RENDER_TEMPLATE,
            static function (TemplateEvent $event) use (&$nested): void {
                if (str_contains($event->template, 'items/items--services--nested')) {
                    $event->variables['nested'] = $nested;
                    $nested = [];
                }
            }
        );
        $template = '{{ weave.theme("forest").items(rows, field, "nested") }}';
        $html = $this->view->renderString($template, ['rows' => array_slice($cards, 0, 2), 'field' => $field]);
        self::assertMatchesRegularExpression($expected, $html);
    }

    public function testCollectionCycleWithReloadedMembers(): void
    {
        $page = Entry::find()->section('showcase')->status(null)->one();
        self::assertInstanceOf(Entry::class, $page);
        $page->setFieldValue('blocks', ['new1' => ['type' => 'serviceGrid', 'fields' => [
            'services' => ['new1' => ['type' => 'service', 'fields' => ['cardTitle' => 'Saved']]],
        ]]]);
        self::assertTrue($this->app->getElements()->saveElement($page), implode(', ', $page->getFirstErrors()));
        $grid = Entry::find()->type('serviceGrid')->status(null)->one();
        self::assertInstanceOf(Entry::class, $grid);
        $field = $grid->getFieldLayout()?->getFieldByHandle('services');
        self::assertNotNull($field);
        $rows = $grid->getFieldValue('services')->all();
        self::assertCount(1, $rows);
        $reloaded = Entry::find()->id($rows[0]->id)->status(null)->all();
        self::assertCount(1, $reloaded);
        self::assertNotSame($rows[0], $reloaded[0]);
        $this->view->on(
            View::EVENT_BEFORE_RENDER_TEMPLATE,
            static function (TemplateEvent $event) use ($reloaded): void {
                if (str_contains($event->template, 'items/items--services--cycle')) {
                    $event->variables['reloaded'] = $reloaded;
                    $event->variables['field'] = clone $event->variables['field'];
                }
            }
        );
        $template = '{{ weave.theme("forest").items(rows, field, "cycle") }}';
        $this->assertCycle($template, compact('rows', 'field'), 'items--services--cycle');
    }

    public function testExplicitTabsUseCallerOrderAndKeepTheDefaultScopeLocal(): void
    {
        $entry = $this->entry('samplePage', 'home');
        $entry->setFieldValues(['introText' => 'Introduction', 'editorNote' => 'Note']);
        $twig = '{{ weave.fields(entry, {tabs: ["Internal", "Content"]}) }}';
        $html = $this->view->renderString($twig, compact('entry'));
        self::assertMatchesRegularExpression('/Note.*Introduction/s', $html);
        $default = $this->view->renderString('{{ weave.fields(entry) }}', compact('entry'));
        self::assertStringContainsString('Introduction', $default);
        self::assertStringNotContainsString('Note', $default);
    }

    public function testUnknownSecondTabFailsBeforeAnyFieldIsRendered(): void
    {
        $entry = $this->entry('samplePage', 'home');
        $entry->setFieldValue('introText', 'Never rendered');
        $this->view->on(View::EVENT_BEFORE_RENDER_TEMPLATE, static function (TemplateEvent $event): void {
            self::fail('Rendered a template before validating all tabs: ' . $event->template);
        });
        $this->expectException(RuntimeError::class);
        $this->expectExceptionMessage('Unknown field layout tab: Typo');
        $this->view->renderString('{{ weave.fields(entry, {tabs: ["Content", "Typo"]}) }}', compact('entry'));
    }

    public function testEditorVisibilityAndExplicitPublicationSelectionAreIndependent(): void
    {
        $entry = $this->entry('samplePage', 'home');
        $entry->setFieldValues(['introText' => 'Stored', 'editorNote' => 'Private']);
        $layout = $entry->getFieldLayout();
        self::assertNotNull($layout);
        foreach ($layout->getCustomFieldElements() as $item) {
            if ($item->getField()->handle === 'introText') {
                $item->on(
                    $item::EVENT_DEFINE_SHOW_IN_FORM,
                    static function (DefineShowFieldLayoutComponentInFormEvent $event): void {
                        $event->showInForm = false;
                    }
                );
            }
        }
        self::assertNotContains('introText', array_column($layout->getVisibleCustomFields($entry), 'handle'));
        $html = $this->view->renderString('{{ weave.fields(entry) }}', compact('entry'));
        self::assertStringContainsString('Stored', $html);
        self::assertStringNotContainsString('Private', $html);
        $without = '{{ weave.fields(entry, {without: ["introText"]}) }}';
        self::assertSame('', trim($this->view->renderString($without, compact('entry'))));
    }

    #[TestWith([false])]
    #[TestWith([true])]
    public function testEmptyCardsLeaveNoItemWrapper(bool $mixed): void
    {
        [$cards, $field] = $this->services();
        $cards[0]->setFieldValue('cardTitle', '');
        $rows = array_slice($cards, 0, $mixed ? 2 : 1);
        $html = $this->view->renderString('{{ weave.items(rows, field) }}', compact('rows', 'field'));
        if (!$mixed) {
            self::assertSame('', $html);
            return;
        }
        self::assertStringContainsString('Two', $html);
        self::assertSame(1, substr_count($html, '<div class="item--services'));
    }

    public function testEmptyCardsSuppressTheIndividualItemAndEnclosingMatrixField(): void
    {
        [$cards, $field, $grid] = $this->services();
        $matrix = '{{ weave.field(grid, "services") }}';
        self::assertStringContainsString('field--services', $this->view->renderString($matrix, compact('grid')));
        foreach ($cards as $card) {
            $card->setFieldValue('cardTitle', '');
        }
        $single = '{{ weave.item(card, field) }}';
        self::assertSame('', $this->view->renderString($single, ['card' => $cards[0], 'field' => $field]));
        self::assertSame('', $this->view->renderString($matrix, compact('grid')));
    }

    public function testItemOverrideKeepsDecorativeMarkupAndDropsWhitespace(): void
    {
        [$cards, $field] = $this->services();
        $cards[0]->setFieldValue('cardTitle', '');
        $template = '{{ weave.items(cards, field, "decorative") }}';
        $html = $this->view->renderString($template, compact('cards', 'field'));
        self::assertSame(1, substr_count($html, '<div class="item--services'));
        self::assertSame(1, substr_count($html, 'class="item--services--decorative"'));
        self::assertStringContainsString('<span aria-hidden="true"></span>', $html);
    }
}
