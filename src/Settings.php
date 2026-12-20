<?php

declare(strict_types=1);

namespace Maduser\Craft\Weave;

use craft\base\Model;

final class Settings extends Model
{
    public string $contentTab = 'Content';

    public bool $hints = false;

    public string $defaultTheme = 'default';

    /** @var array<string, array<string, mixed>> */
    public array $sources = [];

    /** @var array<string, string> Field class names mapped to kebab-case identities. */
    public array $fieldTypes = [];

    /** @return list<array{string, string}> */
    protected function defineRules(): array
    {
        return [['contentTab', 'required']];
    }
}
