<?php

declare(strict_types=1);

namespace Maduser\Craft\Weave\Tests\Unit;

use Maduser\Craft\Weave\SiteLoader;
use Maduser\Craft\Weave\SourceLoader;
use Maduser\Craft\Weave\Sources;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use Twig\Error\LoaderError;
use Twig\Loader\ArrayLoader;

final class SiteLoaderTest extends TestCase
{
    #[TestWith(['@weave/default/layout'])]
    #[TestWith(['@weave/default/layout.svg'])]
    #[TestWith(['@weave/default/layout.twig.twig'])]
    #[TestWith(['@weave/default/missing.twig'])]
    #[TestWith(['@weave/unknown/layout.twig'])]
    #[TestWith(['@weave/default/../layout.twig'])]
    #[TestWith(['@weave/default//layout.twig'])]
    #[TestWith(['@weave/default/.twig'])]
    public function testReservedMissNeverReachesNativeLoader(string $name): void
    {
        $sources = new SourceLoader(new Sources([], __DIR__ . '/../fixtures'));
        $loader = new SiteLoader($sources, new ArrayLoader([$name => 'wrong file']));
        self::assertFalse($loader->exists($name));
        foreach (['getCacheKey', 'getSourceContext', 'isFresh'] as $method) {
            try {
                if ($method === 'isFresh') {
                    $loader->isFresh($name, time());
                } else {
                    $loader->$method($name);
                }
                self::fail("$method delegated $name to the native loader.");
            } catch (LoaderError $error) {
                self::assertStringContainsString($name, $error->getMessage());
            }
        }
    }

    public function testEveryOperationUsesTheSameOwner(): void
    {
        $name = '@weave/default/layout.twig';
        $native = new ArrayLoader([$name => 'shadow', '_default/layout' => 'native', '@other/partial' => 'other']);
        $sources = new SourceLoader(new Sources([], __DIR__ . '/../fixtures'));
        $loader = new SiteLoader($sources, $native);
        foreach ([$name => $sources, '_default/layout' => $native, '@other/partial' => $native] as $path => $owner) {
            self::assertTrue($loader->exists($path));
            self::assertSame($owner->getCacheKey($path), $loader->getCacheKey($path));
            self::assertSame($owner->getSourceContext($path)->getCode(), $loader->getSourceContext($path)->getCode());
            self::assertSame($owner->isFresh($path, 0), $loader->isFresh($path, 0));
        }
    }
}
