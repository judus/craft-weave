<?php

declare(strict_types=1);

namespace Maduser\Craft\Weave\Tests\Unit;

use InvalidArgumentException;
use Maduser\Craft\Weave\FieldSelection;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class FieldSelectionTest extends TestCase
{
    private const TABS = ['Content' => ['heading', 'introText'], 'Internal' => ['editorNote']];

    public function testDefaultTabIsStrictEvenWithOneTab(): void
    {
        self::assertSame(['heading', 'introText'], FieldSelection::select(self::TABS, 'Content', []));
        $this->expectException(InvalidArgumentException::class);
        FieldSelection::select(['Internal' => ['editorNote']], 'Content', []);
    }

    public function testExplicitOrderAndSubtraction(): void
    {
        $options = ['only' => ['introText', 'editorNote', 'heading'], 'without' => ['editorNote']];
        self::assertSame(['introText', 'heading'], FieldSelection::select(self::TABS, 'Content', $options));
        self::assertSame([], FieldSelection::select(self::TABS, 'Content', ['only' => []]));
        self::assertSame(['editorNote'], FieldSelection::select(self::TABS, 'Content', ['tabs' => ['Internal']]));
    }

    public function testTabOrderThenLayoutOrderWithExplicitScope(): void
    {
        $tabs = self::TABS + ['Media' => ['cover', 'gallery']];
        $options = ['tabs' => ['Media', 'Content']];
        self::assertSame(
            ['cover', 'gallery', 'heading', 'introText'],
            FieldSelection::select($tabs, 'Content', $options)
        );
        self::assertSame(
            ['cover', 'heading'],
            FieldSelection::select($tabs, 'Content', $options + ['without' => ['gallery', 'introText']])
        );
        self::assertSame(
            ['introText', 'cover'],
            FieldSelection::select($tabs, 'Content', $options + ['only' => ['introText', 'cover']])
        );
        self::assertSame([], FieldSelection::select($tabs, 'Content', ['tabs' => []]));
        self::assertSame([], FieldSelection::select(['Content' => []], 'Content', []));
    }

    /** @return iterable<string, array{array<string, mixed>}> */
    public static function invalidOptions(): iterable
    {
        yield 'obsolete option' => [['tab' => 'Content']];
        yield 'missing tab' => [['tabs' => ['Content', 'Contnet']]];
        yield 'duplicate tab' => [['tabs' => ['Content', 'Content']]];
        yield 'null tabs' => [['tabs' => null]];
        yield 'string tabs' => [['tabs' => 'Content']];
        yield 'keyed tabs' => [['tabs' => ['a' => 'Content']]];
        yield 'invalid tab' => [['tabs' => [false]]];
        yield 'blank tab' => [['tabs' => ['  ']]];
        yield 'outside tab' => [['tabs' => ['Content'], 'only' => ['editorNote']]];
        yield 'excluded outside tab' => [['tabs' => ['Internal'], 'without' => ['heading']]];
        yield 'empty scope' => [['tabs' => [], 'only' => ['heading']]];
        yield 'missing handle' => [['only' => ['absent']]];
        yield 'missing exclusion' => [['without' => ['absent']]];
        yield 'duplicate' => [['only' => ['heading', 'heading']]];
        yield 'invalid handle' => [['only' => [true]]];
        yield 'null list' => [['only' => null]];
        yield 'unknown option' => [['onyl' => ['heading']]];
    }

    /** @param array<string, mixed> $options */
    #[DataProvider('invalidOptions')]
    public function testInvalidSelectionFails(array $options): void
    {
        $this->expectException(InvalidArgumentException::class);
        FieldSelection::select(self::TABS, 'Content', $options);
    }
}
