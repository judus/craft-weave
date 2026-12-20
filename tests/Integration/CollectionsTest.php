<?php

declare(strict_types=1);

namespace Maduser\Craft\Weave\Tests\Integration;

use craft\elements\Asset;
use craft\elements\User;
use craft\fields\Matrix;
use Maduser\Craft\Weave\Tests\Support\CraftTestCase;
use PHPUnit\Framework\Attributes\TestWith;
use Twig\Error\RuntimeError;

final class CollectionsTest extends CraftTestCase
{
    public function testNamedBespokeItemAndWrapperKeepRequestedClass(): void
    {
        $page = $this->entry('samplePage', 'home');
        $image = new Asset(['kind' => Asset::KIND_IMAGE]);
        $rows = [$page, $image];
        $result = $this->view->renderString(
            '{{ weave.items(rows, "pressKit", "sideBar") }}',
            compact('rows')
        );
        self::assertStringContainsString('class="items--press-kit--side-bar"', $result);
        self::assertSame(2, substr_count($result, 'item--press-kit--side-bar'));
        self::assertMatchesRegularExpression('/page.*image/s', $result);
        $single = $this->view->renderString('{{ weave.item(image, "pressKit") }}', compact('image'));
        self::assertSame('item--press-kit:image', trim($single));
    }

    public function testMixedNativeStreamIsConsumedOnceInOrderWithIndependentVariant(): void
    {
        $page = $this->entry('samplePage', 'home');
        $image = new Asset(['kind' => Asset::KIND_IMAGE]);
        $rows = (static function () use ($image, $page) {
            yield $page;
            yield $image;
            yield $page;
        })();
        $result = $this->view->renderString(
            '{{ weave.items(rows, "pressKit", "sideBar", view: "badge") }}',
            compact('rows')
        );
        self::assertStringContainsString('items--press-kit--side-bar', $result);
        self::assertMatchesRegularExpression(
            '/entry--home--badge\s*asset--image--badge\s*entry--home--badge/',
            $result
        );
        self::assertStringNotContainsString('item--press-kit', $result);
        self::assertSame(
            'entry--home--badge asset--image--badge',
            trim((string)preg_replace('/\s+/', ' ', $this->view->renderString(
                '{{ weave.view([page, image], "badge") }}',
                compact('page', 'image')
            )))
        );
    }

    public function testDefaultNativeMemberViewDoesNotInheritWrapperVariant(): void
    {
        $page = $this->entry('samplePage', 'home');
        $page->setFieldValue('heading', 'News');
        $result = $this->view->renderString(
            '{{ weave.items(page, "pressKit", "badge", view: true) }}',
            compact('page')
        );
        self::assertStringContainsString('items--press-kit--badge', $result);
        self::assertStringContainsString('class="entry--home"', $result);
        self::assertStringContainsString('News', $result);
        self::assertStringNotContainsString('entry--home--badge', $result);
    }

    public function testEntryVariantAndSingularBlockUseDifferentBaseIdentities(): void
    {
        $page = $this->entry('samplePage', 'home');
        $result = $this->view->renderString(
            '{{ weave.view(page, "notPresent") }}{{ weave.block(page, "notPresent") }}',
            compact('page')
        );
        self::assertStringContainsString('class="entry--home--not-present"', $result);
        self::assertStringContainsString('class="block--sample-page--not-present"', $result);
    }

    #[TestWith(['weave.item(page, "news")'])]
    #[TestWith(['weave.items(page, "news", "sidebar")'])]
    #[TestWith(['weave.items(image, field)'])]
    public function testNoImplicitGenericCardForNamedOrNonEntryItems(string $call): void
    {
        $page = $this->entry('samplePage', 'home');
        $image = new Asset(['kind' => Asset::KIND_IMAGE]);
        $field = new Matrix(['handle' => 'news']);
        $this->expectException(RuntimeError::class);
        $this->expectExceptionMessage('items/item--news.twig');
        $this->view->renderString('{{ ' . $call . ' }}', compact('page', 'image', 'field'));
    }

    #[TestWith(['weave.items(rows, "pressKit", view: "bad/path")'])]
    #[TestWith(['weave.items(rows, "pressKit", view: 1)'])]
    #[TestWith(['weave.items(rows, "pressKit", view: null)'])]
    #[TestWith(['weave.items(rows, "bad/path")'])]
    public function testInvalidOptionsAreRejectedBeforeIteration(string $call): void
    {
        $rows = (static function () {
            yield from [];
            self::fail('Stream touched before validation');
        })();
        $this->expectException(RuntimeError::class);
        $this->expectExceptionMessage('Weave');
        $this->view->renderString('{{ ' . $call . ' }}', compact('rows'));
    }

    public function testUnsupportedMembersAndEmptyViewsDoNotCreateEmptyWrappers(): void
    {
        $user = new User(['email' => 'secret@example.test']);
        $page = $this->entry('samplePage', 'home');
        self::assertSame('', $this->view->renderString(
            '{{ weave.items([user, page], "news", view: "blank") }}',
            compact('user', 'page')
        ));
    }
}
