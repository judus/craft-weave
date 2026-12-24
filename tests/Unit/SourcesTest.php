<?php

declare(strict_types=1);

namespace Maduser\Craft\Weave\Tests\Unit;

use InvalidArgumentException;
use Maduser\Craft\Weave\SourceLoader;
use Maduser\Craft\Weave\Sources;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use yii\base\InvalidConfigException;

final class SourcesTest extends TestCase
{
    private const BASE = __DIR__ . '/../fixtures';

    public function testDirectLibrariesFollowTheFullChainAndAreDeduplicated(): void
    {
        $sources = new Sources([
            'default' => ['uses' => ['news', 'studio']],
            'news' => ['extends' => 'forest'],
            'studio' => [],
            'forest' => ['extends' => 'default', 'uses' => ['studio']],
        ], self::BASE);
        self::assertSame(['forest', 'default', 'studio', 'news', 'weave'], $sources->order('forest'));
        self::assertSame(['default', 'news', 'studio', 'weave'], $sources->order('default'));
        $this->expectException(InvalidArgumentException::class);
        $sources->order('other');
    }

    public function testStockThemeHasAPrivateTemplateRootAndNoPublicUrl(): void
    {
        $sources = new Sources([], self::BASE);
        $root = dirname(__DIR__, 2) . '/themes/weave';
        self::assertSame($root, $sources->roots['weave']);
        self::assertSame("$root/twig", $sources->directories['weave']);
        self::assertFileExists("$root/frontend/css/main.css");
        $this->expectException(InvalidArgumentException::class);
        $sources->url('weave', 'css/main.css');
    }

    public function testImplicitDefaultAllowsBuiltInsBeforeTheFirstProjectOverride(): void
    {
        $loader = new SourceLoader(new Sources([], __DIR__));
        self::assertFalse($loader->exists('@weave/default/blocks/block.twig'));
        self::assertTrue($loader->exists('@weave/weave/blocks/block.twig'));
        $this->expectException(InvalidConfigException::class);
        new Sources(['default' => []], __DIR__);
    }

    public function testPrivateLoaderRestrictsLookupToRegisteredTemplates(): void
    {
        $sources = new Sources([], self::BASE);
        $loader = new SourceLoader($sources);
        self::assertTrue($loader->exists('@weave/default/layout.twig'));
        self::assertFalse($loader->exists('layout'));
        self::assertFalse($loader->exists('@weave/weave/fields/types/unregistered.twig'));
        self::assertFalse($loader->exists('@weave/forest/layout.twig'));
        self::assertFalse($loader->exists('@weave/default/../../forest/twig/layout.twig'));
        $this->expectException(InvalidArgumentException::class);
        $sources->url('default', '../private');
    }

    /** @return iterable<string, array{array<string, mixed>, string}> */
    public static function invalidSources(): iterable
    {
        yield 'reserved' => [['weave' => []], 'reserved'];
        yield 'invalid handle' => [['../outside' => []], 'Invalid'];
        yield 'missing directory' => [['unknown' => []], 'Missing Twig directory'];
        yield 'routed Craft templates only' => [
            ['default' => ['path' => __DIR__ . '/../craft']],
            'Missing Twig directory',
        ];
        yield 'missing default' => [['studio' => []], 'Unknown default'];
        yield 'bad option' => [['default' => ['extend' => 'news']], 'Invalid options'];
        yield 'bad URL' => [['default' => ['publicUrl' => 'javascript:alert(1)']], 'Invalid publicUrl'];
        yield 'bad parent' => [['default' => ['extends' => 'news']], 'Unknown parent'];
        yield 'bad library' => [['default' => ['uses' => ['news']]], 'Invalid library'];
        yield 'duplicate' => [[
            'default' => [],
            'duplicate' => ['path' => self::BASE . '/themes/default'],
        ], 'Duplicate'];
        yield 'cycle' => [[
            'default' => ['extends' => 'forest'],
            'forest' => ['extends' => 'default'],
        ], 'default -> forest -> default'];
    }

    /** @param array<string, mixed> $config */
    #[DataProvider('invalidSources')]
    public function testInvalidConfigurationIsRejectedBeforeRendering(array $config, string $reason): void
    {
        $this->expectException(InvalidConfigException::class);
        $this->expectExceptionMessage($reason);
        new Sources($config, self::BASE);
    }
}
