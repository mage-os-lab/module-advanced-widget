<?php
declare(strict_types=1);

namespace MageOS\AdvancedWidget\Test\Unit\Controller\Adminhtml\Image;

use MageOS\AdvancedWidget\Controller\Adminhtml\Image\Chooser;
use Magento\Backend\App\Action\Context;
use Magento\Cms\Model\Wysiwyg\Images\GetInsertImageContent;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Controller\Result\Raw;
use Magento\Framework\Controller\Result\RawFactory;
use Magento\Framework\Registry;
use Magento\Framework\UrlInterface;
use Magento\Store\Model\Store;
use Magento\Store\Model\StoreManagerInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class ChooserTest extends TestCase
{
    /**
     * Inserts
     *
     * @return array<string, array<int, mixed>>
     */
    public static function inserts(): array
    {
        return [
            'image path' => [false, 'https://shop.test/media/wysiwyg/a.jpg', '/media/wysiwyg/a.jpg'],
            'image path on the http base URL' => [
                false,
                'http://shop.test/media/wysiwyg/a.jpg',
                '/media/wysiwyg/a.jpg',
            ],
            'media on a CDN stays absolute' => [
                false,
                'https://cdn.test/media/wysiwyg/a.jpg',
                'https://cdn.test/media/wysiwyg/a.jpg',
            ],
            'path without host' => [false, 'media/wysiwyg/a.jpg', '/media/wysiwyg/a.jpg'],
            'tag in textarea mode' => [
                true,
                '<img src="https://shop.test/media/wysiwyg/a.jpg" alt="" />',
                '<img src="/media/wysiwyg/a.jpg" alt="" />',
            ],
        ];
    }

    /**
     * Test inserted image is stored as A widget value
     *
     * @param bool $asIs
     * @param string $inserted
     * @param string $expected
     * @dataProvider inserts
     */
    #[DataProvider('inserts')]
    public function testInsertedImageIsStoredAsAWidgetValue(bool $asIs, string $inserted, string $expected): void
    {
        $request = $this->createStub(RequestInterface::class);
        $request->method('getParams')->willReturn(
            ['filename' => 'x', 'force_static_path' => '0', 'as_is' => $asIs ? '1' : '0']
        );
        $context = $this->createStub(Context::class);
        $context->method('getRequest')->willReturn($request);

        $insert = $this->createStub(GetInsertImageContent::class);
        $insert->method('execute')->willReturn($inserted);

        $store = $this->createStub(Store::class);
        $store->method('getBaseUrl')->willReturnMap([
            [UrlInterface::URL_TYPE_WEB, true, 'https://shop.test/'],
            [UrlInterface::URL_TYPE_WEB, false, 'http://shop.test/'],
        ]);
        $storeManager = $this->createStub(StoreManagerInterface::class);
        $storeManager->method('getStore')->willReturn($store);

        $raw = new Raw();
        $rawFactory = $this->createStub(RawFactory::class);
        $rawFactory->method('create')->willReturn($raw);

        $chooser = new Chooser($context, $this->createStub(Registry::class), $rawFactory, $insert, $storeManager);
        $chooser->execute();

        $body = (new \ReflectionProperty(Raw::class, 'contents'))->getValue($raw);
        $this->assertSame($expected, $body);
    }
}
