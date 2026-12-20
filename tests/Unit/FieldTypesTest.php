<?php

declare(strict_types=1);

namespace Maduser\Craft\Weave\Tests\Unit;

use Maduser\Craft\Weave\FieldTypes;
use Maduser\Craft\Weave\RegisterFieldTypesEvent;
use PHPUnit\Framework\TestCase;
use yii\base\Event;
use yii\base\InvalidConfigException;

final class FieldTypesTest extends TestCase
{
    protected function tearDown(): void
    {
        Event::off(FieldTypes::class, FieldTypes::EVENT_REGISTER_FIELD_TYPES);
    }

    public function testDefaultsAndConventionDoNotLoadOptionalPlugins(): void
    {
        $types = new FieldTypes();
        self::assertSame('ckeditor', $types->resolve('craft\ckeditor\Field'));
        self::assertSame('link-field', $types->resolve('example\LinkField'));
        self::assertSame('plain-text', $types->resolve('craft\fields\PlainText'));
    }

    public function testProjectOverridesPackagesAndPackagesOverrideDefaults(): void
    {
        $types = new FieldTypes(['example\Field' => 'story']);
        $calls = 0;
        Event::on(
            FieldTypes::class,
            FieldTypes::EVENT_REGISTER_FIELD_TYPES,
            static function (RegisterFieldTypesEvent $event) use (&$calls): void {
                $calls++;
                $event->register('example\Field', 'rich-text');
                $event->register('craft\ckeditor\Field', 'rich-text');
                $event->register('another\Field', 'rich-text');
            }
        );
        self::assertSame('story', $types->resolve('example\Field'));
        self::assertSame('rich-text', $types->resolve('craft\ckeditor\Field'));
        self::assertSame('rich-text', $types->resolve('another\Field'));
        self::assertSame(1, $calls);
    }

    public function testPackageConflictFailsEvenWithProjectOverride(): void
    {
        foreach (['first', 'second'] as $alias) {
            Event::on(
                FieldTypes::class,
                FieldTypes::EVENT_REGISTER_FIELD_TYPES,
                static fn(RegisterFieldTypesEvent $event) => $event->register('example\Field', $alias)
            );
        }
        $this->expectException(InvalidConfigException::class);
        $this->expectExceptionMessage('example\Field: first and second');
        (new FieldTypes(['example\Field' => 'project']))->resolve('example\Field');
    }

    public function testEquivalentPhpNamesCannotBypassConflictDetection(): void
    {
        $this->expectException(InvalidConfigException::class);
        new FieldTypes(['example\Field' => 'one', '\Example\Field' => 'two']);
    }

    public function testInvalidAliasFailsAtRegistration(): void
    {
        $this->expectException(InvalidConfigException::class);
        new FieldTypes(['example\Field' => '../text']);
    }

    public function testAmbiguousNamesNeedAnExplicitAliasForTypeTemplates(): void
    {
        $types = new FieldTypes();
        self::assertNull($types->resolve('example\Field'));
        self::assertNull($types->resolve('example\Link'));
        self::assertNull($types->resolve('example\Ckeditor'));
        self::assertSame('alt', (new FieldTypes(['example\Link' => 'alt']))->resolve('example\Link'));
    }
}
