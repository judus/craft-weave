<?php

declare(strict_types=1);

namespace Maduser\Craft\Weave\Tests\Integration;

use craft\base\FieldInterface;
use craft\elements\db\EntryQuery;
use craft\elements\ElementCollection;
use craft\elements\Entry;
use Maduser\Craft\Weave\Tests\Support\CraftTestCase;
use PHPUnit\Framework\Attributes\TestWith;
use Twig\Error\RuntimeError;

final class CacheTest extends CraftTestCase
{
    private function page(string $section): Entry
    {
        $page = Entry::find()->section($section)->status(null)->one();
        self::assertInstanceOf(Entry::class, $page);
        return $page;
    }

    private function save(Entry $entry): void
    {
        self::assertTrue($this->app->getElements()->saveElement($entry), implode(', ', $entry->getFirstErrors()));
    }

    /** @return array{Entry, FieldInterface, list<Entry>} */
    private function grid(): array
    {
        $page = $this->page('showcase');
        $page->setFieldValue('blocks', ['new1' => ['type' => 'serviceGrid', 'fields' => [
            'gridHeading' => 'Menu',
            'services' => [
                'new1' => ['type' => 'service', 'fields' => ['cardTitle' => 'A']],
                'new2' => ['type' => 'service', 'fields' => ['cardTitle' => 'B']],
                'new3' => ['type' => 'service', 'fields' => ['cardTitle' => 'C']],
            ],
        ]]]);
        $this->save($page);
        $grid = $this->page('showcase')->getFieldValue('blocks')->one();
        self::assertInstanceOf(Entry::class, $grid);
        $field = $grid->getFieldLayout()?->getFieldByHandle('services');
        self::assertNotNull($field);
        $cards = $grid->getFieldValue('services')->all();
        self::assertCount(3, $cards);
        return [$grid, $field, $cards];
    }

    /** @param list<Entry> $cards */
    private function reverseCards(Entry $grid, array $cards): void
    {
        $services = $grid->getFieldValue('services');
        self::assertInstanceOf(EntryQuery::class, $services);
        $ids = array_reverse(array_column($cards, 'id'));
        $this->app->getElements()->reorderNestedElements($grid, $services, $ids, 0);
    }

    /** @param array<string, mixed> $data */
    private function text(string $twig, array $data): string
    {
        return (string)preg_replace('/\s+/', '', strip_tags($this->view->renderString($twig, $data)));
    }

    #[TestWith(['weave.field(page, "heading")'])]
    #[TestWith(['weave.fields(page)'])]
    public function testEmptyFieldsBecomeVisibleAfterSave(string $call): void
    {
        $twig = '{% cache globally using key "fields" %}{{ stamp }}{{ ' . $call . ' }}{% endcache %}';
        $page = $this->page('home');
        $render = fn(int $stamp) => $this->text($twig, ['page' => $page, 'stamp' => $stamp]);
        self::assertSame('1', $render(1));
        self::assertSame('1', $render(2));
        $page->setFieldValue('heading', 'Published');
        $this->save($page);
        self::assertSame('3Published', $render(3));
        $page->setFieldValue('heading', '');
        $this->save($page);
        self::assertSame('4', $render(4));
    }

    #[TestWith(['weave.view(page, "badge")', 'entry--home--badge', 'page'])]
    #[TestWith(['weave.blocks(cards, "badge")', 'block--service--badge', 'card'])]
    #[TestWith(['weave.item(card, field, "badge")', 'item--services--badge', 'card'])]
    #[TestWith(['weave.items(cards, field, "badge")', 'item--services--badge', 'card'])]
    #[TestWith(['weave.items(page, "news", view: "badge")', 'entry--home--badge', 'page'])]
    #[TestWith(['weave.block(card, "badge")', 'block--service--badge', 'card'])]
    public function testOverrideWithoutAttributeReadsTracksItsSubject(string $call, string $class, string $key): void
    {
        [, $field, $cards] = $this->grid();
        $card = $cards[1];
        $page = $this->page('home');
        $data = compact('cards', 'card', 'field', 'page');
        $twig = '{% cache globally using key "badge" %}{{ stamp }}{{ ' . $call . ' }}{% endcache %}';
        $render = fn(int $stamp) => $this->text($twig, $data + compact('stamp'));
        $first = $render(1);
        self::assertStringContainsString($class, $first);
        self::assertSame($first, $render(2));
        $subject = $data[$key];
        self::assertInstanceOf(Entry::class, $subject);
        $this->app->getElements()->invalidateCachesForElement($subject);
        self::assertStringStartsWith('3', $render(3));
    }

    public function testRelatedTitlesAreEscapedAndInvalidateEagerLoadedFragments(): void
    {
        $home = $this->page('home');
        $home->setFieldValue('heading', 'Internal body');
        $this->save($home);
        $page = $this->page('showcase');
        $page->setFieldValue('relatedPages', [$home->id]);
        $this->save($page);
        $render = function (int $stamp): string {
            $page = Entry::find()->section('showcase')->status(null)->with(['relatedPages'])->one();
            self::assertInstanceOf(Entry::class, $page);
            $related = $page->getFieldValue('relatedPages');
            self::assertInstanceOf(ElementCollection::class, $related);
            $entry = $related->first();
            self::assertInstanceOf(Entry::class, $entry);
            // This Single has a fixed title format. Exercise escaping on the loaded element.
            $entry->title = "Title & $stamp";
            return $this->view->renderString(
                '{% cache globally using key "titles" %}{{ stamp }}'
                . '{{ weave.field(page, "relatedPages") }}{% endcache %}',
                compact('page', 'stamp')
            );
        };
        $first = $render(1);
        self::assertStringContainsString('Title &amp; 1', $first);
        self::assertStringNotContainsString('Internal body', $first);
        self::assertSame($first, $render(2));
        $this->app->getElements()->invalidateCachesForElement($home);
        self::assertStringContainsString('Title &amp; 3', $render(3));
    }

    #[TestWith(['weave.view(related)'])]
    #[TestWith(['weave.items(related, "pages", view: true)'])]
    public function testWarmChildPassesEagerLoadedDependenciesToAnotherParent(string $call): void
    {
        $home = $this->page('home');
        $home->setFieldValue('heading', 'Original');
        $this->save($home);
        $showcase = $this->page('showcase');
        $showcase->setFieldValue('relatedPages', [$home->id]);
        $this->save($showcase);
        $twig = <<<'TWIG'
            {% cache globally using key parentKey %}
                P{{ stamp }}
                {% cache globally using key "teasers" %}
                    T{{ stamp }}{{ CALL }}
                {% endcache %}
            {% endcache %}
            TWIG;
        $twig = str_replace('CALL', $call, $twig);
        $render = function (string $parentKey, int $stamp) use ($twig): string {
            $entry = Entry::find()->section('showcase')->status(null)->with(['relatedPages'])->one();
            self::assertInstanceOf(Entry::class, $entry);
            $related = $entry->getFieldValue('relatedPages');
            self::assertInstanceOf(ElementCollection::class, $related);
            return $this->text($twig, compact('related', 'parentKey', 'stamp'));
        };
        self::assertSame('P1T1Original', $render('one', 1));
        self::assertSame('P2T1Original', $render('two', 2));
        self::assertSame('P2T1Original', $render('two', 3));
        $home->setFieldValue('heading', 'Updated');
        $this->save($home);
        self::assertSame('P4T4Updated', $render('two', 4));
        self::assertSame('P5T4Updated', $render('one', 5));
    }

    public function testNestedCardsReuseSiblingsAndSurviveReordering(): void
    {
        [$grid, $field, $cards] = $this->grid();
        $page = $this->page('showcase');
        $twig = <<<'TWIG'
            {% cache globally using key "page" %}
                {% do page.id %}P{{ stamp }}
                {% cache globally using key "grid" %}
                    G{{ stamp }}{{ weave.field(grid, 'gridHeading') }}
                    {% for card in cards %}
                        {% cache globally using key ("item-" ~ card.id) %}
                            C{{ stamp }}{{ weave.item(card, field) }}
                        {% endcache %}
                    {% endfor %}
                {% endcache %}
            {% endcache %}
            TWIG;
        $render = function (int $stamp) use ($twig, $page, $grid, $field): string {
            $cards = $grid->getFieldValue('services')->all();
            return $this->text($twig, compact('page', 'grid', 'field', 'cards', 'stamp'));
        };
        self::assertSame('P1G1MenuC1AC1BC1C', $render(1));
        self::assertSame('P1G1MenuC1AC1BC1C', $render(2));
        $cards[1]->setFieldValue('cardTitle', 'Updated');
        $this->save($cards[1]);
        self::assertSame('P3G3MenuC1AC3UpdatedC1C', $render(3));
        $elements = $this->app->getElements();
        $elements->invalidateCachesForElement($page);
        self::assertSame('P4G3MenuC1AC3UpdatedC1C', $render(4));
        $this->reverseCards($grid, $cards);
        self::assertSame('P5G5MenuC1CC3UpdatedC1A', $render(5));
        self::assertSame('P5G5MenuC1CC3UpdatedC1A', $render(6));
    }

    public function testKeyIsStableAcrossReloadsAndTracksNoDependencies(): void
    {
        $page = $this->page('home');
        $again = $this->page('home');
        $key = '{{ weave.cacheKey(page, "smallCard") }}';
        $elements = $this->app->getElements();
        $elements->startCollectingCacheInfo();
        try {
            $first = $this->view->renderString($key, compact('page'));
        } finally {
            [$dependency] = $elements->stopCollectingCacheInfo();
        }
        self::assertNull($dependency);
        self::assertStringStartsWith('weave:', $first);
        self::assertSame($first, $this->view->renderString($key, ['page' => $again]));
        $normalized = '{{ weave.cacheKey(page, "small-card") }}';
        self::assertSame($first, $this->view->renderString($normalized, compact('page')));
        $page->setFieldValue('heading', 'Changed');
        $this->save($page);
        self::assertSame($first, $this->view->renderString($key, compact('page')));
    }

    public function testKeySeparatesThemesSitesSubjectsVariantsAndScopes(): void
    {
        $page = $this->page('home');
        $other = $this->page('showcase');
        $local = Entry::find()->id($page->id)->site('secondary')->status(null)->one();
        self::assertInstanceOf(Entry::class, $local);
        $keys = [
            'weave.cacheKey(page)',
            'weave.theme("forest").cacheKey(page)',
            'weave.cacheKey(other)',
            'weave.cacheKey(local)',
            'weave.cacheKey(page, "teaser")',
            'weave.cacheKey(page, "teaser", "item--services")',
            'weave.cacheKey(page, "teaser", "item--related")',
        ];
        $values = [];
        foreach ($keys as $key) {
            $values[] = $this->view->renderString('{{ ' . $key . ' }}', compact('page', 'other', 'local'));
        }
        self::assertSame($values, array_unique($values));
    }

    #[TestWith(['weave.cacheKey(newEntry)', 'saved'])]
    #[TestWith(['weave.cacheKey(page, 12)', 'variant must be a string or null'])]
    #[TestWith(['weave.cacheKey(page, "bad/path")', 'variant'])]
    #[TestWith(['weave.cacheKey(page, null, "  ")', 'scope'])]
    public function testInvalidCacheKeysFailBeforeLookup(string $call, string $message): void
    {
        $page = $this->page('home');
        $newEntry = $this->entry('samplePage', 'home');
        $this->expectException(RuntimeError::class);
        $this->expectExceptionMessage($message);
        $this->view->renderString('{{ ' . $call . ' }}', compact('page', 'newEntry'));
    }

    public function testHelperKeyWorksWithNativeTagsAndDoesNotInvalidateUnrelatedEntries(): void
    {
        $page = $this->page('home');
        $other = $this->page('showcase');
        $twig = <<<'TWIG'
            {% cache globally using key weave.cacheKey(page) %}
                {{ stamp }}{{ weave.view(page) }}
            {% endcache %}
            TWIG;
        $render = fn(int $stamp) => $this->text($twig, ['page' => $page, 'stamp' => $stamp]);
        self::assertSame('1', $render(1));
        $this->app->getElements()->invalidateCachesForElement($other);
        self::assertSame('1', $render(2));
        $page->setFieldValue('heading', 'New');
        $this->save($page);
        self::assertSame('3New', $render(3));
    }

    public function testInitiallyEmptyQueryRetainsCraftMembershipTracking(): void
    {
        $twig = <<<'TWIG'
            {% cache globally using key "service-blocks" %}
                {{ stamp }}{{ weave.blocks(query, "badge") }}
            {% endcache %}
            TWIG;
        $render = function (int $stamp) use ($twig): string {
            $query = Entry::find()->type('service')->status(null);
            return $this->text($twig, compact('stamp', 'query'));
        };
        self::assertSame('1', $render(1));
        self::assertSame('1', $render(2));
        $this->grid();
        self::assertSame('3' . str_repeat('block--service--badge', 3), $render(3));
    }

    public function testEagerLoadedMatrixOrderDependsOnItsOwner(): void
    {
        [$grid, , $cards] = $this->grid();
        $twig = <<<'TWIG'
            {% cache globally using key "menu" %}
                {{ stamp }}{{ weave.field(owner, 'services') }}
            {% endcache %}
            TWIG;
        $render = function (int $stamp) use ($twig, $grid): string {
            $owner = Entry::find()->id($grid->id)->status(null)->with(['services'])->one();
            self::assertInstanceOf(Entry::class, $owner);
            self::assertInstanceOf(ElementCollection::class, $owner->getFieldValue('services'));
            return $this->text($twig, compact('owner', 'stamp'));
        };
        self::assertSame('1ABC', $render(1));
        self::assertSame('1ABC', $render(2));
        $this->reverseCards($grid, $cards);
        self::assertSame('3CBA', $render(3));
    }

    public function testScheduledExpiryOfPreloadedEntryLimitsFragmentLifetime(): void
    {
        $page = $this->page('home');
        $page->expiryDate = new \DateTime('+10 minutes');
        $elements = $this->app->getElements();
        $elements->startCollectingCacheInfo();
        try {
            $this->view->renderString('{{ weave.view(page, "badge") }}', compact('page'));
        } finally {
            [, $duration] = $elements->stopCollectingCacheInfo();
        }
        self::assertNotNull($duration);
        self::assertGreaterThan(0, $duration);
        self::assertLessThanOrEqual(600, $duration);
    }
}
