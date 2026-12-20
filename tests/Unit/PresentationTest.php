<?php

declare(strict_types=1);

namespace Maduser\Craft\Weave\Tests\Unit;

use InvalidArgumentException;
use Maduser\Craft\Weave\Presentation;
use Maduser\Craft\Weave\PresentationName;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

final class PresentationTest extends TestCase
{
    public function testNamesSurviveGenericFallback(): void
    {
        $block = Presentation::block('contentColumns', PresentationName::variant('twoUp'));
        self::assertSame('block--content-columns--two-up', $block->className);
        self::assertSame([
            'blocks/block--content-columns--two-up',
            'blocks/block--content-columns',
            'blocks/block',
        ], $block->candidates);

        $asset = Presentation::view('assets', 'asset', 'image', PresentationName::variant('coverImage'));
        self::assertSame('asset--image--cover-image', $asset->className);
        self::assertSame(
            ['assets/asset--image--cover-image', 'assets/asset--image', 'assets/asset'],
            $asset->candidates
        );
        self::assertSame('item--service-links', Presentation::item('serviceLinks')->className);
    }

    public function testWrapperAndItemHaveIndependentResolutionChains(): void
    {
        $list = Presentation::collection('serviceLinks', PresentationName::variant('firstRow'));
        self::assertSame('service-links', $list->name);
        self::assertSame('first-row', $list->variant);
        self::assertSame('items--service-links--first-row', $list->className);
        self::assertSame([
            'items/items--service-links--first-row',
            'items/items--service-links',
            'items/items',
        ], $list->candidates);
        self::assertSame([
            'items/item--service-links--first-row',
            'items/item--service-links',
            'items/item',
        ], Presentation::item('serviceLinks', PresentationName::variant('firstRow'))->candidates);
        self::assertSame(
            ['items/items--service-links', 'items/items'],
            Presentation::collection('serviceLinks')->candidates
        );
    }

    public function testNamedViewsKeepTheirIdentityOnFallback(): void
    {
        $card = Presentation::view('entries', 'entry', 'employee', PresentationName::variant('card'));
        self::assertSame(
            ['entries/entry--employee--card', 'entries/entry--employee', 'entries/entry'],
            $card->candidates
        );
        self::assertSame(
            ['entries/entry--employee', 'entries/entry'],
            Presentation::view('entries', 'entry', 'employee', null)->candidates
        );
    }

    public function testMatrixSpecificity(): void
    {
        self::assertSame([
            'fields/field--matrix--blocks',
            'fields/field--blocks',
            'fields/types/matrix',
            'fields/field',
        ], Presentation::field('Matrix', 'blocks')->candidates);
    }

    #[TestWith(['../other'])]
    #[TestWith([''])]
    #[TestWith([' '])]
    #[TestWith(['___'])]
    #[TestWith(['bad--name'])]
    #[TestWith(['name.twig'])]
    public function testInvalidVariantNamesAreRejected(string $input): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('variant');
        PresentationName::variant($input);
    }

    public function testOnlyNullOmitsTheVariant(): void
    {
        self::assertNull(PresentationName::variant(null));
        self::assertSame('0', PresentationName::variant('0')?->value);
        self::assertSame('cover-image', PresentationName::variant('cover_image')?->value);
    }
}
