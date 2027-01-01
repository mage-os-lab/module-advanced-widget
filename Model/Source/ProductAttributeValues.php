<?php
declare(strict_types=1);

namespace MageOS\AdvancedWidget\Model\Source;

use MageOS\AdvancedWidget\Api\DependentOptionSourceInterface;
use Magento\Catalog\Model\Product;
use Magento\Eav\Model\Config;

/**
 * The values of the product attribute selected in another field of the row (its code, see ProductAttributes)
 */
class ProductAttributeValues implements DependentOptionSourceInterface
{
    /**
     * Constructor
     *
     * @param Config $eavConfig
     */
    public function __construct(
        private readonly Config $eavConfig
    ) {
    }

    /**
     * The values in the order of the attribute, with their label in the admin
     *
     * @param string $parentValue attribute code
     * @return array<int, array<string, mixed>>
     */
    public function getOptions(string $parentValue): array
    {
        $attribute = $this->eavConfig->getAttribute(Product::ENTITY, $parentValue);
        // an attribute that was deleted
        if (!$attribute->getId() || !$attribute->usesSource()) {
            return [];
        }

        return $attribute->getSource()->getAllOptions();
    }
}
