<?php

declare(strict_types=1);

namespace Maduser\Craft\Weave;

use craft\helpers\StringHelper;
use yii\base\Event;
use yii\base\InvalidConfigException;

final class FieldTypes
{
    public const EVENT_REGISTER_FIELD_TYPES = 'registerFieldTypes';

    private const DEFAULTS = [
        'craft\ckeditor\Field' => 'ckeditor',
    ];

    /** @var array<string, string> */
    private readonly array $project;

    /** @var array<string, string>|null */
    private ?array $types = null;

    /** @param array<array-key, mixed> $project */
    public function __construct(array $project = [])
    {
        $this->project = self::aliases($project);
    }

    public function resolve(string $fieldClass): string
    {
        // Collect package registrations once, after plugins have had a chance to attach listeners.
        if ($this->types === null) {
            $event = new RegisterFieldTypesEvent();
            Event::trigger(self::class, self::EVENT_REGISTER_FIELD_TYPES, $event);
            $this->types = $this->project + self::aliases($event->registrations()) + self::aliases(self::DEFAULTS);
        }

        $key = strtolower(ltrim($fieldClass, '\\'));
        if (isset($this->types[$key])) {
            return $this->types[$key];
        }

        $parts = explode('\\', $fieldClass);
        $type = StringHelper::toKebabCase(end($parts));
        if ($type === 'field') {
            throw new InvalidConfigException(
                "Ambiguous field class $fieldClass. Register $fieldClass::class => 'my-editor' "
                . "under 'fieldTypes' in config/weave.php."
            );
        }

        return $type;
    }

    /**
     * @param iterable<array-key, mixed> $registrations
     * @return array<string, string>
     */
    private static function aliases(iterable $registrations): array
    {
        $types = [];
        foreach ($registrations as $class => $identity) {
            if (!is_string($class) || !preg_match('/^\\\\?(?:[a-z_][a-z0-9_]*\\\\)*[a-z_][a-z0-9_]*$/iD', $class)) {
                throw new InvalidConfigException('Expected a PHP field class name in Weave fieldTypes.');
            }
            if (!is_string($identity) || !preg_match('/^[a-z][a-z0-9]*(?:-[a-z0-9]+)*$/D', $identity)) {
                throw new InvalidConfigException("Expected a kebab-case Weave identity for $class.");
            }
            $key = strtolower(ltrim($class, '\\'));
            if (isset($types[$key]) && $types[$key] !== $identity) {
                throw new InvalidConfigException("Conflicting identities for $class: $types[$key] and $identity.");
            }
            $types[$key] = $identity;
        }
        return $types;
    }
}
