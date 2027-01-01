<?php
declare(strict_types=1);

namespace MageOS\AdvancedWidget\Test\Unit\Plugin;

use MageOS\AdvancedWidget\Block\WidgetField\Rows;
use MageOS\AdvancedWidget\Model\RepeatableValueEncoder;
use MageOS\AdvancedWidget\Plugin\SaveRepeatableItems;
use Magento\Framework\DataObject;
use Magento\Framework\ObjectManager\ConfigInterface;
use Magento\Widget\Model\Widget;
use PHPUnit\Framework\TestCase;

class SaveRepeatableItemsTest extends TestCase
{
    /**
     * Plugin
     */
    private function plugin(): SaveRepeatableItems
    {
        $encoder = $this->createStub(RepeatableValueEncoder::class);
        $encoder->method('encode')->willReturn('ENCODED');
        $config = $this->createStub(ConfigInterface::class);
        $config->method('getInstanceType')->willReturnCallback(
            static fn (string $type) => $type === 'VirtualRows' ? Rows::class : $type
        );

        return new SaveRepeatableItems($encoder, $config);
    }

    /**
     * Widget
     *
     * @param array<string,mixed>|null $parameters
     * @return Widget
     */
    private function widget(?array $parameters): Widget
    {
        $widget = $this->createStub(Widget::class);
        $widget->method('getConfigAsObject')->willReturn(new DataObject(['parameters' => $parameters]));

        return $widget;
    }

    /**
     * Block parameter
     *
     * @param string $class
     */
    private static function blockParameter(string $class): DataObject
    {
        return new DataObject(['type' => 'block', 'helper_block' => new DataObject(['type' => $class])]);
    }

    /**
     * Test rows parameters are encoded whatever their name
     */
    public function testRowsParametersAreEncodedWhateverTheirName(): void
    {
        $widget = $this->widget([
            'slides' => self::blockParameter(Rows::class),
            'my_repeatable_items' => self::blockParameter('VirtualRows'),
            'repeatable_tags' => new DataObject(['type' => 'multiselect']),
            'image' => self::blockParameter(\Magento\Framework\View\Element\Template::class),
        ]);
        $rows = [['title' => 'a']];

        [, $params] = $this->plugin()->beforeGetWidgetDeclaration($widget, 'Vendor\Widget', [
            'slides' => $rows,
            'my_repeatable_items' => $rows,
            'repeatable_tags' => ['red', 'blue'],
            'image' => ['x'],
            'title' => 'text',
        ]);

        $this->assertSame('ENCODED', $params['slides']);
        $this->assertSame('ENCODED', $params['my_repeatable_items']);
        $this->assertSame(['red', 'blue'], $params['repeatable_tags'], 'a multiselect is not a repeatable');
        $this->assertSame(['x'], $params['image']);
        $this->assertSame('text', $params['title']);
    }

    /**
     * Test rows are stored as A list in the order posted
     */
    public function testRowsAreStoredAsAListInTheOrderPosted(): void
    {
        $encoder = $this->createMock(RepeatableValueEncoder::class);
        $encoder->expects($this->once())->method('encode')
            ->with([['title' => 'c'], ['title' => 'a']])
            ->willReturn('ENCODED');
        $plugin = new SaveRepeatableItems(
            $encoder,
            $this->createStub(ConfigInterface::class)
        );

        $plugin->beforeGetWidgetDeclaration($this->widget(null), 'Unknown', [
            'repeatable_items' => [2 => ['title' => 'c'], 0 => ['title' => 'a']],
        ]);
    }

    /**
     * Test without A widget config the name must start with repeatable
     */
    public function testWithoutAWidgetConfigTheNameMustStartWithRepeatable(): void
    {
        [, $params] = $this->plugin()->beforeGetWidgetDeclaration($this->widget(null), 'Unknown', [
            'repeatable_items' => [['title' => 'a']],
            'not_repeatable_items' => [['title' => 'a']],
        ]);

        $this->assertSame('ENCODED', $params['repeatable_items']);
        $this->assertSame([['title' => 'a']], $params['not_repeatable_items']);
    }

    /**
     * Test rows in a parameter named "conditions", which Magento would encode again
     */
    public function testRowsNamedConditions(): void
    {
        $widget = $this->widget(['conditions' => self::blockParameter(Rows::class)]);

        [, $params] = $this->plugin()->beforeGetWidgetDeclaration($widget, 'Vendor\Widget', [
            'conditions' => [['title' => 'a']],
        ]);
        $this->assertSame(['conditions_encoded' => 'ENCODED'], $params);

        // the conditions of Magento's own widgets
        $conditions = ['conditions' => ['1' => ['type' => 'Combine']]];
        [, $params] = $this->plugin()->beforeGetWidgetDeclaration(
            $this->widget(['conditions' => self::blockParameter(\Magento\Framework\View\Element\Template::class)]),
            'Vendor\Widget',
            $conditions
        );
        $this->assertSame($conditions, $params);
    }
}
