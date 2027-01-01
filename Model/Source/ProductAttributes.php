<?php
declare(strict_types=1);

namespace MageOS\AdvancedWidget\Model\Source;

use Magento\Catalog\Model\ResourceModel\Product\Attribute\CollectionFactory;
use Magento\Framework\Data\OptionSourceInterface;

/**
 * The product attributes of the shop that have a list of values (dropdown, swatch and multiple select), by their code.
 * Attributes of Magento itself (tax class, visibility...) are left out.
 */
class ProductAttributes implements OptionSourceInterface
{
    /**
     * Constructor
     *
     * @param CollectionFactory $collectionFactory
     */
    public function __construct(
        private readonly CollectionFactory $collectionFactory
    ) {
    }

    /**
     * The attributes as "Color (color)", sorted by label
     *
     * @return array<int, array{value: string, label: string}>
     */
    public function toOptionArray(): array
    {
        $collection = $this->collectionFactory->create();
        $collection->addVisibleFilter();
        $collection->addFieldToFilter('frontend_input', ['in' => ['select', 'multiselect']]);
        $collection->addFieldToFilter('is_user_defined', ['eq' => 1]);
        $labels = [];
        foreach ($collection->getItems() as $attribute) {
            $code = (string)$attribute->getData('attribute_code');
            $labels[$code] = trim((string)$attribute->getData('frontend_label')) . ' (' . $code . ')';
        }
        natcasesort($labels);
        $options = [['value' => '', 'label' => '']];
        foreach ($labels as $code => $label) {
            $options[] = ['value' => (string)$code, 'label' => $label];
        }

        return $options;
    }
}
