<?php
declare(strict_types=1);

namespace MageOS\AdvancedWidget\Test\Unit\ViewModel;

use MageOS\AdvancedWidget\Model\CacheTags;
use MageOS\AdvancedWidget\ViewModel\ProductData;
use Magento\Catalog\Api\ProductRepositoryInterface;
use Magento\Catalog\Helper\Image as ImageHelper;
use Magento\Catalog\Model\Product;
use Magento\Framework\Exception\NoSuchEntityException;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

#[\PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations]
class ProductDataTest extends TestCase
{
    /**
     * Product data
     *
     * @param ImageHelper $imageHelper
     * @param LoggerInterface|null $logger
     */
    private function productData(ImageHelper $imageHelper, ?LoggerInterface $logger = null): ProductData
    {
        $product = $this->getMockBuilder(Product::class)->disableOriginalConstructor()->onlyMethods([])->getMock();
        $repository = $this->createMock(ProductRepositoryInterface::class);
        $repository->method('getById')->willReturnCallback(
            static fn (int $id) => $id === 1 ? $product : throw new NoSuchEntityException(__('no product'))
        );

        return new ProductData(
            $repository,
            $imageHelper,
            $logger ?? $this->createStub(LoggerInterface::class),
            new CacheTags()
        );
    }

    /**
     * Test sets the requested image urls
     */
    public function testSetsTheRequestedImageUrls(): void
    {
        $imageHelper = $this->createMock(ImageHelper::class);
        $imageHelper->expects($this->once())->method('init')->with($this->anything(), 'product_page_image_small')
            ->willReturnSelf();
        $imageHelper->method('resize')->willReturnSelf();
        $imageHelper->method('getUrl')->willReturn('https://shop.test/small.jpg');

        $product = $this->productData($imageHelper)->getProductById(1, ['mageos_small_image', 'unknown']);
        $this->assertInstanceOf(Product::class, $product);

        $this->assertSame('https://shop.test/small.jpg', $product->getData('mageos_small_image'));
        $this->assertNull($product->getData('mageos_main_image'));
    }

    /**
     * Test A missing product gives null
     */
    public function testAMissingProductGivesNull(): void
    {
        $this->assertNull($this->productData($this->createStub(ImageHelper::class))->getProductById(2));
    }

    /**
     * Test the products of a products field keep their order, without missing, repeated and invalid ids
     */
    public function testProductsByIdsKeepTheirOrderWithoutMissingOnes(): void
    {
        $repository = $this->createMock(ProductRepositoryInterface::class);
        $repository->method('getById')->willReturnCallback(function (int $id): Product {
            if ($id === 9) {
                throw new NoSuchEntityException(__('no product'));
            }
            $product = $this->getMockBuilder(Product::class)->disableOriginalConstructor()->onlyMethods([])->getMock();

            return $product->setData('entity_id', $id);
        });
        $tags = new CacheTags();
        $data = new ProductData(
            $repository,
            $this->createStub(ImageHelper::class),
            $this->createStub(LoggerInterface::class),
            $tags
        );

        $ids = array_map(static fn ($product) => $product->getId(), $data->getProductsByIds('7, 9,3,7,x,', []));

        $this->assertSame([7, 3], $ids);
        $this->assertSame(['cat_p_7', 'cat_p_9', 'cat_p_3'], $tags->getTags(), 'also of the missing product');
        $this->assertSame([], $data->getProductsByIds(''));
    }

    /**
     * Test an image that cannot be built is left empty and logged
     */
    public function testAnImageThatCannotBeBuiltIsLeftEmptyAndLogged(): void
    {
        $imageHelper = $this->createMock(ImageHelper::class);
        $imageHelper->method('init')->willReturnSelf();
        $imageHelper->method('resize')->willThrowException(new \RuntimeException('corrupt file'));
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects($this->exactly(count(ProductData::IMAGES)))->method('error');

        $product = $this->productData($imageHelper, $logger)->getProductById(1);

        $this->assertInstanceOf(Product::class, $product);
        foreach (array_keys(ProductData::IMAGES) as $key) {
            $this->assertSame('', $product->getData($key));
        }
    }
}
