<?php
declare(strict_types=1);

namespace MageOS\AdvancedWidget\Block\Adminhtml\Product\Widget;

use Magento\Backend\Block\Template\Context;
use Magento\Backend\Block\Widget\Grid\Extended;
use Magento\Backend\Helper\Data;
use Magento\Catalog\Model\CategoryFactory;
use Magento\Catalog\Model\ResourceModel\Category;
use Magento\Catalog\Model\ResourceModel\Product;
use Magento\Catalog\Model\ResourceModel\Product\Collection as ProductCollection;
use Magento\Catalog\Model\ResourceModel\Product\CollectionFactory;
use Magento\Framework\Data\Form\Element\AbstractElement;
use Magento\Framework\DataObject;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Store\Model\StoreManagerInterface;
use MageOS\AdvancedWidget\Block\Adminhtml\Product\Widget\Grid\Column\Renderer\Image;

class Chooser extends \Magento\Catalog\Block\Adminhtml\Product\Widget\Chooser
{

    /**
     * Constructor
     *
     * @param Context $context
     * @param Data $backendHelper
     * @param CategoryFactory $categoryFactory
     * @param CollectionFactory $collectionFactory
     * @param Category $resourceCategory
     * @param Product $resourceProduct
     * @param StoreManagerInterface $storeManager
     * @param array<string,mixed> $data
     */
    public function __construct(
        protected Context $context,
        protected Data $backendHelper,
        protected CategoryFactory $categoryFactory,
        protected CollectionFactory $collectionFactory,
        protected Category $resourceCategory,
        protected Product $resourceProduct,
        protected StoreManagerInterface $storeManager,
        array $data = []
    ) {
        parent::__construct(
            $context,
            $backendHelper,
            $categoryFactory,
            $collectionFactory,
            $resourceCategory,
            $resourceProduct,
            $data
        );
    }

    /**
     * The URL that loads only the products grid
     *
     * @return string
     */
    public function getGridUrl(): string
    {
        return $this->getUrl(
            'advanced_widget/product_widget/chooser',
            [
                'products_grid' => true,
                '_current' => true,
                'uniq_id' => $this->getId(),
                'use_massaction' => $this->getUseMassaction(),
                'product_type_id' => $this->getProductTypeId()
            ]
        );
    }

    /**
     * The product chooser of a widget parameter, with the label of the chosen product
     *
     * @param AbstractElement $element
     * @return AbstractElement
     * @throws LocalizedException
     * @throws NoSuchEntityException
     */
    public function prepareElementHtml(AbstractElement $element): AbstractElement
    {
        $uniqId = $this->mathRandom->getUniqueHash((string)$element->getId());
        $sourceUrl = $this->getUrl(
            'advanced_widget/product_widget/chooser',
            ['uniq_id' => $uniqId, 'use_massaction' => false]
        );

        $chooser = $this->getLayout()->createBlock(
            \Magento\Widget\Block\Adminhtml\Widget\Chooser::class
        )->setElement(
            $element
        )->setConfig(
            $this->getConfig()
        )->setFieldsetId(
            $this->getFieldsetId()
        )->setSourceUrl(
            $sourceUrl
        )->setUniqId(
            $uniqId
        );

        if ($element->getValue()) {
            $value = explode('/', (string)$element->getValue());
            $productId = $value[0] === 'product' ? (int)($value[1] ?? 0) : 0;
            $categoryId = (int)($value[2] ?? 0);
            $storeId = (int)$this->storeManager->getStore()->getId();
            $label = '';
            if ($categoryId) {
                $name = $this->_resourceCategory->getAttributeRawValue($categoryId, 'name', $storeId);
                $label = (is_string($name) ? $name : '') . '/';
            }
            if ($productId) {
                $name = $this->_resourceProduct->getAttributeRawValue($productId, 'name', $storeId);
                $label .= is_string($name) ? $name : '';
            }
            $chooser->setLabel($label);
        }

        $element->setData('after_element_html', $chooser->toHtml());
        return $element;
    }

    /**
     * The grid's products with their thumbnail, for the image column (no product loaded per row)
     *
     * @param mixed $collection
     * @return $this
     */
    public function setCollection($collection)
    {
        if ($collection instanceof ProductCollection) {
            $collection->addAttributeToSelect(['thumbnail', 'small_image']);
        }

        parent::setCollection($collection);

        return $this;
    }

    /**
     * Adds the thumbnail column before the columns of Magento's product chooser (after its checkboxes, if it has them)
     *
     * @return Extended
     * @throws \Exception
     */
    protected function _prepareColumns(): Extended
    {
        $this->addColumn(
            'chooser_thumbnail',
            [
                'header' => __('Image'),
                'index' => 'chooser_thumbnail',
                'renderer' => Image::class,
                'sortable' => false,
                'filter' => false,
                'header_css_class' => 'col-image',
                'column_css_class' => 'col-image'
            ]
        );

        if ($this->getUseMassaction()) {
            $this->addColumnsOrder('chooser_thumbnail', 'in_products');
        }

        return parent::_prepareColumns();
    }

    /**
     * Adds a column, without a filter for the checkboxes: only the browser knows them (js/product-selection.js)
     *
     * @param string $columnId
     * @param array<string,mixed>|DataObject $column
     * @return $this
     * @throws \Exception
     */
    public function addColumn($columnId, $column)
    {
        if ($columnId === 'in_products' && is_array($column)) {
            $column['filter'] = false;
        }

        return parent::addColumn($columnId, $column);
    }

    /**
     * Grid Row JS Callback
     *
     * @return string
     */
    public function getRowClickCallback(): string
    {
        if (!$this->getUseMassaction()) {
            $chooserJsObjectID = $this->getData('mageos_product_rows_id');
            return '
                function (grid, event) {
                    var cells = Event.findElement(event, "tr").select("td");
                    var image = cells[0].down("img");
                    var text = function (cell) { return cell.textContent.replace(/^\s+|\s+$/g, ""); };
                    window.dispatchEvent(new CustomEvent("mageos_product_rows_selection' . $chooserJsObjectID . '", {
                        detail: {
                            id: text(cells[1]), sku: text(cells[2]), name: text(cells[3]), image: image ? image.src : ""
                        }
                    }));
                }
            ';
        }

        return '';
    }

    /**
     * The product grid of a rows field, in a hidden container that the field's "Select Product" opens
     *
     * @param string $id id of the rows field
     * @return string
     * @throws LocalizedException
     */
    public function getMainFormHtml(string $id): string
    {
        $chooser = $this->getLayout()->createBlock(
            Chooser::class
        )->setName(
            $this->mathRandom->getUniqueHash('mageos_products_grid')
        )->setUseMassaction(
            false
        )->setData(
            'mageos_product_rows_id',
            $id
        );

        // one grid per rows field: the id ties the grid to its field (product.js opens it by this id)
        return '<div id="mageos_modal_product_selection_' . $this->escapeHtmlAttr((string)$id) . '"'
            . ' class="mageos-modal-product-selection" style="display:none;">' .
        $chooser->toHtml() .
        '</div>';
    }
}
