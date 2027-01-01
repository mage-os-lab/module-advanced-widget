<?php
declare(strict_types=1);

namespace MageOS\AdvancedWidget\Model;

use Magento\Cms\Model\Page;
use Magento\Cms\Model\ResourceModel\Page\CollectionFactory;

/**
 * The CMS pages a `link` row field can link to, for the list in the admin (js/row-selection.js)
 */
class PageList
{
    /**
     * @var list<array{id: string, name: string, detail: string}>|null
     */
    private ?array $pages = null;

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
     * All pages by title, also the disabled ones
     *
     * @return list<array{id: string, name: string, detail: string}> detail: the URL key
     */
    public function getPages(): array
    {
        if ($this->pages === null) {
            $this->pages = [];
            $collection = $this->collectionFactory->create();
            $collection->addFieldToSelect(['page_id', 'title', 'identifier'])->setOrder('title', 'ASC');
            foreach ($collection->getItems() as $page) {
                if ($page instanceof Page) {
                    $this->pages[] = [
                        'id' => (string)$page->getId(),
                        'name' => (string)$page->getTitle(),
                        'detail' => (string)$page->getIdentifier(),
                    ];
                }
            }
        }

        return $this->pages;
    }
}
