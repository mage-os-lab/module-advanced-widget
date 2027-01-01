<?php
declare(strict_types=1);

namespace MageOS\AdvancedWidget\Test\Integration\Fixture;

use MageOS\AdvancedWidget\Api\DependentOptionSourceInterface;

/**
 * Options with a zero for one value of the other field only
 */
class DependentZeroOptions implements DependentOptionSourceInterface
{
    /**
     * @inheritdoc
     */
    public function getOptions(string $parentValue): array
    {
        return $parentValue === 'all_products'
            ? [['value' => '0', 'label' => 'None'], ['value' => '1', 'label' => 'One']]
            : [['value' => '1', 'label' => 'One'], ['value' => '2', 'label' => 'Two']];
    }
}
