<?php
declare(strict_types=1);

namespace MageOS\AdvancedWidget\Test\Integration;

use MageOS\AdvancedWidget\Block\WidgetField\Field;
use MageOS\AdvancedWidget\Model\Source\ProductAttributeValues;
use Magento\Catalog\Block\Product\Widget\NewWidget;
use Magento\Framework\App\Area;
use Magento\Framework\Data\Form;
use Magento\Framework\Data\Form\Element\AbstractElement;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\View\LayoutInterface;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Helper\Bootstrap;
use Magento\Widget\Block\Adminhtml\Widget\Options;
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
     * The parameter "target" of a widget form, prepared as Magento's widget form does
     *
     * @param array<string,mixed> $field
     * @param string $value the stored value
     * @param bool $isRequired
     * @param Options|null $options the widget form
     * @return AbstractElement
     */
    private function element(
        array $field,
        string $value,
        bool $isRequired = false,
        ?Options $options = null
    ): AbstractElement {
        $objectManager = Bootstrap::getObjectManager();
        $form = $objectManager->create(Form::class);
        $form->setData('parent', $options);
        $element = $form->addField('options_fieldset_target', 'label', [
            'name' => 'parameters[target]',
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
