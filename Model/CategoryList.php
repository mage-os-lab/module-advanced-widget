<?php
declare(strict_types=1);

namespace MageOS\AdvancedWidget\Model;

use Magento\Catalog\Model\Category;
use Magento\Catalog\Model\ResourceModel\Category\Collection;
use Magento\Catalog\Model\ResourceModel\Category\CollectionFactory;
use Magento\Store\Model\Store;

/**
 * The categories for the category row fields of the admin: the tree to choose from
 * (js/category-selection.js) and the name and path of the chosen ones. Names are those of the default scope ("All Store
 * Views").
 */
class CategoryList
{
    /**
     * Constructor
     *
     * @param CollectionFactory $collectionFactory
     */
    public function __construct(
        private readonly CollectionFactory $collectionFactory
    ) {
    }

    /**
     * All categories as the flat data of jsTree, parents first
     *
     * @return list<array<string, mixed>>
     */
    public function getTree(): array
    {
        $collection = $this->createCollection()->addAttributeToSelect('is_active');
        $collection->addFieldToFilter('level', ['gt' => 0]);
        $collection->getSelect()->order(['e.level ASC', 'e.position ASC', 'e.entity_id ASC']);
        $nodes = [];
        foreach ($collection->getItems() as $category) {
            if (!$category instanceof Category) {
                continue;
            }
            $isRoot = (int)$category->getData('level') === 1;
            $nodes[] = [
                'id' => (string)$category->getId(),
                'parent' => $isRoot ? '#' : (string)$category->getData('parent_id'),
                'text' => (string)$category->getName(),
                // a root category has no page
                'state' => ['disabled' => $isRoot, 'opened' => $isRoot],
                'a_attr' => (int)$category->getData('is_active') === 1 ? [] : ['class' => 'mageos-category-inactive'],
            ];
        }

        return $nodes;
    }

    /**
     * The name of categories and the path to them ("Default Category / Gear"), in two queries
     *
     * @param int[] $ids
     * @return array<int, array{name: string, path: string}> by id, without the categories that don't exist
     */
    public function describe(array $ids): array
    {
        if ($ids === []) {
            return [];
        }
        $parents = [];
        $names = [];
        foreach ($this->createCollection()->addIdFilter($ids)->getItems() as $category) {
            if ($category instanceof Category) {
                $names[(int)$category->getId()] = (string)$category->getName();
                // without the category itself and the tree root, which has no name
                $path = array_map('intval', explode('/', (string)$category->getData('path')));
                $parents[(int)$category->getId()] = array_slice($path, 1, -1);
            }
        }
        $missing = array_diff(array_unique(array_merge([], ...array_values($parents))), array_keys($names));
        if ($missing !== []) {
            foreach ($this->createCollection()->addIdFilter($missing)->getItems() as $category) {
                if ($category instanceof Category) {
                    $names[(int)$category->getId()] = (string)$category->getName();
                }
            }
        }

        return array_map(
            static fn (int $id): array => [
                'name' => $names[$id],
                'path' => implode(' / ', array_map(
                    static fn (int $parent): string => $names[$parent] ?? '',
                    $parents[$id]
                )),
            ],
            array_combine(array_keys($parents), array_keys($parents))
        );
    }

    /**
     * Categories with their name in the default scope
     *
     * @return Collection
     */
    private function createCollection(): Collection
    {
        $collection = $this->collectionFactory->create();
        $collection->setStoreId(Store::DEFAULT_STORE_ID);
        $collection->addAttributeToSelect('name');

        return $collection;
    }
}
