<?php
declare(strict_types=1);

namespace MageOS\AdvancedWidget\Test\Integration\Fixture;

use MageOS\AdvancedWidget\Api\DependentOptionSourceInterface;

/**
 * Options that depend on another field: "a" gives a1, and a2 in a group
 */
class DependentOptions implements DependentOptionSourceInterface
{
    /**
     * Options
     *
     * @param string $parentValue
     * @return array<int, array<string, mixed>>
     */
    public function getOptions(string $parentValue): array
    {
        return [
            ['value' => '', 'label' => ' '],
            ['value' => $parentValue . '1', 'label' => 'One of ' . $parentValue],
            ['label' => 'Group', 'value' => [['value' => $parentValue . '2', 'label' => 'Two of ' . $parentValue]]],
        ];
    }
}
