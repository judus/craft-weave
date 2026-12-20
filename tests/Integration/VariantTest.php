<?php

declare(strict_types=1);

namespace Maduser\Craft\Weave\Tests\Integration;

use craft\elements\Asset;
use craft\elements\db\AssetQuery;
use craft\fields\Matrix;
use Maduser\Craft\Weave\Tests\Support\CraftTestCase;
use PHPUnit\Framework\Attributes\TestWith;
use Twig\Error\RuntimeError;

final class VariantTest extends CraftTestCase
{
    private const CALLS = [
        'view' => 'weave.view(input, variant)',
        'blocks' => 'weave.blocks(input, variant)',
        'items' => 'weave.items(input, field, variant)',
        'asset' => 'weave.asset(input, variant)',
        'assets' => 'weave.assets(input, variant)',
    ];

    private function render(string $call, mixed $input, ?string $variant): string
    {
        $field = new Matrix(['handle' => 'services']);
        return $this->view->renderString('{{ ' . $call . ' }}', compact('input', 'field', 'variant'));
    }

    private function assertRejected(string $call, mixed $input): void
    {
        try {
            $this->render($call, $input, 'bad/path');
            self::fail("$call accepted a path as a variant.");
        } catch (RuntimeError $error) {
            self::assertStringContainsString('bad/path', $error->getMessage(), $call);
            self::assertStringContainsString('variant', $error->getMessage(), $call);
        }
    }

    #[TestWith([null])]
    #[TestWith([[]])]
    public function testOptionalInputsProduceEmptyMarkup(mixed $input): void
    {
        foreach (self::CALLS as $call) {
            self::assertSame('', $this->render($call, $input, null), $call);
            self::assertSame('', $this->render($call, $input, 'shortView'), $call);
        }
    }

    #[TestWith(['view'])]
    #[TestWith(['blocks'])]
    #[TestWith(['items'])]
    #[TestWith(['asset'])]
    #[TestWith(['assets'])]
    public function testVariantErrorsAreIndependentOfContent(string $method): void
    {
        $call = self::CALLS[$method];
        $row = match ($method) {
            'asset', 'assets' => new Asset(['kind' => Asset::KIND_IMAGE]),
            default => $this->entry('samplePage', 'home'),
        };
        foreach ([null, [], [$row]] as $input) {
            $this->assertRejected($call, $input);
        }
    }

    public function testIndividualItemRejectsTheSameVariant(): void
    {
        $this->assertRejected('weave.item(input, field, variant)', $this->entry('samplePage', 'home'));
    }

    public function testInvalidVariantDoesNotStartAGenerator(): void
    {
        foreach (self::CALLS as $call) {
            $rows = (static function () use ($call) {
                yield from [];
                self::fail("$call started the iterable before validating the variant.");
            })();
            $this->assertRejected($call, $rows);
        }
    }

    public function testInvalidVariantDoesNotFetchTheFirstAsset(): void
    {
        $query = $this->createMock(AssetQuery::class);
        $query->expects(self::never())->method('one');
        $this->assertRejected(self::CALLS['asset'], $query);
    }

    public function testCollectionAndItemsShareANormalizedVariant(): void
    {
        $entry = $this->entry('samplePage', 'home');
        $entry->setFieldValue('heading', 'Morning');
        $html = $this->render(self::CALLS['items'], [$entry, $entry], 'firstChoice');
        self::assertStringContainsString('class="items--services--first-choice"', $html);
        self::assertSame(2, substr_count($html, 'class="item--services--first-choice"'));
        $single = $this->render('weave.item(input, field, variant)', $entry, 'firstChoice');
        self::assertStringContainsString('class="item--services--first-choice"', $single);
    }
}
