<?php

declare(strict_types=1);

namespace Maduser\Craft\Weave\Tests\Integration;

use Craft;
use craft\base\Field;
use craft\fields;
use Maduser\Craft\Weave\FieldTypes;
use Maduser\Craft\Weave\Tests\Support\CraftTestCase;
use Twig\Markup;

final class StockFieldsTest extends CraftTestCase
{
    private function render(Field $field, mixed $input): string
    {
        $value = $field->normalizeValue($input, null);
        $type = (new FieldTypes())->resolve($field::class);
        $attributes = ['class' => ['field--test']];
        return trim($this->view->renderString(
            "{{ include(weave.template('fields/types/' ~ type)) }}",
            compact('field', 'value', 'type', 'attributes')
        ));
    }

    public function testSharedFieldPartialsFollowTheScopedTheme(): void
    {
        $groups = [
            '_scalar' => ['email', 'number', 'plain-text', 'range'],
            '_choice' => ['button-group', 'dropdown', 'radio-buttons'],
            '_choices' => ['checkboxes', 'multi-select'],
            '_titles' => ['categories', 'entries', 'tags'],
        ];
        foreach ($groups as $partial => $types) {
            $path = Craft::getAlias("@root/themes/forest/twig/fields/$partial.twig");
            self::assertFileDoesNotExist($path);
            file_put_contents($path, "forest/$partial");
            try {
                foreach ($types as $type) {
                    $html = $this->view->renderString(
                        "{% set weave = weave.theme('forest') %}{{ include(weave.template('fields/types/' ~ type)) }}",
                        ['type' => $type, 'attributes' => [], 'value' => 'Local override']
                    );
                    self::assertSame("forest/$partial", trim($html), $type);
                }
            } finally {
                unlink($path);
            }
        }
    }

    public function testUnhandledValuesNeverGetConvertedToTextOrIterated(): void
    {
        $opaque = new class {
            public function __toString(): string
            {
                throw new \LogicException('Private data accessed.');
            }
        };
        $query = $this->createMock(\IteratorAggregate::class);
        $query->expects(self::never())->method('getIterator');
        foreach ([$opaque, $query, ['secret'], 'secret', 1, false] as $value) {
            self::assertSame('', $this->view->renderString(
                "{{ include(weave.template('fields/field')) }}",
                compact('value')
            ));
        }
    }

    public function testEditorRespectsTwigMarkupAndEscaping(): void
    {
        $template = "{{ include(weave.template('fields/types/ckeditor')) }}";
        $attributes = ['class' => ['field--text']];
        $value = new Markup('<p>A &amp; B</p>', 'UTF-8');
        self::assertSame(
            '<div class="field--text"><p>A &amp; B</p></div>',
            trim($this->view->renderString($template, compact('attributes', 'value')))
        );
        $value = '<script>';
        self::assertStringContainsString('&lt;script&gt;', $this->view->renderString(
            $template,
            compact('attributes', 'value')
        ));
    }

    public function testChoicesDisplayOnlySelectedLabels(): void
    {
        $config = ['options' => [
            ['label' => 'A & B', 'value' => 'first'],
            ['label' => 'Other', 'value' => 'second'],
        ]];
        $single = [new fields\ButtonGroup($config), new fields\Dropdown($config), new fields\RadioButtons($config)];
        foreach ($single as $f) {
            self::assertSame('<div class="field--test">A &amp; B</div>', $this->render($f, 'first'));
        }
        foreach ([new fields\Checkboxes($config), new fields\MultiSelect($config)] as $f) {
            self::assertSame('<div class="field--test"><div>A &amp; B</div></div>', $this->render($f, ['first']));
        }
    }

    public function testFormattedValuesPreserveZeroAndFalse(): void
    {
        foreach ([new fields\Number(), new fields\Range()] as $f) {
            self::assertSame('<div class="field--test">0</div>', $this->render($f, 0));
        }
        $toggle = new fields\Lightswitch(['offLabel' => 'Off & off']);
        self::assertSame('<div class="field--test">Off &amp; off</div>', $this->render($toggle, false));
        self::assertStringContainsString('Switzerland', $this->render(new fields\Country(), 'CH'));
        self::assertStringContainsString('#123456', $this->render(new fields\Color(), '#123456'));
        self::assertStringContainsString('<svg', $this->render(new fields\Icon(), 'star'));
        self::assertStringContainsString('123.45', $this->render(new fields\Money(), 12345));
        self::assertStringContainsString('2025', $this->render(new fields\Date(), '2025-04-08'));
        $dateTime = new fields\Date(['showTime' => true]);
        self::assertStringContainsString(':23', $this->render($dateTime, '2025-04-08 19:23'));
        self::assertStringContainsString(':23', $this->render(new fields\Time(), '19:23'));
    }

    public function testTableRendersConfiguredColumnsOnceWithTypedCells(): void
    {
        $table = new fields\Table(['columns' => [
            'col1' => ['type' => 'singleline', 'heading' => 'A & B', 'handle' => 'label'],
            'col2' => ['type' => 'date', 'heading' => 'Date', 'handle' => 'when'],
            'col3' => ['type' => 'lightswitch', 'heading' => 'Active', 'handle' => 'active'],
            'col4' => ['type' => 'color', 'heading' => 'Color', 'handle' => 'paint'],
        ]]);
        $html = $this->render($table, [[
            'col1' => '<b>', 'col2' => '2025-04-08', 'col3' => false, 'col4' => '#123456',
        ]]);
        self::assertSame(4, substr_count($html, '<td>'));
        foreach (['A &amp; B', '&lt;b&gt;', '2025', 'No', '#123456'] as $expected) {
            self::assertStringContainsString($expected, $html);
        }
    }
}
