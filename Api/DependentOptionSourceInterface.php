<?php
declare(strict_types=1);

namespace MageOS\AdvancedWidget\Api;

/**
 * The source model of a row field with `depends_on`: its options depend on the value of another field of the row.
 *
 * @api
 */
interface DependentOptionSourceInterface
{
    /**
     * The options for a value of the other field
     *
     * The value comes from the browser: give an empty list for a value that doesn't exist.
     *
     * @param string $parentValue never empty
     * @return array<int, array<string, mixed>> in the format of Magento\Framework\Data\OptionSourceInterface
     */
    public function getOptions(string $parentValue): array;
}
