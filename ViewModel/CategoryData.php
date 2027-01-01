<?php
declare(strict_types=1);

namespace MageOS\AdvancedWidget\ViewModel;

use MageOS\AdvancedWidget\Model\CacheTags;
use Magento\Catalog\Api\CategoryRepositoryInterface;
use Magento\Catalog\Api\Data\CategoryInterface;
use Magento\Catalog\Model\Category;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\View\Element\Block\ArgumentInterface;

/**
 * The category, or with `multiple` the categories, of a `category` row field in the current store view
 */
class CategoryData implements ArgumentInterface
{
    /**
     * Constructor
     *
     * @param CategoryRepositoryInterface $categoryRepository
     * @param CacheTags $cacheTags
     */
    public function __construct(
        private readonly CategoryRepositoryInterface $categoryRepository,
        private readonly CacheTags $cacheTags
    ) {
    }

    /**
     * A category, also a disabled one
     *
     * @param int $id
     * @return CategoryInterface|null null when it doesn't exist
     */
    public function getCategoryById(int $id): ?CategoryInterface
    {
        if ($id <= 0) {
            return null;
        }
        $this->cacheTags->add(Category::CACHE_TAG, $id);
        try {
            return $this->categoryRepository->get($id);
        } catch (NoSuchEntityException $e) {
            return null;
        }
    }

    /**
     * The categories of a `category` row field with `multiple`: in the stored order, without deleted ones
     *
     * @param string $ids the stored value, e.g. "12,45,7"
     * @return list<CategoryInterface>
     */
    public function getCategoriesByIds(string $ids): array
    {
        $categories = [];
        foreach (array_unique(array_map('intval', explode(',', $ids))) as $id) {
            $category = $this->getCategoryById($id);
            if ($category !== null) {
                $categories[] = $category;
            }
        }

        return $categories;
    }
}
