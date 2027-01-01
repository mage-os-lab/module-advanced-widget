<?php
declare(strict_types=1);

namespace MageOS\AdvancedWidget\Test\Integration\Fixture;

use Magento\Framework\Data\OptionSourceInterface;

/**
 * A source model with an option and a group of options
 */
class GroupedOptions implements OptionSourceInterface
{
    /**
     * Options
     *
     * @return array<int, array<string, mixed>>
     */
    public function toOptionArray(): array
    {
        return [
            ['value' => '', 'label' => ' '],
            ['value' => '7', 'label' => __('Seven <b>')],
            ['label' => 'Group "A"', 'value' => [['value' => '8', 'label' => 'Eight']]],
        ];
    }
}
