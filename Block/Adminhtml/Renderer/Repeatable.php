<?php
declare(strict_types=1);

namespace MageOS\AdvancedWidget\Block\Adminhtml\Renderer;

use MageOS\AdvancedWidget\Model\CategoryList;
use MageOS\AdvancedWidget\Model\FieldOptions;
use MageOS\AdvancedWidget\Model\FieldValue;
use MageOS\AdvancedWidget\Model\LinkParser;
use MageOS\AdvancedWidget\Model\PageList;
use MageOS\AdvancedWidget\Model\WidgetFieldRequest;
use Magento\Backend\Block\Template;
use Magento\Backend\Block\Template\Context;
use Magento\Backend\Block\Widget\Button;
use Magento\Catalog\Helper\Image as ImageHelper;
use Magento\Catalog\Model\Product;
use Magento\Catalog\Model\ResourceModel\Product\CollectionFactory;
use Magento\Framework\Data\Form\Element\AbstractElement;
use Magento\Framework\Data\Form\Element\Renderer\RendererInterface as FormElementRenderer;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\UrlInterface;
use Magento\Framework\View\Asset\Repository as AssetRepository;
use Magento\Framework\View\Element\BlockInterface;
use Magento\Store\Model\Store;

/**
 * The rows table of a repeatable widget parameter (see Block\WidgetField\Rows): renderer.phtml, with the row templates
 * and the config of js/rows.js.
 */
class Repeatable extends Template implements FormElementRenderer
{
    /**
     * Added to the name of a field: the key with what the form shows of its value. With a colon, so no field has it.
     */
    private const ITEMS = ':items';

    /**
     * Tags a row field description can use.
     */
    private const DESCRIPTION_TAGS = [
        'a', 'b', 'strong', 'i', 'em', 'u', 'code', 'small', 'span', 'br', 'p', 'ul', 'ol', 'li',
    ];

    /**
     * @var string
     */
    protected $_template = 'MageOS_AdvancedWidget::widget/field/rows/renderer.phtml';

    /**
     * @var string
     */
    protected string $_repeaterTemplate = 'MageOS_AdvancedWidget::widget/field/rows/renderer/repeater-template.phtml';

    /**
     * @var string
     */
    protected string $_repeaterEditModalTemplate
        = 'MageOS_AdvancedWidget::widget/field/rows/renderer/repeater-edit-modal-template.phtml';

    /**
     * @var AbstractElement
     */
    protected AbstractElement $element;

    /**
     * Constructor
     *
     * @param Context $context
     * @param CollectionFactory $productCollectionFactory
     * @param ImageHelper $imageHelper
     * @param AssetRepository $assetRepository
     * @param FieldValue $fieldValue
     * @param CategoryList $categoryList
     * @param FieldOptions $fieldOptions
     * @param LinkParser $linkParser
     * @param PageList $pageList
     * @param array<string,array<string,mixed>> $customFields the custom field types (etc/adminhtml/di.xml)
     * @param array<string,string> $validationRules the scripts of own validation rules, by rule (etc/adminhtml/di.xml)
     * @param array<string,mixed> $data
     */
    public function __construct(
        Context $context,
        protected CollectionFactory $productCollectionFactory,
        protected ImageHelper $imageHelper,
        protected AssetRepository $assetRepository,
        protected FieldValue $fieldValue,
        protected CategoryList $categoryList,
        protected FieldOptions $fieldOptions,
        protected LinkParser $linkParser,
        protected PageList $pageList,
        protected array $customFields = [],
        protected array $validationRules = [],
        array $data = []
    ) {
        parent::__construct($context, $data);
    }

    /**
     * Renders the rows table of the element
     *
     * @param AbstractElement $element
     * @return string
     */
    public function render(AbstractElement $element): string
    {
        $this->element = $element;
        return $this->toHtml();
    }

    /**
     * The custom field types (etc/adminhtml/di.xml)
     *
     * @return array<string, array<string, mixed>>
     */
    public function getCustomFields(): array
    {
        return $this->customFields;
    }

    /**
     * "Add Row" (js/rows.js handles the click)
     *
     * @return string
     * @throws LocalizedException
     */
    public function getAddButtonHtml(): string
    {
        return $this->getLayout()->createBlock(Button::class)
            ->setData(['label' => __('Add Row'), 'class' => 'add'])
            ->setName('add_row_item_button')
            ->toHtml();
    }

    /**
     * "Add Products", for rows with a product field (js/product-selection.js: pick several products, one row each)
     *
     * @return string
     * @throws LocalizedException
     */
    public function getAddProductsButtonHtml(): string
    {
        if ($this->getFirstProductField() === null) {
            return '';
        }

        return $this->getLayout()->createBlock(Button::class)
            ->setData(['label' => __('Add Products'), 'class' => 'mageos-rows-add-products'])
            ->setName('add_products_button')
            ->toHtml();
    }

    /**
     * The row field "Add Products" fills: the first one declared with type "product"
     *
     * @return string|null
     */
    private function getFirstProductField(): ?string
    {
        foreach ($this->getRows() ?: [] as $fieldName => $rowData) {
            if (($rowData['type'] ?? null) === 'product' && empty($rowData['multiple'])) {
                return (string)$fieldName;
            }
        }

        return null;
    }

    /**
     * The media gallery for an image field of a row (`__target_element_id__`: the id of the field's input)
     *
     * @return string
     */
    public function getUploadButtonOnClickActionUrl(): string
    {
        return $this->getUrl(
            'cms/wysiwyg_images/index',
            [
                'target_element_id' => '__target_element_id__',
                'type' => 'file',
                WidgetFieldRequest::PARAM => WidgetFieldRequest::VALUE,
                '_query' => WidgetFieldRequest::MEDIA_BROWSER_QUERY,
            ]
        );
    }

    /**
     * Media URL of the default store view, for the image previews of the rows
     *
     * @return string
     * @throws NoSuchEntityException
     */
    public function getMediaUrl(): string
    {
        $store = $this->_storeManager->getStore(Store::DEFAULT_STORE_ID);

        return $store instanceof Store ? $store->getBaseUrl(UrlInterface::URL_TYPE_MEDIA) : '';
    }

    /**
     * The element being rendered
     *
     * @return AbstractElement
     */
    public function getElement(): AbstractElement
    {
        return $this->element;
    }

    /**
     * The name of the widget parameter: "rows" for an element named "parameters[rows]"
     *
     * @return string
     */
    public function getParameterName(): string
    {
        $parameterName = (string)$this->element->getName();
        if (preg_match('/\[(.*?)\]/', $parameterName, $matches)) {
            $parameterName = $matches[1];
        }

        return $parameterName;
    }

    /**
     * The loader shown until the scripts of the field are loaded (js/loader.js)
     *
     * @return string
     * @throws LocalizedException
     */
    public function getLoaderHtml(): string
    {
        return $this->getLayout()->createBlock(
            Template::class,
            '',
            ['data' => ['template' => 'MageOS_AdvancedWidget::widget/loader.phtml']]
        )->toHtml();
    }

    /**
     * The stored rows, for the form
     *
     * Values are decoded. Product, category and link fields get the list of what they contain (`<field>:items`), fields
     * with `depends_on` their saved options. Fields with one product also have its `<field>_name`, `<field>_sku` and
     * `<field>_image`, unless the row has a field with this name.
     *
     * @return array<int|string, array<string, mixed>>
     */
    public function getValues(): array
    {
        $rows = $this->getElement()->getValue();
        if (!is_array($rows)) {
            return [];
        }
        $rows = array_map($this->addDefaultColors(...), array_filter($rows, 'is_array'));
        $rows = $this->addDisplayValues($rows);

        return $this->addDependentItems($this->decodeRowValues($rows));
    }

    /**
     * The values of a new row: the `default` of its fields, as of getValues()
     *
     * @return array<string, mixed>
     */
    private function getNewRow(): array
    {
        $row = [];
        foreach ($this->getRows() ?: [] as $fieldName => $field) {
            $value = $field['default'] ?? '';
            if ($value !== '' && ($field['type'] ?? null) !== 'colorpicker') {
                $row[(string)$fieldName] = $this->toDefaultValue($value);
            }
        }

        return $this->addDependentItems($this->addDisplayValues([$this->addDefaultColors($row)]))[0];
    }

    /**
     * Gives a row the starting colour of the colour fields it doesn't have
     *
     * These are new rows, and rows saved before the field was added to the widget. A cleared colour stays empty.
     *
     * @param array<string,mixed> $row
     * @return array<string, mixed>
     */
    private function addDefaultColors(array $row): array
    {
        foreach ($this->getRows() ?: [] as $fieldName => $field) {
            if (($field['type'] ?? null) === 'colorpicker' && !isset($row[$fieldName])) {
                $row[(string)$fieldName] = $this->getDefaultColor($field);
            }
        }

        return $row;
    }

    /**
     * The starting colour of a colour field, a hex colour as rgb() like the colour picker stores it
     *
     * @param array<string,mixed> $field the field's definition
     * @return string
     */
    protected function getDefaultColor(array $field): string
    {
        $color = (string)($field['default'] ?? '') ?: '#FFFFFF';
        if (preg_match('/^#([0-9a-f]{3}|[0-9a-f]{6})$/i', $color, $match)) {
            $hex = strlen($match[1]) === 3 ? (string)preg_replace('/./', '$0$0', $match[1]) : $match[1];

            return 'rgb(' . implode(', ', array_map('hexdec', str_split($hex, 2))) . ')';
        }

        return $color;
    }

    /**
     * The `default` of a field as it is stored: several values are separated by commas
     *
     * @param mixed $default
     * @return string
     */
    protected function toDefaultValue(mixed $default): string
    {
        return implode(',', array_map($this->toValue(...), (array)$default));
    }

    /**
     * A value of a field's definition as it is stored: `true` is "1", `false` "0"
     *
     * @param mixed $value
     * @return string
     */
    private function toValue(mixed $value): string
    {
        return is_bool($value) ? (string)(int)$value : (string)$value;
    }

    /**
     * Adds what the table shows of the products, categories and links of the rows
     *
     * @param array<int|string,array<string,mixed>> $rows
     * @return array<int|string, array<string, mixed>>
     */
    private function addDisplayValues(array $rows): array
    {
        $fields = $this->getRows() ?: [];
        $products = $this->loadProducts($rows);
        $categories = $this->loadCategories($rows);
        foreach ($rows as $index => $row) {
            foreach ($row as $key => $value) {
                $type = $this->getFieldType((string)$key);
                if ($type === 'link') {
                    $rows[$index][$key . self::ITEMS] = $this->describeLink($value, $products, $categories);
                    continue;
                }
                if ($type === 'product' && $this->isMultiple((string)$key)) {
                    $rows[$index][$key . self::ITEMS] = array_map(function (int $id) use ($products): array {
                        $product = $this->describeProduct($products[$id] ?? null, $id);

                        return $this->listItem($id, $product['name'], $product['sku'], $product['image']);
                    }, $this->getIds($value));
                    continue;
                }
                if ($type === 'category') {
                    $rows[$index][$key . self::ITEMS] = array_map(fn (int $id): array => $this->listItem(
                        $id,
                        $categories[$id]['name'] ?? (string)__('Category ID %1 not found', (string)$id),
                        $categories[$id]['path'] ?? ''
                    ), $this->getIds($value));
                    continue;
                }
                if (!$this->isProductField((string)$key) || $value === '' || $value === null) {
                    continue;
                }
                // a deleted product keeps the row (and the stored id)
                $product = $this->describeProduct($products[(int)$value] ?? null, $value);
                $rows[$index][$key . self::ITEMS] = [
                    ['id' => (string)$value] + $this->listItem(0, $product['name'], $product['sku'], $product['image']),
                ];
                foreach ($product as $name => $text) {
                    if (!isset($fields[$key . '_' . $name])) {
                        $rows[$index][$key . '_' . $name] = $text;
                    }
                }
            }
        }

        return $rows;
    }

    /**
     * What a link field shows of its page, category or product (js/field/link.js)
     *
     * @param mixed $value
     * @param array<int,Product> $products
     * @param array<int,array<string,string>> $categories
     * @return list<array<string, string>> the id is the link without the new tab: "category:12"
     */
    private function describeLink(mixed $value, array $products, array $categories): array
    {
        $link = $this->linkParser->parse($value);
        $id = $link['id'] ?? 0;
        if ($link !== null && $link['type'] === LinkParser::TYPE_PRODUCT && isset($products[$id])) {
            $product = $this->describeProduct($products[$id], $id);

            return [[
                'id' => 'product:' . $id,
                'name' => $product['name'],
                'detail' => $product['sku'],
                'image' => $product['image'],
            ]];
        }
        if ($link !== null && $link['type'] === LinkParser::TYPE_CATEGORY && isset($categories[$id])) {
            return [[
                'id' => 'category:' . $id,
                'name' => $categories[$id]['name'],
                'detail' => $categories[$id]['path'],
                'image' => '',
            ]];
        }

        return [];
    }

    /**
     * The id a link field has of a product or a category
     *
     * @param mixed $value
     * @param string $type LinkParser::TYPE_PRODUCT or TYPE_CATEGORY
     * @return list<int>
     */
    private function getLinkIds(mixed $value, string $type): array
    {
        $link = $this->linkParser->parse($value);

        return $link !== null && $link['type'] === $type ? [$link['id']] : [];
    }

    /**
     * What the rows table shows of a product
     *
     * @param Product|null $product null when it was deleted
     * @param mixed $id
     * @return array{sku: string, name: string, image: string}
     */
    private function describeProduct(?Product $product, mixed $id): array
    {
        if ($product === null) {
            return ['sku' => '', 'name' => (string)__('Product ID %1 not found', (string)$id), 'image' => ''];
        }

        return [
            'sku' => (string)$product->getSku(),
            'name' => (string)$product->getName(),
            'image' => (string)$this->imageHelper->init($product, 'product_listing_thumbnail')->getUrl(),
        ];
    }

    /**
     * An entry of the list of a product or category field (js/field/selection-list.js)
     *
     * @param int $id
     * @param string $name
     * @param string $detail
     * @param string $image
     * @return array{id: string, name: string, detail: string, image: string}
     */
    private function listItem(int $id, string $name, string $detail, string $image = ''): array
    {
        return ['id' => (string)$id, 'name' => $name, 'detail' => $detail, 'image' => $image];
    }

    /**
     * The name and path of the categories of all category and link fields of the rows
     *
     * @param array<int|string,array<string,mixed>> $rows
     * @return array<int, array{name: string, path: string}> by id
     */
    private function loadCategories(array $rows): array
    {
        $ids = [];
        foreach ($rows as $row) {
            foreach ($row as $key => $value) {
                $ids[] = match ($this->getFieldType((string)$key)) {
                    'category' => $this->getIds($value),
                    'link' => $this->getLinkIds($value, LinkParser::TYPE_CATEGORY),
                    default => [],
                };
            }
        }
        $ids = array_values(array_unique(array_merge([], ...$ids)));

        return $ids === [] ? [] : $this->categoryList->describe($ids);
    }

    /**
     * The ids of a product or category field ("12,45,7")
     *
     * @param mixed $value
     * @return list<int>
     */
    private function getIds(mixed $value): array
    {
        $ids = is_scalar($value) ? array_map('intval', explode(',', (string)$value)) : [];

        return array_values(array_unique(array_filter($ids, static fn (int $id): bool => $id > 0)));
    }

    /**
     * The products of all product and link fields of the rows, in one query
     *
     * @param array<int|string,array<string,mixed>> $rows
     * @return array<int, Product> by id
     */
    private function loadProducts(array $rows): array
    {
        $ids = [];
        foreach ($rows as $row) {
            foreach ($row as $key => $value) {
                $rowIds = match (true) {
                    $this->getFieldType((string)$key) === 'link' =>
                        $this->getLinkIds($value, LinkParser::TYPE_PRODUCT),
                    $this->getFieldType((string)$key) === 'product' && $this->isMultiple((string)$key) =>
                        $this->getIds($value),
                    $this->isProductField((string)$key) && is_scalar($value) && (int)$value > 0 => [(int)$value],
                    default => [],
                };
                foreach ($rowIds as $id) {
                    $ids[$id] = $id;
                }
            }
        }
        if ($ids === []) {
            return [];
        }
        $products = [];
        $collection = $this->productCollectionFactory->create()
            ->addIdFilter(array_values($ids))
            ->addAttributeToSelect(['name', 'sku', 'thumbnail']);
        foreach ($collection->getItems() as $product) {
            if ($product instanceof Product) {
                $products[(int)$product->getId()] = $product;
            }
        }

        return $products;
    }

    /**
     * Is product field
     *
     * Whether a row key holds one product id: the fields the row class declares with type "product". Without row
     * definitions (a renderer used on its own), the keys named "product..." are product fields, except their display
     * keys "<field>_sku", "<field>_name" and "<field>_image".
     *
     * @param string $key
     * @return bool
     */
    protected function isProductField(string $key): bool
    {
        $fields = $this->getRows();
        if (is_array($fields) && $fields) {
            return $this->getFieldType($key) === 'product' && !$this->isMultiple($key);
        }

        return str_starts_with($key, 'product')
            && !preg_match('/_(sku|name|image)$/', $key);
    }

    /**
     * The type the row class declares for a field
     *
     * @param string $key
     * @return string|null
     */
    private function getFieldType(string $key): ?string
    {
        $fields = $this->getRows();
        $type = is_array($fields) ? ($fields[$key]['type'] ?? null) : null;

        return is_string($type) ? $type : null;
    }

    /**
     * Whether several things can be selected in a field (`multiple`)
     *
     * @param string $key
     * @return bool
     */
    private function isMultiple(string $key): bool
    {
        $fields = $this->getRows();

        return is_array($fields) && !empty($fields[$key]['multiple']);
    }

    /**
     * Decode row values
     *
     * Row values as the editor entered them: the stored values can be HTML-escaped (the CMS Widget element escapes text
     * parameters before saving), and the row templates escape them again for the form.
     *
     * @param array<int|string,array<string,mixed>> $rows
     * @return array<int|string, array<string, mixed>>
     */
    protected function decodeRowValues(array $rows): array
    {
        foreach ($rows as $index => $row) {
            foreach ($row as $key => $value) {
                if (is_string($value)) {
                    $rows[$index][$key] = $this->fieldValue->decode($value);
                }
            }
        }
        return $rows;
    }

    /**
     * Escape description
     *
     * The description of a row field, translated (like the labels) and escaped except for simple formatting tags and
     * links. Any other tag shows as text when the description has no allowed tag, and is removed (its text kept) when
     * it has.
     *
     * @param mixed $description
     * @return string
     */
    public function escapeDescription($description): string
    {
        $description = (string)$description;
        if ($description !== '') {
            // phpcs:ignore Magento2.Translation.ConstantUsage -- the description is declared by the widget's row class
            $description = (string)__($description);
        }
        $tags = implode('|', self::DESCRIPTION_TAGS);
        if (preg_match('#<(?:' . $tags . ')(?:\s[^>]*)?/?>#i', $description)) {
            $html = (string)$this->_escaper->escapeHtml($description, self::DESCRIPTION_TAGS);
            if ($html !== '') {
                return $html;
            }
            // markup the escaper can't parse: show the text as written
        }

        return (string)$this->_escaper->escapeHtml($description);
    }

    /**
     * The `validate` rules of a field with their parameter, `true` for a rule without one
     *
     * @param array<string,mixed> $field the field's definition
     * @return array<string, mixed>
     */
    private function getFieldRules(array $field): array
    {
        $rules = [];
        foreach ((array)($field['validate'] ?? []) as $rule => $parameter) {
            if (is_int($rule)) {
                $rules[(string)$parameter] = true;
            } else {
                $rules[$rule] = $parameter;
            }
        }

        return $rules;
    }

    /**
     * The `validate` rules of all fields, for js/row-validation.js
     *
     * @param array<int|string,array<string,mixed>> $rows the row fields
     * @return array{
     *     rules: array<string, array<string, mixed>>,
     *     messages: array<string, string>,
     *     scripts: list<string>
     * } rules and messages by field; the scripts of the used rules that are not Magento's
     */
    private function getValidationConfig(array $rows): array
    {
        $config = ['rules' => [], 'messages' => [], 'scripts' => []];
        foreach ($rows as $fieldName => $field) {
            $rules = $this->getFieldRules($field);
            if ($rules === []) {
                continue;
            }
            $config['rules'][(string)$fieldName] = $rules;
            $message = (string)($field['validate_message'] ?? '');
            if ($message !== '') {
                // phpcs:ignore Magento2.Translation.ConstantUsage -- the message is declared by the widget's row class
                $config['messages'][(string)$fieldName] = (string)__($message);
            }
            foreach (array_intersect_key($this->validationRules, $rules) as $script) {
                $config['scripts'][$script] = $script;
            }
        }
        $config['scripts'] = array_values($config['scripts']);

        return $config;
    }

    /**
     * The conditions of the fields with `visible_if`, for js/visible-if.js
     *
     * @param array<int|string,array<string,mixed>> $rows the row fields
     * @return array<string, list<array{field: string, values: list<string>, multiple: bool}>> by field
     * @throws LocalizedException
     */
    private function getVisibilityConditions(array $rows): array
    {
        $conditions = [];
        foreach ($rows as $fieldName => $field) {
            foreach ((array)($field['visible_if'] ?? []) as $parent => $values) {
                if (!isset($rows[$parent])) {
                    throw new LocalizedException(__(
                        'The row field "%1" depends on "%2", which doesn\'t exist.',
                        (string)$fieldName,
                        (string)$parent
                    ));
                }
                $conditions[(string)$fieldName][] = [
                    'field' => (string)$parent,
                    'values' => array_map($this->toValue(...), array_values((array)$values)),
                    'multiple' => !empty($rows[$parent]['multiple']),
                ];
            }
        }

        return $conditions;
    }

    /**
     * The input of a custom field type (row template or "Edit Row" modal)
     *
     * @param string $fieldName
     * @param string $type
     * @param string $parameterName
     * @param string $htmlId
     * @param string $htmlName
     * @param array<string,mixed> $data the field's definition
     * @param bool $isModal
     * @return string
     * @throws LocalizedException
     */
    public function addCustomField(
        $fieldName,
        $type,
        $parameterName,
        $htmlId,
        $htmlName,
        $data,
        bool $isModal = false
    ): string {
        $field = ['type' => $type] + $data;
        foreach ($this->customFields as $fieldData) {
            if ($this->isRenderedBy($field, $fieldData)) {
                if ($type === 'select') {
                    // the options of a field with `depends_on` are loaded by js/field/select.js
                    $data['options'] = $this->getVariant($field) !== '' || $this->fieldOptions->isDependent($data)
                        ? []
                        : $this->fieldOptions->getOptions($data);
                }
                return $this->getLayout()
                    ->createBlock(Template::class, '', ['data' => ['template' => $fieldData['template']]])
                    ->addData([
                        'fieldName' => $fieldName,
                        'parameterName' => $parameterName,
                        'htmlId' => $htmlId,
                        'fieldData' => $data,
                        'htmlName' => $htmlName,
                        'isModal' => $isModal,
                    ])
                    ->toHtml();
            }
        }
        return '';
    }

    /**
     * The variant of its type a field uses: "multiple", "searchable", or "" when the type has no such variant
     *
     * @param array<string,mixed> $field the field's definition
     * @return string
     */
    private function getVariant(array $field): string
    {
        $variant = match (true) {
            !empty($field['multiple']) => 'multiple',
            !empty($field['searchable']) => 'searchable',
            default => '',
        };
        foreach ($this->customFields as $customField) {
            if ($customField['type'] === ($field['type'] ?? null) && ($customField['variant'] ?? '') === $variant) {
                return $variant;
            }
        }

        return '';
    }

    /**
     * Whether a custom field (etc/adminhtml/di.xml) is the one of a row field
     *
     * @param array<string,mixed> $field the field's definition
     * @param array<string,mixed> $customField
     * @return bool
     */
    private function isRenderedBy(array $field, array $customField): bool
    {
        return $customField['type'] === ($field['type'] ?? null)
            && ($customField['variant'] ?? '') === $this->getVariant($field);
    }

    /**
     * Where js/field/field-options.js gets the options of the fields that are no plain select
     *
     * The options themselves, or for a field with `depends_on` its source model and the field it depends on.
     *
     * @param array<int|string,array<string,mixed>> $rows the row fields
     * @return array<string, array<string, mixed>> by field
     * @throws LocalizedException
     */
    private function getFieldOptions(array $rows): array
    {
        $fieldOptions = [];
        foreach ($rows as $fieldName => $field) {
            if (($field['type'] ?? null) !== 'select') {
                continue;
            }
            if ($this->fieldOptions->isDependent($field)) {
                $parent = (string)$field['depends_on'];
                $parentField = $this->getParentField($parent, $rows);
                if ($parentField === null) {
                    throw new LocalizedException(
                        __('The row field "%1" depends on "%2", which doesn\'t exist.', (string)$fieldName, $parent)
                    );
                }
                if (!empty($parentField['multiple'])) {
                    throw new LocalizedException(__(
                        'The row field "%1" depends on "%2", which can\'t have several values.',
                        (string)$fieldName,
                        $parent
                    ));
                }
                $fieldOptions[(string)$fieldName] = [
                    'source' => $this->fieldOptions->encodeSource((string)$field['source_model']),
                    'dependsOn' => $parent,
                    // phpcs:ignore Magento2.Translation.ConstantUsage -- the label is declared by the row class
                    'dependsOnLabel' => (string)__($parentField['label'] ?? $parent),
                    'isParameter' => !isset($rows[$parent]),
                ];
            } elseif ($this->getVariant($field) !== '') {
                $fieldOptions[(string)$fieldName] = [
                    'options' => $this->fieldOptions->toList($this->fieldOptions->getOptions($field)),
                ];
            }
        }

        return $fieldOptions;
    }

    /**
     * The definition of the field another one depends on
     *
     * @param string $name
     * @param array<int|string,array<string,mixed>> $rows the row fields
     * @return array<string, mixed>|null null when there is no such field
     */
    protected function getParentField(string $name, array $rows): ?array
    {
        return $rows[$name] ?? null;
    }

    /**
     * Adds the name of the saved options of fields with `depends_on` (`<field>:items`): the form has no options of them
     *
     * @param array<int|string,array<string,mixed>> $rows decoded
     * @return array<int|string, array<string, mixed>>
     */
    private function addDependentItems(array $rows): array
    {
        $fields = $this->getRows();
        foreach (is_array($fields) ? $fields : [] as $fieldName => $field) {
            if ($this->getFieldType((string)$fieldName) !== 'select' || !$this->fieldOptions->isDependent($field)) {
                continue;
            }
            foreach ($rows as $index => $row) {
                $value = $row[$fieldName] ?? '';
                $parent = $row[$field['depends_on']] ?? '';
                if (!is_scalar($value) || !is_scalar($parent) || (string)$value === '') {
                    continue;
                }
                $ids = empty($field['multiple']) ? [(string)$value] : explode(',', (string)$value);
                $options = $this->fieldOptions->toList(
                    $this->fieldOptions->getDependentOptions((string)$field['source_model'], (string)$parent)
                );
                $rows[$index][$fieldName . self::ITEMS] = array_values(array_filter(
                    $options,
                    static fn (array $option): bool => in_array($option['id'], $ids, true)
                ));
            }
        }

        return $rows;
    }

    /**
     * The template of a table row (mage/template)
     *
     * @param AbstractElement $element
     * @param array<string,mixed> $fields the row fields
     * @param string $parameterName
     * @return string
     * @throws LocalizedException
     */
    public function getRepeaterTemplate(AbstractElement $element, array $fields, string $parameterName): string
    {
        return $this->renderRowTemplate($this->_repeaterTemplate, $element, $fields, $parameterName);
    }

    /**
     * The template of the "Edit Row" modal (mage/template)
     *
     * @param AbstractElement $element
     * @param array<string,mixed> $fields the row fields
     * @param string $parameterName
     * @return string
     * @throws LocalizedException
     */
    public function getRepeaterEditModalTemplate(AbstractElement $element, array $fields, string $parameterName): string
    {
        return $this->renderRowTemplate($this->_repeaterEditModalTemplate, $element, $fields, $parameterName);
    }

    /**
     * A row template rendered on one line
     *
     * @param string $template
     * @param AbstractElement $element
     * @param array<string,mixed> $fields
     * @param string $parameterName
     * @return string
     * @throws LocalizedException
     */
    private function renderRowTemplate(
        string $template,
        AbstractElement $element,
        array $fields,
        string $parameterName
    ): string {
        $html = $this->getLayout()->createBlock(static::class, '', ['data' => ['template' => $template]])
            ->addData(['element' => $element, 'fields' => $fields, 'parameterName' => $parameterName])
            ->toHtml();

        return str_replace(["\r\n", "\n", "\r"], '', $html);
    }

    /**
     * The form a custom field type adds once per rows field (the product grid of product fields)
     *
     * @param BlockInterface $block the custom field's `mainFormHtmlBlock` (etc/adminhtml/di.xml)
     * @param string $id
     * @return string
     * @throws LocalizedException
     */
    public function getMainFormHtml(BlockInterface $block, string $id): string
    {
        $form = $this->getLayout()->createBlock($block::class);

        return method_exists($form, 'getMainFormHtml') ? (string)$form->getMainFormHtml($id) : '';
    }

    /**
     * Config of the TinyMCE editors of wysiwyg row fields
     *
     * @return array<string, mixed>
     */
    public function getWysiwygConfig(): array
    {
        return [
            'turn_on' => false,
            'turn_on_modal' => false,
            'height' => '300px',
            'plugins' => [],
            'tinymce' => [
                'toolbar' => 'undo redo | styleselect | fontsizeselect | lineheight | forecolor backcolor'
                    . ' | bold italic underline | alignleft aligncenter alignright | numlist bullist',
                'plugins' => 'advlist lists',
                'content_css' => [
                    $this->assetRepository->getUrl('mage/adminhtml/wysiwyg/tiny_mce/themes/ui.css'),
                    $this->assetRepository->getUrl('Magento_PageBuilder::css/source/form/element/tinymce.css'),
                ],
            ],
        ];
    }

    /**
     * The config of js/rows.js
     *
     * @param string $uniqId id of this rendering (product grid, "Edit Row" modal)
     * @return array<string, mixed>
     * @throws LocalizedException
     * @throws NoSuchEntityException
     */
    public function getRowsConfig(string $uniqId): array
    {
        $element = $this->getElement();
        $rows = $this->getRows() ?: [];
        $parameterName = $this->getParameterName();
        // every row has an id, given by js/rows.js when the row is new
        $emptyRow = ['_id' => ''];
        $components = [];
        foreach ($rows as $fieldName => $rowData) {
            $emptyRow[(string)$fieldName] = '';
        }
        foreach ($this->customFields as $name => $customField) {
            $fields = [];
            foreach ($rows as $fieldName => $rowData) {
                if (!$this->isRenderedBy($rowData, $customField)) {
                    continue;
                }
                $fields[] = (string)$fieldName;
                foreach ((array)($customField['dataTmpl'] ?? []) as $suffix) {
                    $emptyRow[$fieldName . $suffix] = '';
                }
            }
            $components[] = ['name' => (string)$name, 'component' => $customField['component'], 'fields' => $fields];
        }

        return [
            'htmlId' => $element->getHtmlId(),
            'uniqId' => $uniqId,
            'parameterName' => $parameterName,
            'editorId' => 'mageos_row_editor_' . $uniqId,
            'rowTemplate' => $this->getRepeaterTemplate($element, $rows, $parameterName),
            'editTemplate' => $this->getRepeaterEditModalTemplate($element, $rows, $parameterName),
            'emptyRow' => $emptyRow,
            'newRow' => $this->getNewRow(),
            'visibleIf' => $this->getVisibilityConditions($rows),
            'validation' => $this->getValidationConfig($rows),
            'components' => $components,
            'addProductsField' => $this->getFirstProductField(),
            'productGridUrl' => $this->getUrl(
                'advanced_widget/product_widget/chooser',
                ['uniq_id' => 'mageos_product_selection_' . $uniqId, 'use_massaction' => 1]
            ),
            'fieldOptions' => $this->getFieldOptions($rows),
            'optionsUrl' => $this->getUrl('advanced_widget/row/options'),
            'categoryTreeUrl' => $this->getUrl('advanced_widget/category_widget/tree'),
            'cmsPages' => in_array('link', array_column($rows, 'type'), true) ? $this->pageList->getPages() : [],
            'rows' => array_values($this->getValues()),
            'uploadImageUrl' => $this->getUploadButtonOnClickActionUrl(),
            'mediaUrl' => $this->getMediaUrl(),
            'wysiwygConfig' => $this->getWysiwygConfig(),
        ];
    }
}
