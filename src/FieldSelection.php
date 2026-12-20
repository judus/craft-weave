<?php

declare(strict_types=1);

namespace Maduser\Craft\Weave;

use InvalidArgumentException;

final class FieldSelection
{
    /**
     * @param array<string, list<string>> $tabs Custom field handles in layout order.
     * @param array<string, mixed> $options
     * @return list<string>
     */
    public static function select(array $tabs, string $defaultTab, array $options): array
    {
        $unknown = array_diff(array_keys($options), ['tab', 'only', 'without']);
        if ($unknown !== []) {
            throw new InvalidArgumentException('Unknown field options: ' . implode(', ', $unknown));
        }

        $selection = [];
        foreach (['only', 'without'] as $key) {
            if (!array_key_exists($key, $options)) {
                continue;
            }
            $handles = $options[$key];
            if (!is_array($handles) || !array_is_list($handles)) {
                throw new InvalidArgumentException("$key must be a list of field handles.");
            }
            foreach ($handles as $handle) {
                if (!is_string($handle) || $handle === '') {
                    throw new InvalidArgumentException("$key must contain nonempty strings.");
                }
            }
            if (count($handles) !== count(array_unique($handles))) {
                throw new InvalidArgumentException("Duplicate field in $key.");
            }
            $selection[$key] = $handles;
        }

        if (isset($selection['only']) && !array_key_exists('tab', $options)) {
            $scope = array_merge([], ...array_values($tabs));
        } else {
            $tab = array_key_exists('tab', $options) ? $options['tab'] : $defaultTab;
            if (!is_string($tab) || $tab === '') {
                throw new InvalidArgumentException('Expected a nonempty tab name.');
            }
            $scope = $tabs[$tab] ?? throw new InvalidArgumentException("Unknown field layout tab: $tab.");
        }

        $only = $selection['only'] ?? $scope;
        $without = $selection['without'] ?? [];
        $missing = array_diff([...$only, ...$without], $scope);
        if ($missing !== []) {
            throw new InvalidArgumentException('Fields outside this selection: ' . implode(', ', $missing));
        }

        return array_values(array_diff($only, $without));
    }
}
