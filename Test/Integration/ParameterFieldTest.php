<?php
declare(strict_types=1);

namespace MageOS\AdvancedWidget\Test\Integration;

use MageOS\AdvancedWidget\Block\WidgetField\Field;
use MageOS\AdvancedWidget\Model\Source\ProductAttributeValues;
use MageOS\AdvancedWidget\Test\Integration\Fixture\DependentZeroOptions;
use Magento\Catalog\Block\Product\Widget\NewWidget;
use Magento\Framework\App\Area;
use Magento\Framework\Data\Form;
use Magento\Framework\Data\Form\Element\AbstractElement;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\View\LayoutInterface;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Helper\Bootstrap;
use Magento\Widget\Block\Adminhtml\Widget\Options;
use Magento\Widget\Model\Config\Converter;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * A row field type as a widget parameter of its own, in the admin widget form.
 */
#[AppArea(Area::AREA_ADMINHTML)]
class ParameterFieldTest extends TestCase
{
    /**
     * Test the field posts one value under the name of the parameter, and shows what the saved value is
     */
    public function testTheFieldHasTheNameOfTheParameterAndItsSavedValue(): void
    {
        $element = $this->element(['type' => 'link'], 'category:2', true);
        $config = $this->configOf($element);

        $this->assertStringContainsString('name="parameters[target]"', $config['rowTemplate']);
        $this->assertStringNotContainsString('parameters[target][', $config['rowTemplate']);
        $this->assertStringContainsString('required-entry', $config['rowTemplate']);
        $this->assertSame('', $config['editTemplate']);
        $this->assertCount(1, $config['rows']);
        $this->assertSame('category:2', $config['rows'][0]['target']);
        $this->assertSame('Default Category', $config['rows'][0]['target:items'][0]['name']);
        $this->assertNull($element->getData('value'), 'the label of the parameter would show it as text');
        $this->assertStringNotContainsString('mageos_modal_product_selection_', $element->toHtml());
        $this->assertStringContainsString('class="mageos-loader"', $element->toHtml());
    }

    /**
     * Test the flags of widget.xml, which are text there
     */
    public function testFlagsAreTextInWidgetXml(): void
    {
        foreach (['true' => 'multipleProductFields', 'false' => 'productFields'] as $flag => $expected) {
            $element = $this->element(['type' => 'product', 'multiple' => $flag], '');
            $components = array_column($this->configOf($element)['components'], 'fields', 'name');

            $this->assertSame([$expected => ['target']], array_filter($components));
            $this->assertSame(
                $flag === 'false',
                str_contains($element->toHtml(), 'mageos_modal_product_selection_'),
                'the grid for one product'
            );
        }
    }

    /**
     * Test a value escaped by the CMS Widget element is shown as it was entered
     */
    public function testAnEscapedValueIsDecoded(): void
    {
        $config = $this->configOf($this->element(['type' => 'link'], 'url:https://example.com/?a=1&amp;amp;b=2'));

        $this->assertSame('url:https://example.com/?a=1&b=2', $config['rows'][0]['target']);
    }

    /**
     * Test the default is the value of a new widget, not of a saved one without the value
     */
    public function testTheDefaultIsTheValueOfANewWidget(): void
    {
        $field = ['type' => 'toggle', 'default' => '1'];

        $options = Bootstrap::getObjectManager()->get(LayoutInterface::class)->createBlock(Options::class);
        $this->assertInstanceOf(Options::class, $options);

        $new = $this->element($field, '', false, $options);
        $this->assertSame('1', $this->configOf($new)['rows'][0]['target']);

        $options->setData('widget_values', ['title' => 'Saved']);
        $saved = $this->element($field, '', false, $options);
        $this->assertSame('', $this->configOf($saved)['rows'][0]['target']);
    }

    /**
     * Test a default is the stored value of the field: widget.xml gives a boolean as text, and several values as a list
     *
     * @param array<string, mixed> $field
     * @param string $expected
     * @dataProvider defaults
     */
    #[DataProvider('defaults')]
    public function testTheDefaultAsWidgetXmlGivesIt(array $field, string $expected): void
    {
        $options = Bootstrap::getObjectManager()->create(Options::class);
        $new = $this->configOf($this->element($field, '', false, $options));
        $this->assertSame($expected, $new['rows'][0]['target']);

        // switched off or cleared, and opened again
        $options->setData('widget_values', ['title' => 'Saved', 'target' => '0']);
        $off = $this->configOf($this->element($field, '0', false, $options));
        $this->assertSame('0', $off['rows'][0]['target']);
        $options->setData('widget_values', ['title' => 'Saved']);
        $cleared = $this->configOf($this->element($field, '', false, $options));
        $this->assertSame('', $cleared['rows'][0]['target']);
    }

    /**
     * Defaults and the values they are stored as
     *
     * @return array<string, array{array<string, mixed>, string}>
     */
    public static function defaults(): array
    {
        $select = ['type' => 'select', 'options' => ['red' => 'Red', 'blue' => 'Blue', 'true' => 'Yes']];

        return [
            'toggle, text true' => [['type' => 'toggle', 'default' => 'true'], '1'],
            'toggle, text false' => [['type' => 'toggle', 'default' => 'false'], '0'],
            'toggle, true' => [['type' => 'toggle', 'default' => true], '1'],
            'toggle, false' => [['type' => 'toggle', 'default' => false], '0'],
            'toggle, 1' => [['type' => 'toggle', 'default' => '1'], '1'],
            'toggle, none' => [['type' => 'toggle'], ''],
            'list' => [$select + ['multiple' => 'true', 'default' => ['a' => 'red', 'b' => 'blue']], 'red,blue'],
            'empty list' => [$select + ['multiple' => 'true', 'default' => []], ''],
            'list as text' => [$select + ['multiple' => 'true', 'default' => 'red,blue'], 'red,blue'],
            'an option called true' => [$select + ['default' => 'true'], 'true'],
        ];
    }

    /**
     * Test zeros in widget.xml, which Magento reads as empty arrays
     *
     * @param string $xml
     * @param string $expected
     * @dataProvider zeros
     */
    #[DataProvider('zeros')]
    public function testAZeroInWidgetXml(string $xml, string $expected): void
    {
        $options = Bootstrap::getObjectManager()->create(Options::class);
        $config = $this->configOf($this->element($this->readXml($xml), '', false, $options));

        $this->assertSame($expected, $config['rows'][0]['target']);
    }

    /**
     * Defaults in widget.xml and the values they are stored as
     *
     * @return array<string, array{string, string}>
     */
    public static function zeros(): array
    {
        $options = '<item name="options"><item name="0">None</item><item name="blue">Blue</item></item>';
        $blue = '<item name="options"><item name="blue">Blue</item></item>';
        $select = '<item name="type">select</item>';
        $multiple = $select . '<item name="multiple">true</item>';
        $list = '<item name="default"><item name="a">%s</item><item name="b">%s</item></item>';

        return [
            'first in a list' => [$multiple . $options . sprintf($list, '0', 'blue'), '0,blue'],
            'last in a list' => [$multiple . $options . sprintf($list, 'blue', '0'), 'blue,0'],
            'alone in a list' => [$multiple . $options . '<item name="default"><item name="a">0</item></item>', '0'],
            'empty list' => [$multiple . $options . '<item name="default"/>', ''],
            'one value' => [$select . $options . '<item name="default">0</item>', '0'],
            'one value, searchable' => [
                $select . '<item name="searchable">true</item>' . $options . '<item name="default">0</item>',
                '0',
            ],
            'left empty, no option 0' => [$select . $blue . '<item name="default"/>', ''],
            'toggle' => ['<item name="type">toggle</item><item name="default">0</item>', '0'],
            'not multiple' => [
                $select . '<item name="multiple">0</item>' . $options . '<item name="default">0</item>',
                '0',
            ],
            'empty colour' => ['<item name="type">colorpicker</item><item name="default"/>', 'rgb(255, 255, 255)'],
        ];
    }

    /**
     * Test an empty default of a field that depends on another one is "0" only when that is one of its options
     */
    public function testAnEmptyDefaultOfADependentField(): void
    {
        $xml = '<item name="type">select</item><item name="source_model">' . DependentZeroOptions::class . '</item>'
            . '<item name="default"/><item name="depends_on">%s</item>';
        $options = Bootstrap::getObjectManager()->create(Options::class);
        $options->setData('widget_type', NewWidget::class);

        // the default of "display_type" is "all_products", "products_count" has another one
        foreach (['display_type' => '0', 'products_count' => ''] as $parent => $expected) {
            $element = $this->element($this->readXml(sprintf($xml, $parent)), '', false, $options);
            $this->assertSame($expected, $this->configOf($element)['rows'][0]['target'], $parent);
        }
    }

    /**
     * Test an option with the label "0" is offered
     */
    public function testAnOptionCalledZero(): void
    {
        $options = '<item name="options"><item name="none">0</item><item name="blue">Blue</item></item>';
        $select = '<item name="type">select</item>' . $options;

        $dropdown = $this->configOf($this->element($this->readXml($select), ''))['rowTemplate'];
        $this->assertMatchesRegularExpression('~<option value="none"[^/]*>\s*0\s*</option>~', $dropdown);

        $list = $this->configOf($this->element($this->readXml($select . '<item name="multiple">true</item>'), ''));
        $this->assertSame(['0', 'Blue'], array_column($list['fieldOptions']['target']['options'], 'name'));
    }

    /**
     * Test the index of a row is not read from its values: a parameter can be called "index"
     */
    public function testTheRowIndexIsNotAValue(): void
    {
        $config = $this->configOf($this->element(['type' => 'toggle'], '1', false, null, 'index'));

        $this->assertSame('1', $config['rows'][0]['index']);
        $this->assertStringContainsString('name="parameters[index]"', $config['rowTemplate']);
        $this->assertStringContainsString('data-id="<%- rowIndex %>"', $config['rowTemplate']);
        $this->assertStringNotContainsString('<%- data.index %>', $config['rowTemplate']);
    }

    /**
     * The definition of a field as Magento reads it from widget.xml
     *
     * @param string $items
     * @return array<string, mixed>
     */
    private function readXml(string $items): array
    {
        $document = new \DOMDocument();
        $document->loadXML(
            '<widgets><widget id="test" class="Test"><parameters>'
            . '<parameter name="target" xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance" xsi:type="block">'
            . '<block class="Test"><data><item name="field">' . $items . '</item></data></block>'
            . '</parameter></parameters></widget></widgets>'
        );
        $widgets = Bootstrap::getObjectManager()->create(Converter::class)->convert($document);

        return $widgets['test']['parameters']['target']['helper_block']['data']['field'];
    }

    /**
     * Test a field type that doesn't exist, or that only works in rows, is named
     */
    public function testAFieldTypeThatCannotBeUsed(): void
    {
        foreach (['lnk', 'text', 'wysiwyg'] as $type) {
            try {
                $this->element(['type' => $type], '');
                $this->fail($type);
            } catch (LocalizedException $exception) {
                $this->assertSame(
                    'The widget parameter "target" can\'t have the field type "' . $type . '".',
                    $exception->getMessage()
                );
            }
        }
    }

    /**
     * Test the options depend on another parameter of the widget: its label, and the names of the saved options
     */
    public function testOptionsThatDependOnAnotherParameter(): void
    {
        $options = Bootstrap::getObjectManager()->create(Options::class);
        $options->setData('widget_type', NewWidget::class);
        $field = [
            'type' => 'select',
            'multiple' => 'true',
            'depends_on' => 'display_type',
            'source_model' => ProductAttributeValues::class,
        ];

        $new = $this->configOf($this->element($field, '', false, $options));
        $this->assertSame('display_type', $new['fieldOptions']['target']['dependsOn']);
        $this->assertSame('Display Type', $new['fieldOptions']['target']['dependsOnLabel']);
        $this->assertTrue($new['fieldOptions']['target']['isParameter']);
        $this->assertSame('all_products', $new['rows'][0]['display_type'], 'the default of the other parameter');

        $values = Bootstrap::getObjectManager()->get(ProductAttributeValues::class)->getOptions('tax_class_id');
        $saved = array_values(array_filter($values, static fn (array $value): bool => (string)$value['value'] === '2'));
        $this->assertCount(1, $saved);
        $options->setData('widget_values', ['display_type' => 'tax_class_id', 'target' => '2']);
        $config = $this->configOf($this->element($field, '2', false, $options));
        $this->assertSame('tax_class_id', $config['rows'][0]['display_type']);
        $this->assertSame(
            [['id' => '2', 'name' => (string)$saved[0]['label'], 'detail' => '']],
            $config['rows'][0]['target:items']
        );
    }

    /**
     * Test a parameter that doesn't exist is named
     */
    public function testAParameterThatOptionsCannotDependOn(): void
    {
        $options = Bootstrap::getObjectManager()->create(Options::class);
        $options->setData('widget_type', NewWidget::class);
        $field = ['type' => 'select', 'depends_on' => 'nothing', 'source_model' => ProductAttributeValues::class];

        $this->expectException(LocalizedException::class);
        $this->expectExceptionMessage('The row field "target" depends on "nothing", which doesn\'t exist.');
        $this->element($field, '', false, $options);
    }

    /**
     * Test Magento's script finds the folder in the URL of the media gallery
     */
    public function testTheFolderOfTheMediaGallery(): void
    {
        $url = $this->configOf($this->element(['type' => 'image'], ''))['uploadImageUrl'];

        // mage/adminhtml/browser.js, setPathId()
        $this->assertSame(1, preg_match('~(&|/|%26)current_tree_path(=|/)(.+?)(/|$)~', $url, $match), $url);
        $this->assertSame('d3lzaXd5Zw--', $match[3]);
        $this->assertStringContainsString('isAjax=true', $url);
    }

    /**
     * The config the field gives to its script
     *
     * @param AbstractElement $element
     * @return array<string, mixed>
     */
    private function configOf(AbstractElement $element): array
    {
        $this->assertSame(1, preg_match('/parameter-field\', (\{.*\}), \'#/s', $element->toHtml(), $match));
        $config = json_decode($match[1], true, 512, JSON_THROW_ON_ERROR);
        $this->assertIsArray($config);

        return $config;
    }

    /**
     * A parameter of a widget form, prepared as Magento's widget form does
     *
     * @param array<string,mixed> $field
     * @param string $value the stored value
     * @param bool $isRequired
     * @param Options|null $options the widget form
     * @param string $name of the parameter
     * @return AbstractElement
     */
    private function element(
        array $field,
        string $value,
        bool $isRequired = false,
        ?Options $options = null,
        string $name = 'target'
    ): AbstractElement {
        $objectManager = Bootstrap::getObjectManager();
        $form = $objectManager->create(Form::class);
        $form->setData('parent', $options);
        $element = $form->addField('options_fieldset_' . $name, 'label', [
            'name' => 'parameters[' . $name . ']',
            'label' => 'Target',
            'required' => $isRequired,
            'value' => $value,
        ]);
        $block = $objectManager->get(LayoutInterface::class)
            ->createBlock(Field::class, '', ['data' => ['field' => $field]]);
        $this->assertInstanceOf(Field::class, $block);

        return $block->prepareElementHtml($element);
    }

    /**
     * Test the default colour is only for a new widget
     */
    public function testTheColourOfASavedWidgetStaysEmpty(): void
    {
        $options = Bootstrap::getObjectManager()->create(Options::class);
        $new = $this->element(['type' => 'colorpicker'], '', false, $options);
        $this->assertSame('rgb(255, 255, 255)', $this->configOf($new)['rows'][0]['target']);

        $options->setData('widget_values', ['title' => 'Saved']);
        $saved = $this->element(['type' => 'colorpicker', 'default' => '#FF0000'], '', false, $options);
        $this->assertSame('', $this->configOf($saved)['rows'][0]['target']);
    }
}
