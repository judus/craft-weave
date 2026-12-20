<?php

declare(strict_types=1);

namespace Maduser\Craft\Weave\Tests\Integration;

use craft\elements\Asset;
use craft\elements\ElementCollection;
use craft\elements\Entry;
use craft\elements\db\AssetQuery;
use Maduser\Craft\Weave\Tests\Support\CraftTestCase;
use PHPUnit\Framework\Attributes\TestWith;

final class AssetsTest extends CraftTestCase
{
    private function image(string $name): Asset
    {
        $volume = $this->app->getVolumes()->getVolumeByHandle('artwork');
        self::assertNotNull($volume);
        self::assertNotNull($volume->id);
        $folder = $this->app->getAssets()->getRootFolderByVolumeId($volume->id);
        self::assertNotNull($folder);
        return new Asset([
            'volumeId' => $volume->id,
            'folderId' => $folder->id,
            'filename' => $name,
            'kind' => Asset::KIND_IMAGE,
            'width' => 200,
            'height' => 100,
            'alt' => 'Trees & "water"',
        ]);
    }

    private function story(): Entry
    {
        $page = $this->entry('showcasePage', 'showcase');
        $page->setFieldValue('blocks', ['new1' => ['type' => 'forestStory']]);
        $story = $page->getFieldValue('blocks')->one();
        self::assertInstanceOf(Entry::class, $story);
        return $story;
    }

    private function persistImage(): Asset
    {
        $asset = $this->image('stored.svg');
        $path = $this->app->getPath()->getTempPath() . '/stored.svg';
        file_put_contents($path, '<svg xmlns="http://www.w3.org/2000/svg" width="200" height="100"></svg>');
        $asset->tempFilePath = $path;
        $asset->newFolderId = $asset->folderId;
        $asset->setScenario(Asset::SCENARIO_CREATE);
        self::assertTrue($this->app->getElements()->saveElement($asset), implode(', ', $asset->getFirstErrors()));
        return $asset;
    }

    public function testAssetHelpersPreserveCardinalityAndNormalizeTheVariant(): void
    {
        $first = $this->image('first.svg');
        $second = $this->image('second.svg');
        $stream = (static function () use ($first) {
            yield $first;
            self::fail('The singular helper read beyond the first asset.');
        })();
        $single = $this->view->renderString('{{ weave.asset(stream, "coverImage") }}', compact('stream'));
        self::assertStringContainsString('asset--image--cover-image', $single);
        self::assertStringContainsString('/media/first.svg', $single);

        $gallery = $this->view->renderString('{{ weave.assets(rows, "coverImage") }}', ['rows' => [$first, $second]]);
        self::assertSame(2, substr_count($gallery, 'asset--image--cover-image'));
        self::assertMatchesRegularExpression('~first\.svg.*second\.svg~s', $gallery);
    }

    public function testAssetRecursion(): void
    {
        $asset = $this->image('cycle.svg');
        $template = '{{ weave.theme("forest").asset(asset, "cycle") }}';
        $this->assertCycle($template, compact('asset'), 'asset--image--cycle');
        $html = $this->view->renderString('{{ weave.asset(asset) }}', compact('asset'));
        self::assertStringContainsString('/media/cycle.svg', $html);
    }

    public function testCachedQueryDependsOnUnrelatedRowsButCollectionDoesNot(): void
    {
        $story = $this->story();
        $image = $this->image('memory.svg');
        $render = function (bool $cached) use ($story, $image): string {
            if ($cached) {
                // Characterize the old demo fixture. Craft may clone this query for its existence check.
                $value = Asset::find();
                $value->setCachedResult([$image]);
            } else {
                $value = new ElementCollection([$image]);
            }
            $story->setFieldValue('coverImage', $value);
            return trim($this->view->renderString('{{ weave.field(story, "coverImage") }}', compact('story')));
        };

        self::assertFalse(Asset::find()->exists());
        self::assertSame('', $render(true));
        $expected = $render(false);
        self::assertStringContainsString('class="asset--image--cover-image"', $expected);
        self::assertStringContainsString('alt="Trees &amp; &quot;water&quot;"', $expected);
        $this->persistImage();
        self::assertSame($expected, $render(true));
        self::assertSame($expected, $render(false));
    }

    public function testPersistedRelationRendersIdenticallyWithEagerLoading(): void
    {
        $image = $this->persistImage();
        $page = Entry::find()->section('showcase')->status(null)->one();
        self::assertInstanceOf(Entry::class, $page);
        $page->setFieldValue('blocks', [
            'new1' => ['type' => 'forestStory', 'fields' => ['coverImage' => [$image->id]]],
        ]);
        self::assertTrue($this->app->getElements()->saveElement($page), implode(', ', $page->getFirstErrors()));

        $query = Entry::find()->section('showcase')->status(null);
        $ordinary = $query->one();
        $loaded = $query->with(['blocks.coverImage'])->one();
        self::assertInstanceOf(Entry::class, $ordinary);
        self::assertInstanceOf(Entry::class, $loaded);
        $story = $ordinary->getFieldValue('blocks')->one();
        self::assertInstanceOf(Entry::class, $story);
        self::assertInstanceOf(AssetQuery::class, $story->getFieldValue('coverImage'));
        $rows = $loaded->getFieldValue('blocks');
        self::assertInstanceOf(ElementCollection::class, $rows);
        $loadedStory = $rows->first();
        self::assertInstanceOf(Entry::class, $loadedStory);
        self::assertInstanceOf(ElementCollection::class, $loadedStory->getFieldValue('coverImage'));
        $twig = '{{ weave.blocks(page.blocks) }}';
        $html = $this->view->renderString($twig, ['page' => $ordinary]);
        self::assertStringContainsString('/media/stored.svg', $html);
        self::assertSame($html, $this->view->renderString($twig, ['page' => $loaded]));
    }

    #[TestWith(['weave.asset(image, "badge")'])]
    #[TestWith(['weave.assets([image], "badge")'])]
    public function testNativeAssetCacheTracksImageEvenWithoutAttributeReads(string $call): void
    {
        $image = $this->persistImage();
        $template = '{% cache globally using key "image" %}{{ stamp }}{{ ' . $call . ' }}{% endcache %}';
        $render = fn(int $stamp) => trim($this->view->renderString($template, ['image' => $image, 'stamp' => $stamp]));
        self::assertSame('1asset--image--badge', $render(1));
        self::assertSame('1asset--image--badge', $render(2));
        $this->app->getElements()->invalidateCachesForElement($image);
        self::assertSame('3asset--image--badge', $render(3));
    }
}
