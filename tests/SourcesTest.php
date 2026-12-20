<?php

declare(strict_types=1);

namespace Maduser\Craft\Weave\Tests;

use craft\web\View;
use InvalidArgumentException;
use LogicException;
use Maduser\Craft\Weave\FieldRenderer;
use Maduser\Craft\Weave\FieldTypes;
use Maduser\Craft\Weave\Renderer;
use Maduser\Craft\Weave\RenderStack;
use Maduser\Craft\Weave\SourceLoader;
use Maduser\Craft\Weave\Sources;
use Maduser\Craft\Weave\Templates;
use Maduser\Craft\Weave\WeaveExtension;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Twig\Environment;
use yii\base\InvalidConfigException;

final class SourcesTest extends TestCase
{
    private const BASE = __DIR__ . '/fixtures';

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

    public function testSourceIdentityAndScopeSurviveParentBlocksIncludesAndTwigReuse(): void
    {
        $sources = new Sources([
            'default' => ['publicUrl' => 'https://static.example.test/base/'],
            'forest' => ['extends' => 'studio'],
            'studio' => ['extends' => 'default'],
            'news' => ['path' => self::BASE . '/themes/news'],
        ], self::BASE);
        $loader = new SourceLoader($sources);
        $templates = new Templates($this->createStub(View::class), $loader, false);
        $fields = new FieldRenderer($templates, 'Content', new FieldTypes());
        $renderer = new Renderer($templates, $fields, $sources, 'default');
        $twig = new Environment($loader, ['strict_variables' => true]);
        $twig->addExtension(new WeaveExtension($renderer));
        $forest = $renderer->theme('forest');
        $expected = 'https://static.example.test/base/base.css|/themes/forest/main.css'
            . '|/themes/news/news.css|/themes/studio/studio.css|/themes/forest/forest.css';
        for ($i = 0; $i < 2; $i++) {
            self::assertSame($expected, trim($twig->render($forest->template('layout'), ['weave' => $forest])));
            self::assertSame(
                'https://static.example.test/base/base.css|https://static.example.test/base/main.css',
                trim($twig->render($renderer->template('layout')))
            );
        }
        self::assertSame('/themes/news/logo.svg', $forest->sourceUrl('logo.svg', 'news'));
        $this->expectException(LogicException::class);
        $renderer->parentTemplate('_news/layout');
    }

    public function testImplicitDefaultAllowsBuiltInsBeforeTheFirstProjectOverride(): void
    {
        $loader = new SourceLoader(new Sources([], __DIR__));
        self::assertFalse($loader->exists('_default/blocks/block'));
        self::assertTrue($loader->exists('_weave/blocks/block'));
        $this->expectException(InvalidConfigException::class);
        new Sources(['default' => []], __DIR__);
    }

    public function testPrivateLoaderRestrictsLookupToRegisteredTemplates(): void
    {
        $sources = new Sources([], self::BASE);
        $loader = new SourceLoader($sources);
        self::assertTrue($loader->exists('_default/layout'));
        self::assertTrue($loader->exists('_default/layout.twig'));
        self::assertFalse($loader->exists('layout'));
        self::assertFalse($loader->exists('_weave/fields/types/entries'));
        self::assertFalse($loader->exists('_forest/layout'));
        self::assertFalse($loader->exists('_default/../../forest/templates/layout'));
        $this->expectException(InvalidArgumentException::class);
        $sources->url('default', '../private');
    }

    public function testCyclesThrowWithTraceAndUnwindAfterFailure(): void
    {
        $stack = new RenderStack();
        $subject = new \stdClass();
        $render = static fn(): string => 'ok';
        try {
            $stack->render($subject, 'entry--home', fn(): string =>
                $stack->render($subject, 'field--text', fn(): string =>
                    $stack->render($subject, 'entry--home', $render)));
            self::fail('Cycle was accepted.');
        } catch (LogicException $error) {
            self::assertMatchesRegularExpression('/entry--home.*field--text.*entry--home/', $error->getMessage());
        }
        self::assertSame('ok', $stack->render($subject, 'entry--home', $render));
    }

    /** @return iterable<string, array{array<string, mixed>, string}> */
    public static function invalidSources(): iterable
    {
        yield 'reserved' => [['weave' => []], 'reserved'];
        yield 'invalid handle' => [['../outside' => []], 'Invalid'];
        yield 'missing directory' => [['unknown' => []], 'Missing templates'];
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
