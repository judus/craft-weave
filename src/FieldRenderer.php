<?php

declare(strict_types=1);

namespace Maduser\Craft\Weave;

use craft\base\ElementInterface;
use craft\fieldlayoutelements\CustomField;
use InvalidArgumentException;
use Twig\Markup;

final class FieldRenderer
{
    public function __construct(
        private readonly Templates $templates,
        private readonly string $contentTab,
        private readonly FieldTypes $fieldTypes
    ) {
    }

    /** @param array<string, mixed> $options */
    public function fields(Renderer $renderer, ElementInterface $element, array $options = []): Markup
    {
        $layout = $element->getFieldLayout() ?? throw new InvalidArgumentException('Element has no field layout.');
        $tabs = [];
        $fields = [];
        foreach ($layout->getTabs() as $tab) {
            $name = (string)$tab->name;
            if (isset($tabs[$name])) {
                throw new InvalidArgumentException("Ambiguous field layout tab: $name.");
            }
            $tabs[$name] = [];
            foreach ($tab->getElements() as $item) {
                if ($item instanceof CustomField) {
                    $field = $item->getField();
                    $handle = (string)$field->handle;
                    $tabs[$name][] = $handle;
                    $fields[$handle] = $field;
                }
            }
        }

        $html = '';
        foreach (FieldSelection::select($tabs, $this->contentTab, $options) as $handle) {
            if ($element->isFieldEmpty($handle)) {
                continue;
            }
            $field = $fields[$handle];
            $type = $this->fieldTypes->resolve($field::class);
            $value = $element->getFieldValue($handle);
            $html .= $this->templates->render(
                RenderRequest::element($renderer, Presentation::field($type, $handle), $element, $field),
                compact('element', 'field', 'value')
            );
        }

        return new Markup($html, 'UTF-8');
    }
}
