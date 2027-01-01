<?php
declare(strict_types=1);

namespace MageOS\AdvancedWidget\Test\Unit\Block\Adminhtml\Renderer;

use MageOS\AdvancedWidget\Block\Adminhtml\Renderer\Repeatable;
use MageOS\AdvancedWidget\Model\CategoryList;
use MageOS\AdvancedWidget\Model\FieldValue;
use Magento\Catalog\Helper\Image as ImageHelper;
use Magento\Catalog\Model\Product;
use Magento\Catalog\Model\ResourceModel\Product\Collection;
use Magento\Catalog\Model\ResourceModel\Product\CollectionFactory;
use Magento\Framework\Escaper;
use Magento\Framework\TestFramework\Unit\Helper\ObjectManager;
use PHPUnit\Framework\TestCase;

/**
 * Magento's ObjectManager helper mocks every other constructor argument of the renderer.
 */
#[\PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations]
class RepeatableTest extends TestCase
{
    /**
     * Renderer
     *
     * @param array<int|string,mixed> $rows
     * @param array<string,mixed> $definitions
     * @return Repeatable
     */
    private function renderer(array $rows, array $definitions = []): Repeatable
    {
        $product = $this->createStub(Product::class);
        $product->method('getId')->willReturn(1);
        $product->method('getSku')->willReturn('24-MB04');
        $product->method('getName')->willReturn('Strive Shoulder Pack');
        // only product 1 exists; the renderer asks for every product in one query
        $collection = $this->createMock(Collection::class);
        $collection->method('addIdFilter')->willReturnSelf();
        $collection->method('addAttributeToSelect')->willReturnSelf();
        $collection->method('getItems')->willReturn([1 => $product]);
        $collectionFactory = $this->createMock(CollectionFactory::class);
        $collectionFactory->expects($this->atMost(1))->method('create')->willReturn($collection);
        $imageHelper = $this->createStub(ImageHelper::class);
        $imageHelper->method('init')->willReturnSelf();
        $imageHelper->method('getUrl')->willReturn('https://shop.test/thumb.jpg');

        // only category 4 exists
        $categoryList = $this->createStub(CategoryList::class);
        $categoryList->method('describe')->willReturn([4 => ['name' => 'Bags', 'path' => 'Default Category / Gear']]);

        $objectManager = new ObjectManager($this);
        // Magento\Backend\Block\Template falls back to the global object manager for these helpers
        $objectManager->prepareObjectManager([
            [\Magento\Framework\Json\Helper\Data::class, $this->createStub(\Magento\Framework\Json\Helper\Data::class)],
            [\Magento\Directory\Helper\Data::class, $this->createStub(\Magento\Directory\Helper\Data::class)],
        ]);
        $renderer = $objectManager->getObject(Repeatable::class, [
            'productCollectionFactory' => $collectionFactory,
            'imageHelper' => $imageHelper,
            'fieldValue' => new FieldValue(new Escaper()),
            'categoryList' => $categoryList,
        ]);
        $this->assertInstanceOf(Repeatable::class, $renderer);
        // the block takes the escaper from its context, which is mocked
        (fn () => $this->_escaper = new Escaper())->call($renderer);
        $element = $objectManager->getObject(\Magento\Framework\Data\Form\Element\Text::class);
        $this->assertInstanceOf(\Magento\Framework\Data\Form\Element\Text::class, $element);
        $element->setValue($rows);
        // what render() does before it renders the template
        (fn () => $this->element = $element)->call($renderer);
        if ($definitions) {
            // what Rows::prepareElementHtml() passes: the row class's field definitions
            $renderer->setRows($definitions);
        }

        return $renderer;
    }

    /**
     * Test row whose product was deleted is kept
     */
    public function testRowWhoseProductWasDeletedIsKept(): void
    {
        $values = $this->renderer([
            ['title' => 'existing', 'product' => '1'],
            ['title' => 'deleted product', 'product' => '999'],
            ['title' => 'no product', 'product' => ''],
        ])->getValues();

        $this->assertSame(['existing', 'deleted product', 'no product'], array_column($values, 'title'));
        $this->assertSame('24-MB04', $values[0]['product_sku']);
        $this->assertSame('Strive Shoulder Pack', $values[0]['product_name']);
        $this->assertSame('999', $values[1]['product']);
        $this->assertSame('Product ID 999 not found', $values[1]['product_name']);
        $this->assertSame('', $values[1]['product_sku']);
    }

    /**
     * Test display keys of A product field are not looked up as products
     */
    public function testDisplayKeysOfAProductFieldAreNotLookedUpAsProducts(): void
    {
        $values = $this->renderer([
            [
                'title' => 'row',
                'product' => '1',
                'product_sku' => 'OLD',
                'product_name' => 'Old name',
                'product_image' => 'x',
            ],
        ])->getValues();

        $this->assertCount(1, $values);
        $this->assertSame('24-MB04', $values[0]['product_sku']);
    }

    /**
     * Test only fields declared as product are looked up
     */
    public function testOnlyFieldsDeclaredAsProductAreLookedUp(): void
    {
        $values = $this->renderer(
            [['product_label' => 'Best seller', 'featured' => '1', 'title' => 'row']],
            [
                'product_label' => ['label' => 'Label', 'type' => 'text'],
                'featured' => ['label' => 'Product', 'type' => 'product'],
                'title' => ['label' => 'Title', 'type' => 'text'],
            ]
        )->getValues();

        $this->assertSame('Best seller', $values[0]['product_label']);
        $this->assertArrayNotHasKey('product_label_name', $values[0]);
        $this->assertSame('24-MB04', $values[0]['featured_sku']);
        $this->assertSame('Strive Shoulder Pack', $values[0]['featured_name']);
    }

    /**
     * Test a product field with `multiple` gives the list of its products, in order, and keeps the stored ids
     */
    public function testProductsFieldGivesTheListOfItsProducts(): void
    {
        $values = $this->renderer(
            [['items' => '999,1', 'title' => 'row'], ['items' => '', 'title' => 'empty']],
            [
                'items' => ['label' => 'Products', 'type' => 'product', 'multiple' => true],
                'title' => ['label' => 'Title', 'type' => 'text'],
            ]
        )->getValues();

        $this->assertSame('999,1', $values[0]['items']);
        $this->assertSame([
            ['id' => '999', 'name' => 'Product ID 999 not found', 'detail' => '', 'image' => ''],
            [
                'id' => '1',
                'name' => 'Strive Shoulder Pack',
                'detail' => '24-MB04',
                'image' => 'https://shop.test/thumb.jpg',
            ],
        ], $values[0]['items:items']);
        $this->assertSame([], $values[1]['items:items']);
    }

    /**
     * Test category fields give the list of their categories, in order
     */
    public function testCategoryFieldsGiveTheListOfTheirCategories(): void
    {
        $values = $this->renderer(
            [['one' => '4', 'many' => '99,4', 'title' => '4']],
            [
                'one' => ['label' => 'Category', 'type' => 'category'],
                'many' => ['label' => 'Categories', 'type' => 'category', 'multiple' => true],
                'title' => ['label' => 'Title', 'type' => 'text'],
            ]
        )->getValues();

        $bags = ['id' => '4', 'name' => 'Bags', 'detail' => 'Default Category / Gear', 'image' => ''];
        $this->assertSame([$bags], $values[0]['one:items']);
        $this->assertSame(
            [['id' => '99', 'name' => 'Category ID 99 not found', 'detail' => '', 'image' => ''], $bags],
            $values[0]['many:items']
        );
        $this->assertSame('99,4', $values[0]['many']);
        $this->assertArrayNotHasKey('title:items', $values[0]);
    }

    /**
     * Test declared product field whose product was deleted keeps the row
     */
    public function testDeclaredProductFieldWhoseProductWasDeletedKeepsTheRow(): void
    {
        $values = $this->renderer(
            [['product' => '999', 'title' => 'row']],
            [
                'product' => ['label' => 'Product', 'type' => 'product'],
                'title' => ['label' => 'Title', 'type' => 'text'],
            ]
        )->getValues();

        $this->assertSame('row', $values[0]['title']);
        $this->assertSame('Product ID 999 not found', $values[0]['product_name']);
    }

    /**
     * Test no value gives no rows
     */
    public function testNoValueGivesNoRows(): void
    {
        $this->assertSame([], $this->renderer([])->getValues());
    }

    /**
     * Test row values are decoded for the form
     */
    public function testRowValuesAreDecodedForTheForm(): void
    {
        $values = $this->renderer([['title' => 'Tom &amp;amp; Jerry &lt;b&gt;']])->getValues();

        $this->assertSame('Tom & Jerry <b>', $values[0]['title']);
    }

    /**
     * Test description keeps only simple formatting
     *
     * @param string $description
     * @param string $expected
     * @dataProvider descriptions
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('descriptions')]
    public function testDescriptionKeepsOnlySimpleFormatting(string $description, string $expected): void
    {
        $this->assertSame($expected, $this->renderer([])->escapeDescription($description));
    }

    /**
     * Test description is translated
     */
    public function testDescriptionIsTranslated(): void
    {
        $renderer = $this->createMock(\Magento\Framework\Phrase\RendererInterface::class);
        $renderer->method('render')->willReturnCallback(
            static fn (array $source): string => $source[0] === 'Optional <em>short</em> text'
                ? 'Testo <em>breve</em>'
                : $source[0]
        );
        $previous = \Magento\Framework\Phrase::getRenderer();
        \Magento\Framework\Phrase::setRenderer($renderer);
        try {
            $this->assertSame(
                'Testo <em>breve</em>',
                $this->renderer([])->escapeDescription('Optional <em>short</em> text')
            );
        } finally {
            \Magento\Framework\Phrase::setRenderer($previous);
        }
    }

    /**
     * Descriptions
     *
     * @return array<string, string[]>
     */
    public static function descriptions(): array
    {
        return [
            'plain text' => ['26 x 26px', '26 x 26px'],
            'quote and backslash' => ["The card's path C:\\temp", 'The card&#039;s path C:\temp'],
            'formatting' => [
                '<strong>Title, Text</strong>: only the label',
                '<strong>Title, Text</strong>: only the label',
            ],
            'line break' => ['one<br/>two', 'one<br>two'],
            'event handler' => ['<b onclick="x()">b</b>', '<b>b</b>'],
            'other tag only' => ['<script>x()</script>', '&lt;script&gt;x()&lt;/script&gt;'],
            'other tag next to formatting' => ['<b>b</b><img src="x" onerror="x()">', '<b>b</b>'],
            'escaped tag stays text' => ['<b>b</b> &lt;i&gt;', '<b>b</b> &lt;i&gt;'],
            'less-than sign' => ['height < 5px', 'height &lt; 5px'],
            'tag name that only starts alike' => ['<base href="x">', '&lt;base href=&quot;x&quot;&gt;'],
            'empty' => ['', ''],
        ];
    }

    /**
     * Test a field named like a display key of a product field keeps its value
     */
    public function testAFieldNamedLikeADisplayKeyKeepsItsValue(): void
    {
        $values = $this->renderer(
            [['product' => '1', 'product_name' => 'My own name', 'product_items' => 'text']],
            [
                'product' => ['label' => 'Product', 'type' => 'product'],
                'product_name' => ['label' => 'Name', 'type' => 'text'],
                'product_items' => ['label' => 'Items', 'type' => 'text'],
            ]
        )->getValues();

        $this->assertSame('My own name', $values[0]['product_name']);
        $this->assertSame('text', $values[0]['product_items']);
        $this->assertSame('24-MB04', $values[0]['product_sku']);
        $this->assertSame([[
            'id' => '1',
            'name' => 'Strive Shoulder Pack',
            'detail' => '24-MB04',
            'image' => 'https://shop.test/thumb.jpg',
        ]], $values[0]['product:items']);
    }

    /**
     * Test a colour that was cleared stays empty; a row saved before the field existed gets the default
     */
    public function testColours(): void
    {
        $values = $this->renderer(
            [['color' => '', 'other' => '#123456'], ['title' => 'before the field'], ['color' => 'red']],
            [
                'color' => ['label' => 'Color', 'type' => 'colorpicker', 'default' => '#1E88E5'],
                'other' => ['label' => 'Other', 'type' => 'colorpicker'],
            ]
        )->getValues();

        $this->assertSame(['', 'rgb(30, 136, 229)', 'red'], array_column($values, 'color'));
        $this->assertSame(['#123456', 'rgb(255, 255, 255)', 'rgb(255, 255, 255)'], array_column($values, 'other'));
    }
}
