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
        $keys = ['tabs', 'only', 'without'];
        $unknown = array_diff(array_keys($options), $keys);
        if ($unknown !== []) {
            throw new InvalidArgumentException('Unknown field options: ' . implode(', ', $unknown));
        }

        $selection = [];
        foreach ($keys as $key) {
            if (!array_key_exists($key, $options)) {
                continue;
            }
            $names = $options[$key];
            if (!is_array($names) || !array_is_list($names)) {
                throw new InvalidArgumentException("$key must be a list.");
            }
            foreach ($names as $name) {
                if (!is_string($name) || trim($name) === '') {
                    throw new InvalidArgumentException("$key must contain nonblank strings.");
                }
            }
            if (count($names) !== count(array_unique($names))) {
                throw new InvalidArgumentException("Duplicate value in $key.");
            }
            $selection[$key] = $names;
        }

        // Explicit handles may cross tabs unless the caller also constrained the scope.
        if (isset($selection['only']) && !isset($selection['tabs'])) {
            $scope = array_merge([], ...array_values($tabs));
        } else {
            $scope = [];
            foreach ($selection['tabs'] ?? [$defaultTab] as $name) {
                $fields = $tabs[$name] ?? throw new InvalidArgumentException("Unknown field layout tab: $name.");
                array_push($scope, ...$fields);
            }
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
