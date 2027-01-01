<?php
declare(strict_types=1);

namespace MageOS\AdvancedWidget\Test\Integration;

use MageOS\AdvancedWidget\Model\RepeatableValueEncoder;
use MageOS\AdvancedWidget\Test\Integration\Fixture\SlidesWidget;
use MageOS\AdvancedWidget\Test\Integration\Fixture\TestWidget;
use Magento\Cms\Model\Template\FilterProvider;
use Magento\Framework\App\Area;
use Magento\Framework\App\State;
use Magento\Framework\View\DesignInterface;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Helper\Bootstrap;
use Magento\Widget\Model\Widget;
use Magento\Widget\Model\Widget\Instance;
use PHPUnit\Framework\TestCase;

/**
 * The rows an editor enters reach the widget's template unchanged, through "Insert Widget" (a directive in CMS
 * content) and through a widget instance (layout update XML).
 */
class RepeatableRowsTest extends TestCase
{
    /**
     * Rows with every character the stored formats are sensitive to
     *
     * @return list<array<string, string>>
     */
    private function rows(): array
    {
        return [
            [
                'title' => 'Tom & "Jerry" <b>bold</b> it\'s',
                'body' => "Line one\nLine two {braces} ^[caret^] `backtick` |pipe| 100% %22",
                'product' => '',
            ],
            ['title' => 'Città, naïve, 東京, emoji 🙂', 'body' => '{{media url="wysiwyg/a.jpg"}}', 'product' => ''],
        ];
    }

    /**
     * Test the rows of a widget inserted in CMS content reach the widget unchanged and in order
     */
    #[AppArea(Area::AREA_ADMINHTML)]
    public function testRowsOfAnInsertedWidgetReachTheWidget(): void
    {
        TestWidget::declare();
        [$first, $second] = $this->rows();
        // the form posts each row under the index it was created with, in the order shown
        $directive = Bootstrap::getObjectManager()->get(Widget::class)->getWidgetDeclaration(
            SlidesWidget::class,
            ['title' => 'Slides', 'slides' => [7 => $first, 3 => $second]]
        );

        $this->assertStringStartsWith('{{widget type="', $directive);
        $this->assertStringNotContainsString('Jerry"', $directive, 'quotes in rows must not end the parameter');

        $output = $this->renderOnTheStorefront($directive);

        $this->assertSame(['title' => 'Slides', 'slides' => [$first, $second]], $output);
    }

    /**
     * Test the rows of a widget instance are stored in its layout update and reach the widget unchanged
     */
    #[AppArea(Area::AREA_ADMINHTML)]
    public function testRowsOfAWidgetInstanceReachTheWidget(): void
    {
        TestWidget::declare();
        $objectManager = Bootstrap::getObjectManager();
        $design = $objectManager->get(DesignInterface::class);
        $design->setDesignTheme('Magento/luma', Area::AREA_FRONTEND);
        /** @var Instance $instance */
        $instance = $objectManager->create(Instance::class);
        $instance->setType(SlidesWidget::class)
            ->setThemeId((int)$design->getDesignTheme()->getId())
            ->setWidgetParameters(['title' => 'Slides', 'slides' => [4 => $this->rows()[0], 1 => $this->rows()[1]]]);

        $xml = $instance->generateLayoutUpdateXml('content');

        $this->assertNotSame('', $xml);
        $layoutUpdate = simplexml_load_string(
            '<layout xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance">' . $xml . '</layout>'
        );
        $this->assertNotFalse($layoutUpdate);
        $stored = null;
        $values = $layoutUpdate->xpath('//action[argument[@name="name"]="slides"]/argument[@name="value"]');
        foreach ($values ?: [] as $value) {
            $stored = (string)$value;
        }
        $this->assertIsString($stored, 'the rows are a setData() action of the block');
        $this->assertSame(
            $this->rows(),
            $objectManager->get(RepeatableValueEncoder::class)->decode($stored)
        );
    }

    /**
     * Renders a directive with the storefront's CMS filter and returns what the test widget printed
     *
     * @param string $directive
     * @return array<string, mixed>
     */
    private function renderOnTheStorefront(string $directive): array
    {
        $objectManager = Bootstrap::getObjectManager();
        $html = $objectManager->get(State::class)->emulateAreaCode(
            Area::AREA_FRONTEND,
            static function () use ($objectManager, $directive): string {
                TestWidget::declare();

                return $objectManager->get(FilterProvider::class)->getPageFilter()->filter($directive);
            }
        );
        // Mage-OS escapes the braces of rendered content as &#123;, which a browser shows as {
        $output = json_decode(html_entity_decode($html, ENT_QUOTES | ENT_HTML5), true);
        $this->assertIsArray($output, 'the widget output: ' . $html);

        return $output;
    }
}
