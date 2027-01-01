<?php
declare(strict_types=1);

namespace MageOS\AdvancedWidget\ViewModel;

use MageOS\AdvancedWidget\Model\CacheTags;
use Magento\Catalog\Api\Data\ProductInterface;
use Magento\Catalog\Api\ProductRepositoryInterface;
use Magento\Catalog\Helper\Image as ImageHelper;
use Magento\Catalog\Model\Product;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\View\Element\Block\ArgumentInterface;
use Psr\Log\LoggerInterface;

/**
 * The product of a `product` row field or the products of a `product` row field with `multiple`, with ready image URLs
 */
class ProductData implements ArgumentInterface
{
    /**
     * Image URLs set as product data: data key => [image id of view.xml, width, height]
     */
    public const IMAGES = [
        'mageos_main_image' => ['product_page_image_large', 700, 500],
        'mageos_swatch_image' => ['swatch_image', 700, 500],
        'mageos_small_image' => ['product_page_image_small', 350, 250],
        'mageos_thumb_image' => ['product_thumbnail_image', 150, 107],
    ];

    /**
     * Constructor
     *
     * @param ProductRepositoryInterface $productRepository
     * @param ImageHelper $imageHelper
     * @param LoggerInterface $logger
     * @param CacheTags $cacheTags
     */
    public function __construct(
        protected ProductRepositoryInterface $productRepository,
        protected ImageHelper $imageHelper,
        protected LoggerInterface $logger,
        protected CacheTags $cacheTags
    ) {
    }

    /**
     * A product with the requested image URLs set as data
     *
     * @param int $id
     * @param string[]|null $images the keys of IMAGES to set (each one resizes an image); null sets all of them
     * @return ProductInterface|null null when the product doesn't exist or can't be read
     */
    public function getProductById(int $id, ?array $images = null): ?ProductInterface
    {
        $this->cacheTags->add(Product::CACHE_TAG, $id);
        try {
            $product = $this->productRepository->getById($id);
        } catch (NoSuchEntityException $e) {
            return null;
        } catch (\Exception $e) { // @phpstan-ignore catch.neverThrown (database errors are not declared)
            $this->logger->error(
                sprintf('MageOS_AdvancedWidget: product %d could not be read: %s', $id, $e->getMessage())
            );
            return null;
        }
        if (!$product instanceof Product) {
            // the image helper needs the product model (the repository always returns one)
            return $product;
        }
        foreach ($images ?? array_keys(self::IMAGES) as $key) {
            if (!isset(self::IMAGES[$key])) {
                continue;
            }
            [$imageId, $width, $height] = self::IMAGES[$key];
            try {
                $url = $this->imageHelper->init($product, $imageId)->resize($width, $height)->getUrl();
            } catch (\Exception $e) {
                // the row still shows its product, without this image (as before 2.0)
                $this->logger->error(sprintf(
                    'MageOS_AdvancedWidget: image "%s" of product %d could not be built: %s',
                    $imageId,
                    $id,
                    $e->getMessage()
                ));
                $url = '';
            }
            $product->setData($key, $url);
        }

        return $product;
    }

    /**
     * The products of a `product` row field with `multiple`: in the stored order, without deleted ones
     *
     * Like getProductById(), it also gives disabled products and those not visible in the catalog.
     *
     * @param string $ids the stored value, e.g. "12,45,7"
     * @param string[]|null $images the keys of IMAGES to set (each one resizes an image); null sets all of them
     * @return list<ProductInterface>
     */
    public function getProductsByIds(string $ids, ?array $images = null): array
    {
        $products = [];
        foreach (array_unique(array_map('intval', explode(',', $ids))) as $id) {
            $product = $id > 0 ? $this->getProductById($id, $images) : null;
            if ($product !== null) {
                $products[] = $product;
            }
        }

        return $products;
    }
}
