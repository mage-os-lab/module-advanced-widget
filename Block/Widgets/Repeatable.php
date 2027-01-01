<?php
declare(strict_types=1);

namespace MageOS\AdvancedWidget\Block\Widgets;

use Magento\Widget\Block\BlockInterface;
use Magento\Framework\DataObject;

class Repeatable extends AbstractColumns implements BlockInterface
{

    /**
     * Fetches `conditions` containing serialized items then turns them into DataObjects
     *
     * @return DataObject[]
     */
    public function getRepeatableFields(): array
    {
        return array_map(static fn (array $row): DataObject => new DataObject($row), $this->getConditions());
    }
}
