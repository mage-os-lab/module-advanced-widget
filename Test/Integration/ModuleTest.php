<?php
declare(strict_types=1);

namespace MageOS\AdvancedWidget\Test\Integration;

use Magento\Cms\Block\Adminhtml\Wysiwyg\Images\Content;
use Magento\Framework\App\Area;
use Magento\Framework\Interception\PluginList\PluginList;
use Magento\Framework\Module\ModuleListInterface;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Helper\Bootstrap;
use Magento\Widget\Model\Widget;
use Magento\Widget\Model\Widget\Instance;
use PHPUnit\Framework\TestCase;

/**
 * The module is installed and its plugins are attached where the rows are saved and edited.
 */
class ModuleTest extends TestCase
{
    /**
     * Test the module is enabled
     */
    public function testTheModuleIsEnabled(): void
    {
        $modules = Bootstrap::getObjectManager()->get(ModuleListInterface::class);

        $this->assertTrue($modules->has('MageOS_AdvancedWidget'));
    }

    /**
     * Test the plugins that encode the rows are attached in the admin
     */
    #[AppArea(Area::AREA_ADMINHTML)]
    public function testTheRowPluginsAreAttachedInTheAdmin(): void
    {
        $this->assertContains(
            'mageos_save_widget_repeatable_items',
            $this->pluginCodes(Widget::class, 'getWidgetDeclaration')
        );
        $this->assertContains(
            'mageos_widget_instance_repeatable_items',
            $this->pluginCodes(Instance::class, 'generateLayoutUpdateXml')
        );
        $this->assertContains(
            'mageos_wysiwyg_image_content',
            $this->pluginCodes(Content::class, 'getFilebrowserSetupObject')
        );
    }

    /**
     * Test the rows are also encoded outside of the admin (data patches, commands, the web API)
     */
    #[AppArea(Area::AREA_WEBAPI_REST)]
    public function testTheRowPluginsAreAttachedInOtherAreas(): void
    {
        $this->assertContains(
            'mageos_save_widget_repeatable_items',
            $this->pluginCodes(Widget::class, 'getWidgetDeclaration')
        );
        $this->assertContains(
            'mageos_widget_instance_repeatable_items',
            $this->pluginCodes(Instance::class, 'generateLayoutUpdateXml')
        );
    }

    /**
     * The codes of the plugins of a method, before, around and after
     *
     * @param string $type
     * @param string $method
     * @return list<string>
     */
    private function pluginCodes(string $type, string $method): array
    {
        $next = Bootstrap::getObjectManager()->get(PluginList::class)->getNext($type, $method) ?? [];
        $codes = [];
        foreach ($next as $plugins) {
            foreach ((array)$plugins as $code) {
                $codes[] = (string)$code;
            }
        }

        return $codes;
    }
}
