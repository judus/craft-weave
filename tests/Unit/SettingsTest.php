<?php

declare(strict_types=1);

namespace Maduser\Craft\Weave\Tests\Unit;

use Maduser\Craft\Weave\Settings;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use yii\base\InvalidConfigException;

final class SettingsTest extends TestCase
{
    public function testConstructorRejectsValuesBeforeCraftCanCoerceThem(): void
    {
        $this->expectException(InvalidConfigException::class);
        $this->expectExceptionMessage('hints');
        new Settings(['hints' => 'false']);
    }

    #[TestWith(['templateRoots', []])]
    #[TestWith(['scenario', 'default'])]
    #[TestWith([0, 'bad key'])]
    #[TestWith(['hints', 1])]
    #[TestWith(['hints', 'false'])]
    #[TestWith(['publicHints', 'true'])]
    #[TestWith(['contentTab', false])]
    #[TestWith(['defaultTheme', null])]
    #[TestWith(['fieldTypes', 'ckeditor'])]
    #[TestWith(['sources', true])]
    public function testInvalidBatchLeavesThePreviousValuesUntouched(string|int $key, mixed $value): void
    {
        $settings = new Settings();
        $previous = $settings->getAttributes();
        $valid = $key === 'hints' ? ['contentTab' => 'Public'] : ['hints' => true];
        try {
            $settings->setAttributes($valid + [$key => $value], false);
            self::fail('Unexpected settings were accepted.');
        } catch (InvalidConfigException $error) {
            self::assertStringContainsString((string)$key, $error->getMessage());
            self::assertSame($previous, $settings->getAttributes());
        }
    }
}
