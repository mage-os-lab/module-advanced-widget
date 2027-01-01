<?php
declare(strict_types=1);

namespace MageOS\AdvancedWidget\Test\Integration\Fixture;

use Magento\Cms\Api\PageRepositoryInterface;
use Magento\Cms\Model\Page;
use Magento\Cms\Model\PageFactory;
use Magento\Framework\DataObject;
use Magento\TestFramework\Fixture\RevertibleDataFixtureInterface;

/**
 * A CMS page in all store views. Magento has a fixture for pages since 2.4.9 only.
 */
class CmsPage implements RevertibleDataFixtureInterface
{
    /**
     * @param PageFactory $pageFactory
     * @param PageRepositoryInterface $pageRepository
     */
    public function __construct(
        private readonly PageFactory $pageFactory,
        private readonly PageRepositoryInterface $pageRepository
    ) {
    }

    /**
     * Create the page
     *
     * @param array<string, mixed> $data
     * @return DataObject
     */
    public function apply(array $data = []): DataObject
    {
        $page = $this->pageFactory->create();
        $page->setData($data + [
            'identifier' => uniqid('mageos-aw-page-'),
            'title' => 'AW page',
            'content' => 'AW page',
            'is_active' => true,
            'page_layout' => '1column',
            'stores' => [0],
        ]);
        $this->pageRepository->save($page);

        return $page;
    }

    /**
     * Delete the page
     *
     * @param DataObject $data
     * @return void
     */
    public function revert(DataObject $data): void
    {
        if ($data instanceof Page) {
            $this->pageRepository->deleteById($data->getId());
        }
    }
}
