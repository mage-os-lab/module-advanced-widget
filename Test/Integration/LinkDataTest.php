<?php
declare(strict_types=1);

namespace MageOS\AdvancedWidget\Test\Integration;

use MageOS\AdvancedWidget\Model\CacheTags;
use MageOS\AdvancedWidget\Model\PageList;
use MageOS\AdvancedWidget\Test\Integration\Fixture\CmsPage;
use MageOS\AdvancedWidget\ViewModel\LinkData;
use Magento\Catalog\Model\Product\Attribute\Source\Status;
use Magento\Catalog\Model\Product\Visibility;
use Magento\Catalog\Test\Fixture\Category as CategoryFixture;
use Magento\Catalog\Test\Fixture\Product as ProductFixture;
use Magento\Framework\App\Area;
use Magento\Framework\DataObject;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DataFixtureStorageManager;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The URLs of link row fields on the storefront
 *
 * @magentoDbIsolation enabled
 */
#[AppArea(Area::AREA_FRONTEND)]
class LinkDataTest extends TestCase
{
    /**
     * Test links to products, categories and pages: only the ones with a page in this store have a URL
     */
    #[
        DataFixture(ProductFixture::class, ['url_key' => 'mageos-aw-link'], 'product'),
        DataFixture(ProductFixture::class, ['status' => Status::STATUS_DISABLED], 'disabledProduct'),
        DataFixture(ProductFixture::class, ['visibility' => Visibility::VISIBILITY_NOT_VISIBLE], 'hiddenProduct'),
        DataFixture(CategoryFixture::class, ['url_key' => 'mageos-aw-link-category'], 'category'),
        DataFixture(CategoryFixture::class, ['is_active' => false], 'disabledCategory'),
        DataFixture(CmsPage::class, ['identifier' => 'mageos-aw-link-page', 'title' => 'AW link page'], 'page'),
        DataFixture(CmsPage::class, ['is_active' => false], 'disabledPage'),
    ]
    public function testLinksToEntities(): void
    {
        $this->assertStringContainsString('mageos-aw-link', $this->urlOf('product', 'product'));
        $this->assertStringContainsString('mageos-aw-link-category', $this->urlOf('category', 'category'));
        $this->assertStringEndsWith('/mageos-aw-link-page', $this->urlOf('page', 'page'));
        $this->assertSame('', $this->urlOf('product', 'disabledProduct'));
        $this->assertSame('', $this->urlOf('product', 'hiddenProduct'));
        $this->assertSame('', $this->urlOf('category', 'disabledCategory'));
        $this->assertSame('', $this->urlOf('page', 'disabledPage'));
        foreach (['product:999999', 'category:999999', 'page:999999', 'category:2', 'category:1'] as $value) {
            $this->assertSame('', $this->linkData()->getUrl($value), $value);
        }

        $tags = Bootstrap::getObjectManager()->get(CacheTags::class)->getTags();
        foreach (['cat_p' => 'disabledProduct', 'cat_c' => 'category', 'cms_p' => 'disabledPage'] as $tag => $name) {
            $this->assertContains($tag . '_' . $this->fixture($name)->getId(), $tags);
        }

        $pages = Bootstrap::getObjectManager()->create(PageList::class)->getPages();
        $this->assertContains([
            'id' => (string)$this->fixture('page')->getId(),
            'name' => 'AW link page',
            'detail' => 'mageos-aw-link-page',
        ], $pages);
    }

    /**
     * Test typed URLs
     *
     * @param string $url
     * @param string $expected %s is the URL of the store
     * @dataProvider typedUrls
     */
    #[DataProvider('typedUrls')]
    public function testTypedUrls(string $url, string $expected): void
    {
        $store = $this->linkData()->getUrl('url:x');
        $this->assertStringStartsWith('http', $store);

        $expected = str_replace('%s', substr($store, 0, -1), $expected);
        $this->assertSame($expected, $this->linkData()->getUrl('url:' . $url));
    }

    /**
     * Typed URLs
     *
     * @return array<string, array{string, string}>
     */
    public static function typedUrls(): array
    {
        return [
            'absolute' => ['https://example.com/a?b=1#c', 'https://example.com/a?b=1#c'],
            'mail' => ['mailto:a@example.com', 'mailto:a@example.com'],
            'path of the host' => ['/sale', '/sale'],
            'anchor' => ['#top', '#top'],
            'path of the store' => ['gear/bags.html?x=a:b', '%sgear/bags.html?x=a:b'],
            'script' => ['javascript:alert(1)', ''],
            'script with a line break' => ["JavaScr\nipt:alert(1)", ''],
            'script with a space' => [' javascript:alert(1)', ''],
            'data' => ['data:text/html,x', ''],
        ];
    }

    /**
     * Test whether a link opens in a new tab
     */
    public function testNewTab(): void
    {
        $this->assertTrue($this->linkData()->isNewTab('blank:url:https://example.com'));
        $this->assertFalse($this->linkData()->isNewTab('url:https://example.com'));
        $this->assertFalse($this->linkData()->isNewTab(null));
    }

    /**
     * The URL of a link to a fixture
     *
     * @param string $type
     * @param string $fixture
     * @return string
     */
    private function urlOf(string $type, string $fixture): string
    {
        return $this->linkData()->getUrl($type . ':' . $this->fixture($fixture)->getId());
    }

    /**
     * Fixture
     *
     * @param string $name
     * @return DataObject
     */
    private function fixture(string $name): DataObject
    {
        $fixture = DataFixtureStorageManager::getStorage()->get($name);
        $this->assertInstanceOf(DataObject::class, $fixture);

        return $fixture;
    }

    /**
     * View model
     *
     * @return LinkData
     */
    private function linkData(): LinkData
    {
        return Bootstrap::getObjectManager()->get(LinkData::class);
    }
}
