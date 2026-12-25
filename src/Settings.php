<?php

declare(strict_types=1);

namespace Maduser\Craft\Weave;

use craft\base\Model;
use yii\BaseYii;
use yii\base\InvalidConfigException;

final class Settings extends Model
{
    public string $contentTab = 'Content';

    public bool $hints = false;

    public bool $publicHints = false;

    public string $defaultTheme = 'default';

    /** @var array<array-key, mixed> */
    public array $sources = [];

    /** @var array<array-key, mixed> Field class names mapped to kebab-case identities. */
    public array $fieldTypes = [];

    /** @var array<array-key, mixed> Validated with Craft and package definitions on first use. */
    public array $elementTypes = [];

    // Only resolve() exposes these, following a complete validation of the current attributes.
    private Sources $resolvedSources;
    private FieldTypes $resolvedFieldTypes;

    /** @param array<array-key, mixed> $config */
    public function __construct($config = [])
    {
        $this->checkInput($config);
        parent::__construct($config);
    }

    /** @param array<array-key, mixed> $values */
    public function setAttributes($values, $safeOnly = true): void
    {
        // Craft casts values and Yii discards unknown keys during assignment.
        $this->checkInput($values);
        parent::setAttributes($values, $safeOnly);
    }

    private function checkInput(mixed $values): void
    {
        if (!is_array($values)) {
            throw new InvalidConfigException('Expected an array of Weave settings in config/weave.php.');
        }
        // Every setting is a non-nullable public model attribute with a typed default.
        $attributes = $this->getAttributes();
        foreach ($values as $key => $value) {
            if (!array_key_exists($key, $attributes)) {
                $allowed = implode(', ', array_keys($attributes));
                throw new InvalidConfigException(
                    "Unknown Weave setting '$key'. Check config/weave.php and project config. Allowed keys: $allowed."
                );
            }
            $expected = get_debug_type($attributes[$key]);
            $actual = get_debug_type($value);
            if ($actual !== $expected) {
                throw new InvalidConfigException(
                    "Invalid Weave setting '$key'. Expected $expected, got $actual. "
                    . "Check config/weave.php and project config."
                );
            }
        }
    }

    /** @return list<array<int|string, mixed>> */
    protected function defineRules(): array
    {
        return [
            [['contentTab', 'defaultTheme'], 'required'],
            [['hints', 'publicHints', 'elementTypes'], 'safe'],
            ['sources', function (): void {
                try {
                    $base = BaseYii::getAlias('@root');
                    $this->resolvedSources = new Sources($this->sources, $base, $this->defaultTheme);
                } catch (InvalidConfigException $error) {
                    $this->addError('sources', $error->getMessage());
                }
            }, 'skipOnEmpty' => false],
            ['fieldTypes', function (): void {
                try {
                    $this->resolvedFieldTypes = new FieldTypes($this->fieldTypes);
                } catch (InvalidConfigException $error) {
                    $this->addError('fieldTypes', $error->getMessage());
                }
            }, 'skipOnEmpty' => false],
        ];
    }

    /** @return array{Sources, FieldTypes} */
    public function resolve(): array
    {
        if (!$this->validate()) {
            $errors = [];
            foreach ($this->getFirstErrors() as $key => $message) {
                $errors[] = "$key: $message";
            }
            throw new InvalidConfigException(
                'Invalid Weave settings. Check config/weave.php and project config. ' . implode(' ', $errors)
            );
        }
        return [$this->resolvedSources, $this->resolvedFieldTypes];
    }
}
