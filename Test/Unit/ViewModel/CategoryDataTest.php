<?php
declare(strict_types=1);

namespace MageOS\AdvancedWidget\Test\Unit\ViewModel;

use MageOS\AdvancedWidget\Model\CacheTags;
use MageOS\AdvancedWidget\ViewModel\CategoryData;
use Magento\Catalog\Api\CategoryRepositoryInterface;
use Magento\Catalog\Api\Data\CategoryInterface;
use Magento\Framework\Exception\NoSuchEntityException;
use PHPUnit\Framework\TestCase;

class CategoryDataTest extends TestCase
{
    /**
     * Test the categories keep their order, without missing, repeated and invalid ids
     */
    public function testCategoriesKeepTheirOrderWithoutMissingOnes(): void
    {
        $repository = $this->createStub(CategoryRepositoryInterface::class);
        $repository->method('get')->willReturnCallback(function (int $id): CategoryInterface {
            if ($id === 9) {
                throw new NoSuchEntityException(__('no category'));
            }
            $category = $this->createStub(CategoryInterface::class);
            $category->method('getId')->willReturn($id);

            return $category;
        });
        $tags = new CacheTags();
        $data = new CategoryData($repository, $tags);

        $categories = $data->getCategoriesByIds('7, 9,3,7,x,');

        $this->assertSame([7, 3], array_map(static fn (CategoryInterface $item) => $item->getId(), $categories));
        $this->assertSame([], $data->getCategoriesByIds(''));
        $this->assertNull($data->getCategoryById(9));
        $this->assertNull($data->getCategoryById(0));
        $this->assertSame(['cat_c_7', 'cat_c_9', 'cat_c_3'], $tags->getTags(), 'also of the missing category');
    }
}
