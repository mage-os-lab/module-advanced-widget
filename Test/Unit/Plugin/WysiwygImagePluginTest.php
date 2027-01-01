<?php
declare(strict_types=1);

namespace MageOS\AdvancedWidget\Test\Unit\Plugin;

use MageOS\AdvancedWidget\Plugin\WysiwygImagePlugin;
use Magento\Cms\Block\Adminhtml\Wysiwyg\Images\Content;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Serialize\Serializer\Json;
use PHPUnit\Framework\TestCase;

class WysiwygImagePluginTest extends TestCase
{
    /**
     * Plugin
     *
     * @param string|null $widgetParam
     */
    private function plugin(?string $widgetParam): WysiwygImagePlugin
    {
        $request = $this->createStub(RequestInterface::class);
        $request->method('getParam')->willReturnMap([['widget', null, $widgetParam]]);

        return new WysiwygImagePlugin($request, new Json());
    }

    /**
     * Content
     */
    private function content(): Content
    {
        $content = $this->createStub(Content::class);
        $content->method('getUrl')->willReturnCallback(
            static fn (string $route, array $params) => $route . '?' . http_build_query($params)
        );

        return $content;
    }

    /**
     * Test other editors keep Magento's insert
     *
     * CMS pages, blocks, product descriptions and Page Builder open the gallery without the parameter and must keep
     * Magento's own insert ({{media url}} directives, store setting for static URLs).
     */
    public function testOtherEditorsKeepMagentosInsert(): void
    {
        $setup = '{"headerText":"Media \"A\"","onInsertUrl":"https:\/\/shop.test\/onInsert","showBreadcrumbs":true}';

        $this->assertSame($setup, $this->plugin(null)->afterGetFilebrowserSetupObject($this->content(), $setup));
    }

    /**
     * Test widget fields use the modules insert
     */
    public function testWidgetFieldsUseTheModulesInsert(): void
    {
        $setup = '{"headerText":"Media \"A\"","onInsertUrl":"https:\/\/shop.test\/onInsert","showBreadcrumbs":true}';

        $result = $this->plugin('1')->afterGetFilebrowserSetupObject($this->content(), $setup);

        $this->assertSame(
            [
                'headerText' => 'Media "A"',
                'onInsertUrl' => 'advanced_widget/image/chooser?widget=1',
                'showBreadcrumbs' => true,
            ],
            json_decode($result, true)
        );
    }
}
