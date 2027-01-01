<?php
declare(strict_types=1);

namespace MageOS\AdvancedWidget\Test\Unit\Plugin;

use MageOS\AdvancedWidget\Plugin\SaveRepeatableItems;
use MageOS\AdvancedWidget\Plugin\WidgetInstanceRepeatableItems;
use Magento\Widget\Model\Widget;
use Magento\Widget\Model\Widget\Instance;
use PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations;
use PHPUnit\Framework\TestCase;

/**
 * The Instance mock only replaces two getters; it has no expectations.
 */
#[AllowMockObjectsWithoutExpectations]
class WidgetInstanceRepeatableItemsTest extends TestCase
{
    /**
     * Instance
     *
     * @param array<string,mixed> $parameters
     * @return Instance
     */
    private function instance(array $parameters): Instance
    {
        $instance = $this->getMockBuilder(Instance::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['getWidgetParameters', 'getType'])
            ->getMock();
        $instance->method('getType')->willReturn('Vendor\Widget');
        $instance->method('getWidgetParameters')->willReturnCallback(
            static fn () => (array)$instance->getData('widget_parameters')
        );
        $instance->setData('widget_parameters', $parameters);

        return $instance;
    }

    /**
     * Plugin
     */
    private function plugin(): WidgetInstanceRepeatableItems
    {
        $repeatable = $this->createStub(SaveRepeatableItems::class);
        $repeatable->method('encodeRepeatableParams')->willReturnCallback(
            static fn ($widget, $type, array $params) => array_map(
                static fn ($value) => is_array($value) && is_array(reset($value)) ? 'ENCODED' : $value,
                $params
            )
        );

        return new WidgetInstanceRepeatableItems($repeatable, $this->createStub(Widget::class));
    }

    /**
     * Test rows are encoded while the layout update is generated and restored afterwards
     */
    public function testRowsAreEncodedWhileTheLayoutUpdateIsGeneratedAndRestoredAfterwards(): void
    {
        $rows = [['title' => 'a'], ['title' => 'b']];
        $instance = $this->instance(['title' => 'x', 'repeatable_items' => $rows]);
        $seen = null;

        $xml = $this->plugin()->aroundGenerateLayoutUpdateXml(
            $instance,
            static function (string $container, string $template = '') use ($instance, &$seen): string {
                $seen = $instance->getWidgetParameters();
                return "<xml container=\"$container\" template=\"$template\"/>";
            },
            'content',
            'a.phtml'
        );

        $this->assertSame('<xml container="content" template="a.phtml"/>', $xml);
        $this->assertSame(['title' => 'x', 'repeatable_items' => 'ENCODED'], $seen);
        $this->assertSame(['title' => 'x', 'repeatable_items' => $rows], $instance->getData('widget_parameters'));
    }

    /**
     * Test instances without rows are left alone
     */
    public function testInstancesWithoutRowsAreLeftAlone(): void
    {
        $instance = $this->instance(['title' => 'x']);

        $xml = $this->plugin()->aroundGenerateLayoutUpdateXml($instance, static fn () => '<xml/>', 'content');

        $this->assertSame('<xml/>', $xml);
        $this->assertSame(['title' => 'x'], $instance->getData('widget_parameters'));
    }
}
