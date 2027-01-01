<?php
declare(strict_types=1);

namespace MageOS\AdvancedWidget\Test\Integration;

use MageOS\AdvancedWidget\Block\Adminhtml\Product\Widget\Chooser;
use MageOS\AdvancedWidget\Block\Adminhtml\Renderer\Repeatable;
use MageOS\AdvancedWidget\Model\RepeatableValueEncoder;
use MageOS\AdvancedWidget\Test\Integration\Fixture\DependentOptions;
use MageOS\AdvancedWidget\Test\Integration\Fixture\GroupedOptions;
use MageOS\AdvancedWidget\Test\Integration\Fixture\SlideRows;
use Magento\Catalog\Api\Data\ProductInterface;
use Magento\Catalog\Test\Fixture\Product as ProductFixture;
use Magento\Config\Model\Config\Source\Yesno;
use Magento\Framework\App\Area;
use Magento\Framework\Data\Form;
use Magento\Framework\Data\Form\Element\AbstractElement;
use Magento\Framework\View\LayoutInterface;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DataFixtureStorageManager;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The rows parameter in the admin widget form: the table with the saved rows and their products.
 */
#[AppArea(Area::AREA_ADMINHTML)]
class RowsFieldTest extends TestCase
{
    /**
     * Test the saved rows are shown with the name and SKU of their products
     *
     * @magentoDbIsolation enabled
     */
    #[DataFixture(ProductFixture::class, ['sku' => 'mageos-aw-row', 'name' => 'AW row product'], 'product')]
    public function testTheSavedRowsAreShownWithTheirProducts(): void
    {
        $product = DataFixtureStorageManager::getStorage()->get('product');
        $this->assertInstanceOf(ProductInterface::class, $product);
        $encoder = Bootstrap::getObjectManager()->get(RepeatableValueEncoder::class);
        $element = $this->element($encoder->encode([
            ['title' => 'First "row"', 'body' => 'Text', 'product' => (string)$product->getId()],
            ['title' => 'Second row', 'body' => '', 'product' => ''],
        ]));

        $html = $element->toHtml();

        $this->assertStringContainsString('repeatable_widget_', $html);
        $this->assertStringContainsString('MageOS_AdvancedWidget/js/rows', $html);
        $this->assertStringContainsString('class="mageos-loader"', $html, 'until the script is loaded');
        $this->assertStringContainsString('mageos-aw-row', $html, 'the SKU of the row product');
        $this->assertStringContainsString('AW row product', $html, 'the name of the row product');
        $this->assertStringContainsString('First \\u0022row\\u0022', $html, 'the row values, as JSON');
        $this->assertStringContainsString('Second row', $html);
        $this->assertStringNotContainsString('could not be read', $html);
    }

    /**
     * Test a value that can't be read shows an empty table with a note instead of breaking the form
     */
    public function testAValueThatCantBeReadShowsAnEmptyTableWithANote(): void
    {
        $html = $this->element('^[`broken')->toHtml();

        $this->assertStringContainsString('repeatable_widget_', $html);
        $this->assertStringContainsString('could not be read and are shown empty', $html);
    }

    /**
     * Test "Edit Row" is a button, which the keyboard can press too
     */
    public function testEditRowIsAButton(): void
    {
        $template = $this->configOf([
            'title' => ['label' => 'Title', 'type' => 'text'],
            'note' => ['label' => 'Note', 'type' => 'text', 'preview' => false],
        ])['rowTemplate'];

        $this->assertMatchesRegularExpression('/<button type="button" class="[^"]*mageos-rows-edit"/', $template);
    }

    /**
     * Test "Add Products" is offered for rows with a product field only
     */
    public function testAddProductsIsOfferedForRowsWithAProductFieldOnly(): void
    {
        $this->assertStringContainsString('mageos-rows-add-products', $this->element('')->toHtml());

        $layout = Bootstrap::getObjectManager()->get(LayoutInterface::class);
        $renderer = $layout->createBlock(Repeatable::class);
        $this->assertInstanceOf(Repeatable::class, $renderer);
        $renderer->setRows(['title' => ['label' => 'Title', 'type' => 'text']]);

        $this->assertSame('', $renderer->getAddProductsButtonHtml());
    }

    /**
     * Test a field that links to other rows names their table, and every row has an input for its id
     */
    public function testLinkedRowsFieldsNameTheirSource(): void
    {
        $element = $this->element('');
        $renderer = $element->getRenderer();
        $this->assertInstanceOf(Repeatable::class, $renderer);
        $renderer->setRows(['colors' => [
            'label' => 'Colors', 'type' => 'row', 'multiple' => true, 'source' => 'filter1', 'source_label' => 'title',
        ]]);
        $html = $element->toHtml();

        $this->assertStringContainsString('data-rows-parameter="slides"', $html);
        $config = $renderer->getRowsConfig('test');
        $components = array_column($config['components'], 'fields', 'component');
        $this->assertSame(['colors'], $components['MageOS_AdvancedWidget/js/field/multiple-row']);
        $template = $config['rowTemplate'];
        foreach (['data-source="filter1"', 'data-source-label="title"', 'Select Colors', '[_id]'] as $expected) {
            $this->assertStringContainsString($expected, $template);
        }
    }

    /**
     * Test the options of a select field come from its source model, in the table and in the modal
     */
    public function testSelectOptionsOfASourceModel(): void
    {
        $element = $this->element('');
        $renderer = $element->getRenderer();
        $this->assertInstanceOf(Repeatable::class, $renderer);
        $renderer->setRows([
            'grouped' => ['label' => 'Grouped', 'type' => 'select', 'source_model' => GroupedOptions::class],
            'yesno' => ['label' => 'Yes/No', 'type' => 'select', 'source_model' => Yesno::class],
        ]);
        $element->toHtml();
        $config = $renderer->getRowsConfig('test');

        foreach (['rowTemplate', 'editTemplate'] as $template) {
            $html = (string)preg_replace('/\s+/', ' ', $config[$template]);
            $this->assertMatchesRegularExpression('/<option value="7".{1,90}> Seven &lt;b&gt; <\/option>/', $html);
            $this->assertMatchesRegularExpression(
                '/<optgroup label="Group[^"]+"> <option value="8".{1,90}> Eight <\/option> <\/optgroup>/',
                $html
            );
            $this->assertMatchesRegularExpression('/<option value="0".{1,90}> No <\/option>/', $html);
        }
    }

    /**
     * Test where the options of searchable, multiple and dependent fields come from, and the saved ones
     */
    public function testOptionsOfSearchableMultiselectAndDependentFields(): void
    {
        $element = $this->element('');
        $renderer = $element->getRenderer();
        $this->assertInstanceOf(Repeatable::class, $renderer);
        $dependent = ['depends_on' => 'parent', 'source_model' => DependentOptions::class];
        $renderer->setRows([
            'search' => ['label' => 'Search', 'type' => 'select', 'searchable' => true,
                'source_model' => GroupedOptions::class],
            'parent' => ['label' => 'Parent', 'type' => 'select', 'options' => ['a' => 'A']],
            'many' => ['label' => 'Many', 'type' => 'select', 'multiple' => true] + $dependent,
            'one' => ['label' => 'One', 'type' => 'select'] + $dependent,
        ]);
        $element->setValue([['search' => '7', 'parent' => 'a', 'many' => 'a2,gone,a1', 'one' => 'a1']]);
        $element->toHtml();
        $config = $renderer->getRowsConfig('test');

        $this->assertSame(['search', 'many', 'one'], array_keys($config['fieldOptions']));
        $this->assertSame(['7', '8'], array_column($config['fieldOptions']['search']['options'], 'id'));
        $this->assertSame('parent', $config['fieldOptions']['many']['dependsOn']);
        $this->assertSame('Parent', $config['fieldOptions']['many']['dependsOnLabel']);
        $this->assertSame(['One of a', 'Two of a'], array_column($config['rows'][0]['many:items'], 'name'));
        $this->assertSame(['One of a'], array_column($config['rows'][0]['one:items'], 'name'));
        $this->assertStringContainsString('Select Search', $config['rowTemplate']);
        $this->assertStringNotContainsString('One of', $config['rowTemplate'], 'loaded by the script');
        $components = array_column($config['components'], 'fields', 'name');
        $this->assertSame(['parent', 'one'], $components['selectFields']);
        $this->assertSame(['search'], $components['searchableSelectFields']);
        $this->assertSame(['many'], $components['multipleSelectFields']);
    }

    /**
     * Test `multiple` selects the component and the button of a field; types without it ignore it
     */
    public function testMultiple(): void
    {
        $element = $this->element('');
        $renderer = $element->getRenderer();
        $this->assertInstanceOf(Repeatable::class, $renderer);
        $renderer->setRows([
            'one' => ['label' => 'One', 'type' => 'category', 'multiple' => false],
            'many' => ['label' => 'Many', 'type' => 'category', 'multiple' => true],
            'related' => ['label' => 'Related', 'type' => 'product', 'multiple' => true],
            'main' => ['label' => 'Main', 'type' => 'product'],
            'picture' => ['label' => 'Picture', 'type' => 'image', 'multiple' => true],
        ]);
        $element->toHtml();
        $config = $renderer->getRowsConfig('test');
        $components = array_column($config['components'], 'fields', 'name');

        $this->assertSame(['one'], $components['categoryFields']);
        $this->assertSame(['many'], $components['multipleCategoryFields']);
        $this->assertSame(['main'], $components['productFields']);
        $this->assertSame(['related'], $components['multipleProductFields']);
        $this->assertSame(['picture'], $components['multipleImageFields']);
        $this->assertSame('main', $config['addProductsField'], 'Add Products fills a field with one product');
        $this->assertArrayNotHasKey('related_sku', $config['emptyRow']);
        foreach (['Select Category', 'Select Categories', 'Select Products'] as $button) {
            $this->assertSame(1, substr_count($config['rowTemplate'], '<span>' . $button . '</span>'), $button);
        }
    }

    /**
     * Test the default values of a new row: names are added, saved rows are not changed
     */
    public function testDefaultsOfANewRow(): void
    {
        $encoder = Bootstrap::getObjectManager()->get(RepeatableValueEncoder::class);
        $config = $this->configOf([
            'title' => ['label' => 'Title', 'type' => 'text', 'default' => 'A "title"'],
            'on' => ['label' => 'On', 'type' => 'toggle', 'default' => true],
            'off' => ['label' => 'Off', 'type' => 'toggle', 'default' => false],
            'categories' => ['label' => 'C', 'type' => 'category', 'multiple' => true, 'default' => [2]],
            'link' => ['label' => 'Link', 'type' => 'link', 'default' => 'category:2'],
            'color' => ['label' => 'Color', 'type' => 'colorpicker', 'default' => '#FF0000'],
            'none' => ['label' => 'None', 'type' => 'text'],
        ], $encoder->encode([['title' => 'Saved']]));

        $row = $config['newRow'];
        $this->assertSame('A "title"', $row['title']);
        $this->assertSame(['1', '0', '2'], [$row['on'], $row['off'], $row['categories']]);
        $this->assertSame('Default Category', $row['categories:items'][0]['name']);
        $this->assertSame(['category:2', 'Default Category'], [
            $row['link:items'][0]['id'],
            $row['link:items'][0]['name'],
        ]);
        $this->assertSame('rgb(255, 0, 0)', $row['color']);
        $this->assertArrayNotHasKey('none', $row);
        $this->assertSame(
            [['title' => 'Saved', 'color' => 'rgb(255, 0, 0)']],
            $config['rows'],
            'a row saved before the colour field existed starts with its default colour'
        );
        $this->assertNotSame([], $config['cmsPages']);
    }

    /**
     * Test the config of `validate`: rules with and without a parameter, the message, the scripts of own rules in use
     */
    public function testValidationRules(): void
    {
        $renderer = Bootstrap::getObjectManager()->create(
            Repeatable::class,
            ['validationRules' => ['my-rule' => 'Vendor_Module/js/my-rule', 'other-rule' => 'Vendor_Module/js/other']]
        );
        $this->assertInstanceOf(Repeatable::class, $renderer);
        $element = $this->element('');
        $renderer->setRows([
            'plain' => ['label' => 'Plain', 'type' => 'text'],
            'url' => ['label' => 'Url', 'type' => 'text', 'validate' => ['validate-url', 'pattern' => '^<%"a"$'],
                'validate_message' => 'Say "a"'],
            'own' => ['label' => 'Own', 'type' => 'select', 'options' => [], 'validate' => ['my-rule' => 5]],
            'same' => ['label' => 'Same', 'type' => 'text', 'validate' => ['my-rule']],
        ]);
        $renderer->render($element);

        $this->assertSame([
            'rules' => [
                'url' => ['validate-url' => true, 'pattern' => '^<%"a"$'],
                'own' => ['my-rule' => 5],
                'same' => ['my-rule' => true],
            ],
            'messages' => ['url' => 'Say "a"'],
            'scripts' => ['Vendor_Module/js/my-rule'],
        ], $renderer->getRowsConfig('test')['validation']);
    }

    /**
     * Test the conditions of `visible_if`
     */
    public function testVisibleIf(): void
    {
        $rows = [
            'kind' => ['label' => 'Kind', 'type' => 'select', 'options' => ['a' => 'A', 'b' => 'B']],
            'on' => ['label' => 'On', 'type' => 'toggle'],
            'ids' => ['label' => 'Ids', 'type' => 'select', 'multiple' => true, 'options' => ['1' => 'One']],
            'text' => ['label' => 'Text', 'type' => 'text',
                'visible_if' => ['kind' => ['a', 'b'], 'on' => true, 'ids' => 1]],
        ];

        $this->assertSame(['text' => [
            ['field' => 'kind', 'values' => ['a', 'b'], 'multiple' => false],
            ['field' => 'on', 'values' => ['1'], 'multiple' => false],
            ['field' => 'ids', 'values' => ['1'], 'multiple' => true],
        ]], $this->configOf($rows)['visibleIf']);

        $this->expectExceptionMessage('The row field "text" depends on "kind", which doesn\'t exist');
        unset($rows['kind']);
        $this->configOf($rows);
    }

    /**
     * Test a field can't depend on a field that doesn't exist, or that has several values
     *
     * @param array<string,mixed> $parent
     * @param string $message
     * @dataProvider invalidParents
     */
    #[DataProvider('invalidParents')]
    public function testAFieldWithAnInvalidParent(array $parent, string $message): void
    {
        $element = $this->element('');
        $renderer = $element->getRenderer();
        $this->assertInstanceOf(Repeatable::class, $renderer);
        $renderer->setRows([
            'one' => ['label' => 'One', 'type' => 'select', 'depends_on' => 'parent',
                'source_model' => DependentOptions::class],
        ] + $parent);

        $this->expectExceptionMessage('The row field "one" depends on "parent", which ' . $message);
        $element->toHtml();
    }

    /**
     * Invalid parents
     *
     * @return array<string, array{array<string,mixed>, string}>
     */
    public static function invalidParents(): array
    {
        $parent = ['label' => 'Parent', 'type' => 'select', 'options' => ['a' => 'A'], 'multiple' => true];

        return [
            'missing' => [[], "doesn't exist"],
            'several values' => [['parent' => $parent], "can't have several values"],
        ];
    }

    /**
     * Test the grid of "Add Products" starts with a checkbox for each product, the grid for one product has none
     */
    #[DataFixture(ProductFixture::class, ['sku' => 'mageos-aw-grid'])]
    public function testTheGridOfAddProductsHasCheckboxes(): void
    {
        $layout = Bootstrap::getObjectManager()->get(LayoutInterface::class);
        $grid = $layout->createBlock(Chooser::class, '', ['data' => ['id' => 'many', 'use_massaction' => '1']]);
        $this->assertInstanceOf(Chooser::class, $grid);
        $html = $grid->toHtml();

        $this->assertSame(
            ['in_products', 'chooser_thumbnail', 'entity_id', 'chooser_sku', 'chooser_name'],
            array_keys($grid->getColumns())
        );
        $this->assertStringContainsString('mageos-aw-grid', $html);
        $this->assertMatchesRegularExpression('/<input type="checkbox" name="in_products" value="\d+"/', $html);

        $this->assertStringNotContainsString('<select name="in_products"', $html, 'no filter for the checkboxes');

        $single = $layout->createBlock(Chooser::class, '', ['data' => ['id' => 'one']])->toHtml();
        $this->assertStringNotContainsString('name="in_products"', $single);
    }

    /**
     * The config of js/rows.js for rows with these fields
     *
     * @param array<string,array<string,mixed>> $fields
     * @param string $value
     * @return array<string, mixed>
     */
    private function configOf(array $fields, string $value = ''): array
    {
        $element = $this->element($value);
        $renderer = $element->getRenderer();
        $this->assertInstanceOf(Repeatable::class, $renderer);
        $renderer->setRows($fields);
        $element->toHtml();

        return $renderer->getRowsConfig('test');
    }

    /**
     * The rows parameter of a widget form, prepared by its Rows block as Magento's widget form does
     *
     * @param string $value the stored value
     */
    private function element(string $value): AbstractElement
    {
        $objectManager = Bootstrap::getObjectManager();
        $form = $objectManager->create(Form::class);
        $element = $form->addField('options_fieldset_slides', 'label', [
            'name' => 'parameters[slides]',
            'label' => 'Slides',
            'value' => $value,
        ]);
        $objectManager->get(LayoutInterface::class)->createBlock(SlideRows::class)->prepareElementHtml($element);

        return $element;
    }
}
