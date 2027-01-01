<?php
declare(strict_types=1);

namespace MageOS\AdvancedWidget\Test\Integration\Fixture;

use Magento\TestFramework\Helper\Bootstrap;
use Magento\Widget\Model\Config\Data as WidgetConfig;

/**
 * Declares the test widget (as a module's widget.xml would) for the current test
 */
class TestWidget
{
    /**
     * Adds the widget to the loaded widget configuration
     */
    public static function declare(): void
    {
        $config = Bootstrap::getObjectManager()->get(WidgetConfig::class);
        $config->get(); // loads the configuration of the current area first
        $config->merge([
            SlidesWidget::WIDGET_ID => [
                '@' => ['type' => SlidesWidget::class, 'module' => 'MageOS_AdvancedWidget'],
                'name' => 'AW test slides',
                'description' => 'Integration test widget',
                'parameters' => [
                    'title' => ['type' => 'text', 'visible' => '1', 'label' => 'Title'],
                    'slides' => [
                        'type' => 'block',
                        'visible' => '1',
                        'label' => 'Slides',
                        'helper_block' => ['type' => SlideRows::class],
                    ],
                ],
            ],
        ]);
    }
}
