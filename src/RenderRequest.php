<?php

declare(strict_types=1);

namespace Maduser\Craft\Weave;

use craft\base\ElementInterface;
use craft\base\FieldInterface;

/**
 * Snapshot the subject before Twig runs. Saved elements survive reloads, while
 * references keep unsaved elements distinct even when a generator releases them.
 *
 * @phpstan-type Member array{int|ElementInterface, int|null}
 */
final readonly class RenderRequest
{
    private string|object|null $field;

    /** @param non-empty-list<Member> $members */
    private function __construct(
        public Renderer $renderer,
        public Presentation $presentation,
        private array $members,
        ?FieldInterface $field
    ) {
        $this->field = $field === null ? null : self::fieldIdentity($field);
    }

    public static function element(
        Renderer $renderer,
        Presentation $presentation,
        ElementInterface $element,
        ?FieldInterface $field = null
    ): self {
        return new self($renderer, $presentation, [[$element->id ?? $element, $element->siteId]], $field);
    }

    /** @param non-empty-list<Member> $members */
    public static function collection(
        Renderer $renderer,
        Presentation $presentation,
        FieldInterface $field,
        array $members
    ): self {
        return new self($renderer, $presentation, $members, $field);
    }

    /** @return Member */
    public function member(): array
    {
        return $this->members[0];
    }

    private static function fieldIdentity(FieldInterface $field): string|object
    {
        $instance = $field->layoutElement;
        if ($instance !== null) {
            return $instance->uid !== null ? "layout:$instance->uid" : $instance;
        }
        if ($field->uid !== null) {
            return "field:$field->uid";
        }
        return $field->id !== null ? "id:$field->id" : $field;
    }

    public function matches(self $other): bool
    {
        return $this->renderer->order[0] === $other->renderer->order[0]
            && $this->presentation->matches($other->presentation)
            && $this->field === $other->field
            && $this->members === $other->members;
    }

    public function describe(): string
    {
        $field = is_object($this->field) ? 'field#' . spl_object_id($this->field) : $this->field;
        $parts = $field === null ? [] : [$field];
        foreach (array_slice($this->members, 0, 5) as [$element, $site]) {
            $id = is_object($element) ? 'new#' . spl_object_id($element) : (string)$element;
            $parts[] = $site === null ? $id : "$id@$site";
        }
        if (count($this->members) > 5) {
            $parts[] = '… ' . count($this->members) . ' members';
        }
        return $this->renderer->order[0] . '/' . $this->presentation->className . '(' . implode(', ', $parts) . ')';
    }
}
