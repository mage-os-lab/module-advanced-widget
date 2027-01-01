<?php
declare(strict_types=1);

namespace MageOS\AdvancedWidget\Test\Integration;

use MageOS\AdvancedWidget\Model\CategoryList;
use Magento\Catalog\Test\Fixture\Category as CategoryFixture;
use Magento\Framework\App\Area;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DataFixtureStorageManager;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

/**
 * The categories the admin can choose from, and the name and path of the chosen ones
 */
#[AppArea(Area::AREA_ADMINHTML)]
class CategoryListTest extends TestCase
{
    /**
     * Test the tree has the subcategories below their parent, and the path of a category names its parents
     *
     * @magentoDbIsolation enabled
     */
    #[DataFixture(CategoryFixture::class, ['name' => 'AW parent'], 'parent')]
    #[DataFixture(
        CategoryFixture::class,
        ['name' => 'AW <child>', 'parent_id' => '$parent.id$', 'is_active' => 0],
        'child'
    )]
    public function testTreeAndPath(): void
    {
        $storage = DataFixtureStorageManager::getStorage();
        $parent = (int)$storage->get('parent')->getId();
        $child = (int)$storage->get('child')->getId();
        $list = Bootstrap::getObjectManager()->create(CategoryList::class);

        $tree = array_column($list->getTree(), null, 'id');

        $this->assertSame('#', $tree['2']['parent']);
        $this->assertTrue($tree['2']['state']['disabled'], 'a root category can\'t be chosen');
        $this->assertArrayNotHasKey('1', $tree);
        $this->assertSame('2', $tree[(string)$parent]['parent']);
        $this->assertSame([], $tree[(string)$parent]['a_attr']);
        $this->assertSame((string)$parent, $tree[(string)$child]['parent']);
        $this->assertSame('AW <child>', $tree[(string)$child]['text']);
        $this->assertSame(['class' => 'mageos-category-inactive'], $tree[(string)$child]['a_attr']);

        $this->assertSame([
            $parent => ['name' => 'AW parent', 'path' => 'Default Category'],
            $child => ['name' => 'AW <child>', 'path' => 'Default Category / AW parent'],
        ], $list->describe([$child, $parent, 999999]));
        $this->assertSame([], $list->describe([]));
    }
}
