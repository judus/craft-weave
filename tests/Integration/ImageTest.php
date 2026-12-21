<?php

declare(strict_types=1);

namespace Maduser\Craft\Weave\Tests\Integration;

use craft\elements\Asset;
use Maduser\Craft\Weave\ImagePreset;
use Maduser\Craft\Weave\ImagePresets;
use Maduser\Craft\Weave\Sources;
use Maduser\Craft\Weave\Tests\Support\CraftTestCase;
use PHPUnit\Framework\Attributes\TestWith;
use Twig\Error\RuntimeError;
use yii\base\InvalidConfigException;

final class ImageTest extends CraftTestCase
{
    private function raster(): Asset
    {
        $volume = $this->app->getVolumes()->getVolumeByHandle('artwork');
        self::assertNotNull($volume);
        self::assertNotNull($volume->id);
        $folder = $this->app->getAssets()->getRootFolderByVolumeId($volume->id);
        self::assertNotNull($folder);
        $path = $this->app->getPath()->getTempPath() . '/sample.png';
        $pixels = imagecreatetruecolor(800, 400);
        self::assertNotFalse($pixels);
        self::assertTrue(imagepng($pixels, $path));
        $asset = new Asset([
            'volumeId' => $volume->id,
            'newFolderId' => $folder->id,
            'tempFilePath' => $path,
            'filename' => 'sample.png',
            'scenario' => Asset::SCENARIO_CREATE,
            'alt' => 'Trees & "water"',
        ]);
        self::assertTrue($this->app->getElements()->saveElement($asset), implode(', ', $asset->getFirstErrors()));
        return $asset;
    }

    public function testArtDirectionAndDensityStayIndependent(): void
    {
        $asset = $this->raster();
        $twig = '{{ weave.image(asset, "sample")|json_encode|raw }}';
        $html = $this->view->renderString($twig, compact('asset'));
        $data = json_decode($html, true, flags: JSON_THROW_ON_ERROR);
        $sources = $data['sources'];
        self::assertSame(
            ['image/webp', 'image/jpeg', 'image/webp', 'image/jpeg', 'image/webp'],
            array_column($sources, 'type')
        );
        self::assertSame(
            ['(min-width: 960px)', '(min-width: 960px)', '(min-width: 600px)', '(min-width: 600px)'],
            array_column($sources, 'media')
        );
        self::assertSame([320, 320, 200, 200, 120], array_column($sources, 'width'));
        self::assertSame([160, 160, 100, 100, 90], array_column($sources, 'height'));
        self::assertStringNotContainsString('2x', $sources[0]['srcset']);
        self::assertStringContainsString('2x', $sources[2]['srcset']);
        self::assertStringContainsString('2x', $sources[4]['srcset']);
        self::assertSame(120, $data['attributes']['width']);
        self::assertSame(90, $data['attributes']['height']);
        self::assertStringContainsString('2x', $data['attributes']['srcset']);
        self::assertSame(
            $asset->getUrl(['width' => 120, 'height' => 90, 'format' => 'jpg']),
            $data['attributes']['src']
        );
        $markup = $this->view->renderString('{{ weave.view(asset, "responsive") }}', compact('asset'));
        self::assertSame(5, substr_count($markup, '<source '));
        self::assertStringContainsString('<picture>', $markup);
        self::assertStringContainsString('class="asset--image--responsive"', $markup);
        self::assertStringContainsString('alt="Trees &amp; &quot;water&quot;"', $markup);
    }

    public function testActiveChildReplacesWholePresetWhileInheritingTheTemplate(): void
    {
        $asset = $this->raster();
        $twig = <<<'TWIG'
            {% set child = weave.theme('forest') %}
            {{ child.view(asset, 'responsive') }}
            {{ child.image(asset, 'small').attributes.width }}
            TWIG;
        $html = trim($this->view->renderString($twig, compact('asset')));
        self::assertStringNotContainsString('<picture>', $html);
        self::assertStringNotContainsString('srcset=', $html);
        self::assertStringContainsString('width="200"', $html);
        self::assertStringContainsString('height="100"', $html);
        self::assertStringEndsWith('90', $html);
    }

    public function testExplicitOriginalAndNativeFormat(): void
    {
        $asset = $this->raster();
        $twig = <<<'TWIG'
            {{ weave.image(asset).attributes.src }}
            {{ weave.image(asset, "auto").attributes.width }}
            {{ weave.image(asset, "auto").sources[0].height }}
            TWIG;
        $html = trim($this->view->renderString($twig, compact('asset')));
        self::assertSame($asset->getUrl() . "\n120\n36", $html);
        $view = $this->view->renderString('{{ weave.view(asset, "sample") }}', compact('asset'));
        self::assertStringNotContainsString('<picture>', $view);
    }

    public function testOriginalIgnoresExistingTransformWithoutChangingCaller(): void
    {
        $asset = $this->raster();
        $original = $asset->getUrl();
        $asset->setTransform(['width' => 80]);
        $html = $this->view->renderString(
            '{{ weave.image(asset)|json_encode|raw }}',
            compact('asset')
        );
        $image = json_decode($html, true, flags: JSON_THROW_ON_ERROR);
        self::assertSame([], $image['sources']);
        self::assertSame($original, $image['attributes']['src']);
        self::assertSame(800, $image['attributes']['width']);
        self::assertSame(80, $asset->getWidth());
    }

    public function testFractionalDensitiesUseCraftSrcset(): void
    {
        $asset = $this->raster();
        $twig = '{{ weave.image(asset, "auto").attributes.srcset|raw }}';
        self::assertSame(
            $asset->getSrcset(['1x', '1.5x', '2x'], ['height' => 60]),
            $this->view->renderString($twig, compact('asset'))
        );
    }

    public function testDirectImageUseTracksNativeCacheDependencies(): void
    {
        $asset = $this->raster();
        $twig = '{% cache globally using key "direct" %}{{ stamp }}:'
            . '{{ weave.image(asset, "small").attributes.width }}{% endcache %}';
        $render = fn(int $stamp) => $this->view->renderString($twig, ['stamp' => $stamp, 'asset' => $asset]);
        self::assertSame('1:90', $render(1));
        self::assertSame('1:90', $render(2));
        $this->app->getElements()->invalidateCachesForElement($asset);
        self::assertSame('3:90', $render(3));
    }

    #[TestWith(['weave.image(asset, "nonesuch")', 'nonesuch'])]
    #[TestWith(['weave.image(asset, "bad/path")', 'bad/path'])]
    #[TestWith(['weave.image(asset, "sample")', 'vector.svg'])]
    public function testBadRequestsFailLoudly(string $expression, string $message): void
    {
        $asset = new Asset(['kind' => Asset::KIND_IMAGE, 'filename' => 'vector.svg']);
        $this->expectException(RuntimeError::class);
        $this->expectExceptionMessage($message);
        $this->view->renderString('{{ ' . $expression . ' }}', compact('asset'));
    }

    public function testInvalidChildNeverFallsThroughToValidParent(): void
    {
        $base = $this->app->getPath()->getTempPath();
        foreach (['child', 'parent', 'library'] as $name) {
            mkdir("$base/themes/$name/templates", 0700, true);
        }
        file_put_contents("$base/themes/child/images.php", "<?php return ['card' => ['transform' => ['width' => 0]]];");
        $valid = "<?php return ['card' => ['transform' => ['width' => 120]]];";
        file_put_contents("$base/themes/library/images.php", $valid);
        $sources = new Sources(['child' => ['extends' => 'parent'], 'parent' => ['uses' => ['library']],
            'library' => []], $base, 'child');
        $presets = new ImagePresets($sources);
        $card = $presets->resolve($sources->order('parent'), 'card');
        self::assertSame(120, $card->base['transform']['width']);
        $this->expectException(InvalidConfigException::class);
        $this->expectExceptionMessage('child/images.php.card.transform.width');
        $presets->resolve($sources->order('child'), 'card');
    }

    /** @param array<string, mixed> $data */
    #[TestWith([['formats' => []], 'formats'])]
    #[TestWith([['formats' => ['jpg', 'jpeg']], 'formats[1]'])]
    #[TestWith([['formats' => ['webp', 'made-up']], 'formats[1]'])]
    #[TestWith([['densities' => [1]], 'densities'])]
    #[TestWith([['transform' => ['width' => '120']], 'transform.width'])]
    #[TestWith([['transform' => ['width' => 10, 'format' => 'jpg']], 'transform.format'])]
    #[TestWith([['transform' => ['width' => 10, 'mode' => 'scale']], 'transform.mode'])]
    #[TestWith([['transform' => ['width' => 10, 'densities' => [1, 1]]], 'transform.densities[1]'])]
    #[TestWith([['sources' => ['print' => ['densities' => [2]]]], 'sources[print]'])]
    #[TestWith([['sources' => ['print' => ['height' => -1]]], 'sources[print].height'])]
    public function testInvalidPresetReportsSourceAndProperty(array $data, string $part): void
    {
        $this->expectException(InvalidConfigException::class);
        $this->expectExceptionMessage("studio/images.php.card.$part");
        new ImagePreset('studio/images.php.card', $data + ['transform' => ['width' => 200]]);
    }
}
