<?php

declare(strict_types=1);

namespace Maduser\Craft\Weave;

use craft\base\Model;

final class Settings extends Model
{
    public string $contentTab = 'Content';

    public bool $hints = false;

    /** @var array<string, string> Ordered template namespaces and directory paths. */
    public array $templateRoots = [];

    /** @return list<array{string, string}> */
    protected function defineRules(): array
    {
        return [['contentTab', 'required']];
    }
}
