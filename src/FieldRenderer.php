<?php

declare(strict_types=1);

namespace Maduser\Craft\Weave;

use craft\base\ElementInterface;
use craft\fieldlayoutelements\CustomField;
use craft\helpers\StringHelper;
use craft\web\View;
use InvalidArgumentException;
use ReflectionClass;
use Twig\Markup;

final class FieldRenderer
{
    /** @var list<string> */
    private readonly array $roots;

    /** @param list<string> $namespaces */
    public function __construct(
        private readonly View $view,
        private readonly string $contentTab,
        array $namespaces
    ) {
        $shared = array_map(static fn(string $name): string => "$name/fields/", $namespaces);
        $this->roots = ['fields/', ...$shared, '_weave/fields/'];
    }

    public function field(ElementInterface $element, string $handle): Markup
    {
        return $this->fields($element, ['only' => [$handle]]);
    }

    /** @param array<string, mixed> $options */
    public function fields(ElementInterface $element, array $options = []): Markup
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
            $name = StringHelper::toKebabCase($handle);
            $type = StringHelper::toKebabCase((new ReflectionClass($field))->getShortName());
            $value = $element->getFieldValue($handle);
            $html .= $this->view->renderTemplate(
                $this->template($type, $name),
                compact('element', 'field', 'name', 'value'),
                View::TEMPLATE_MODE_SITE
            );
        }

        return new Markup($html, 'UTF-8');
    }

    private function template(string $type, string $name): string
    {
        foreach (["field--$type--$name", "field--$name", "field--$type", 'field'] as $candidate) {
            foreach ($this->roots as $root) {
                if ($this->view->doesTemplateExist($root . $candidate, View::TEMPLATE_MODE_SITE)) {
                    return $root . $candidate;
                }
            }
        }

        throw new InvalidArgumentException("No field template for $name ($type).");
    }
}
