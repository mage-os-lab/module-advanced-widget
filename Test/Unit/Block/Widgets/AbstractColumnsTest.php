<?php
declare(strict_types=1);

namespace MageOS\AdvancedWidget\Test\Unit\Block\Widgets;

use MageOS\AdvancedWidget\Block\Widgets\AbstractColumns;
use MageOS\AdvancedWidget\Model\CacheTags;
use MageOS\AdvancedWidget\Model\FieldValue;
use MageOS\AdvancedWidget\Model\RepeatableValueEncoder;
use Magento\Framework\Data\Wysiwyg\Normalizer;
use Magento\Framework\Escaper;
use Magento\Framework\Serialize\Serializer\Json;
use Magento\Framework\TestFramework\Unit\Helper\ObjectManager;
use Magento\Framework\UrlInterface;
use Magento\Store\Model\Store;
use Magento\Store\Model\StoreManagerInterface;
use Magento\Framework\View\Element\Template\Context;
use Magento\Widget\Helper\Conditions;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

class AbstractColumnsTest extends TestCase
{
    /**
     * @var RepeatableValueEncoder
     */
    private RepeatableValueEncoder $encoder;
    /**
     * @var LoggerInterface
     */
    private LoggerInterface $logger;
    /**
     * @var CacheTags
     */
    private CacheTags $cacheTags;

    /**
     * Set up
     */
    protected function setUp(): void
    {
        $conditions = new Conditions(new Json(), new Normalizer());
        $this->encoder = new RepeatableValueEncoder($conditions, new Normalizer());
        $this->logger = $this->createStub(LoggerInterface::class);
        $this->cacheTags = new CacheTags();
    }

    /**
     * Block
     *
     * @param array<string,mixed> $data
     * @return AbstractColumns
     */
    private function block(array $data): AbstractColumns
    {
        $context = $this->createStub(Context::class);
        $context->method('getLogger')->willReturn($this->logger);
        $context->method('getEscaper')->willReturn(new Escaper());
        $store = $this->createStub(Store::class);
        $store->method('getBaseUrl')->willReturn('https://shop.test/media/');
        $storeManager = $this->createStub(StoreManagerInterface::class);
        $storeManager->method('getStore')->willReturn($store);
        $context->method('getStoreManager')->willReturn($storeManager);
        $urlBuilder = $this->createStub(UrlInterface::class);
        $urlBuilder->method('getDirectUrl')->willReturnCallback(fn (string $path) => 'https://shop.test/' . $path);
        $context->method('getUrlBuilder')->willReturn($urlBuilder);

        $block = (new ObjectManager($this))->getObject(AbstractColumns::class, [
            'conditionsHelper' => new Conditions(new Json(), new Normalizer()),
            'context' => $context,
            'data' => $data,
            'fieldValue' => new FieldValue(new Escaper()),
            'repeatableValueEncoder' => $this->encoder,
            'cacheTags' => $this->cacheTags,
        ]);
        $this->assertInstanceOf(AbstractColumns::class, $block);

        return $block;
    }

    /**
     * Test repeatable field decodes rows and escaping layers
     */
    public function testRepeatableFieldDecodesRowsAndEscapingLayers(): void
    {
        $block = $this->block([
            'repeatable_items' => $this->encoder->encode([
                ['title' => 'a|b `c`', 'html' => '&lt;p&gt;Hi&lt;/p&gt;', 'nested' => ['x']],
            ]),
        ]);

        $this->assertSame(
            [['title' => 'a|b `c`', 'html' => '<p>Hi</p>', 'nested' => ['x']]],
            $block->getRepeatableField('repeatable_items')
        );
    }

    /**
     * Test repeatable field of A widget instance array
     */
    public function testRepeatableFieldOfAWidgetInstanceArray(): void
    {
        $block = $this->block(['repeatable_items' => [['title' => 'Tom &amp; Jerry']]]);

        $this->assertSame([['title' => 'Tom & Jerry']], $block->getRepeatableField('repeatable_items'));
    }

    /**
     * Rows moved in the admin table keep the index they were created with; the block returns them as a list.
     */
    public function testReorderedRowsAreReturnedAsAListInTheirOrder(): void
    {
        $block = $this->block(
            ['repeatable_items' => [2 => ['title' => 'c'], 0 => ['title' => 'a'], 1 => ['title' => 'b']]]
        );

        $this->assertSame(
            [['title' => 'c'], ['title' => 'a'], ['title' => 'b']],
            $block->getRepeatableField('repeatable_items')
        );
    }

    /**
     * The linked rows come in the order of the field; deleted rows, rows without an id and repeated ids are left out
     */
    public function testLinkedRows(): void
    {
        $red = ['_id' => 'r1a', 'title' => 'Red'];
        $blue = ['_id' => 'r2b', 'title' => 'Blue'];
        $block = $this->block([
            'colors' => $this->encoder->encode([$red, ['title' => 'Saved before ids'], ['_id' => ''], $blue]),
            'sizes' => [['_id' => 'r1a', 'title' => 'Small']],
        ]);

        $this->assertSame([$blue, $red], $block->getLinkedRows('colors', 'r2b, r9z,r1a,r2b'));
        $this->assertSame('Small', $block->getLinkedRows('sizes', 'r1a')[0]['title']);
        foreach (['', null, ',', '0', []] as $empty) {
            $this->assertSame([], $block->getLinkedRows('colors', $empty));
        }
        $this->assertSame([], $block->getLinkedRows('no_such_parameter', 'r1a'));

        $block->setData('colors', [['_id' => 'r1a', 'title' => 'Dark red']]);
        $this->assertSame('Dark red', $block->getLinkedRows('colors', 'r1a')[0]['title']);
    }

    /**
     * Test undecodable rows are logged and give no rows
     */
    public function testUndecodableRowsAreLoggedAndGiveNoRows(): void
    {
        $this->logger = $this->createMock(LoggerInterface::class);
        $this->logger->expects($this->once())->method('warning');
        $block = $this->block(['repeatable_items' => '[^[`title`:`tick a`b`^]]']);

        $this->assertSame([], $block->getRepeatableField('repeatable_items'));
    }

    /**
     * Test text and html helpers
     */
    public function testTextAndHtmlHelpers(): void
    {
        $block = $this->block([
            'body_textarea' => "Line &amp;lt;b&amp;gt;one&amp;lt;/b&amp;gt;\nline two",
            'body_wysiwyg' => '&amp;lt;p&amp;gt;Hi &amp;lt;strong&amp;gt;you&amp;lt;/strong&amp;gt;'
                . '&amp;lt;script&amp;gt;x&amp;lt;/script&amp;gt;&amp;lt;/p&amp;gt;',
        ]);

        $this->assertSame("Line <b>one</b>\nline two", $block->getText('body_textarea'));
        $this->assertSame("Line &lt;b&gt;one&lt;/b&gt;<br />\nline two", $block->getTextWithBreaks('body_textarea'));
        $this->assertSame('<p>Hi <strong>you</strong></p>', $block->getHtml('body_wysiwyg'));
        $this->assertSame('', $block->getText('missing'));
    }

    /**
     * Test html helpers turn media directives into urls
     */
    public function testHtmlHelpersTurnMediaDirectivesIntoUrls(): void
    {
        $block = $this->block(['body' => '<img src="{{media url="wysiwyg/a.jpg"}}" alt="" />']);

        $this->assertSame('<img src="https://shop.test/media/wysiwyg/a.jpg" alt="" />', $block->getHtml('body'));
        $this->assertSame(
            '<img src="https://shop.test/media/wysiwyg/b.jpg" alt="" />',
            $block->getRowHtml(['html' => '<img src="{{media url=&quot;wysiwyg/b.jpg&quot;}}" alt="" />'], 'html')
        );
    }

    /**
     * Test row helpers
     */
    public function testRowHelpers(): void
    {
        $block = $this->block([]);
        $row = ['text' => "a <b>\nb", 'html' => '<p onclick="x()">Hi</p>'];

        $this->assertSame("a &lt;b&gt;<br />\nb", $block->getRowText($row, 'text'));
        $this->assertSame('<p>Hi</p>', $block->getRowHtml($row, 'html'));
        $this->assertSame('', $block->getRowHtml($row, 'missing'));
    }

    /**
     * Image values
     *
     * @return array<string, array<int, mixed>>
     */
    public static function imageValues(): array
    {
        return [
            'media-relative path' => ['wysiwyg/a.jpg', 'https://shop.test/media/wysiwyg/a.jpg'],
            'path with media folder (media gallery insert)' => [
                '/media/wysiwyg/a.jpg',
                'https://shop.test/media/wysiwyg/a.jpg',
            ],
            'path with pub/media' => ['/pub/media/wysiwyg/a.jpg', 'https://shop.test/media/wysiwyg/a.jpg'],
            'leading slash' => ['/wysiwyg/a.jpg', 'https://shop.test/media/wysiwyg/a.jpg'],
            'media directive' => ['{{media url="wysiwyg/a.jpg"}}', 'https://shop.test/media/wysiwyg/a.jpg'],
            'escaped media directive' => [
                '{{media url=&quot;wysiwyg/a.jpg&quot;}}',
                'https://shop.test/media/wysiwyg/a.jpg',
            ],
            'absolute URL (CDN)' => ['https://cdn.example.com/a.jpg', 'https://cdn.example.com/a.jpg'],
            'store media URL' => ['https://shop.test/media/wysiwyg/a.jpg', 'https://shop.test/media/wysiwyg/a.jpg'],
            'protocol-relative URL' => ['//cdn.example.com/a.jpg', '//cdn.example.com/a.jpg'],
            'empty' => ['', ''],
        ];
    }

    /**
     * Test image urls
     *
     * @param string $value
     * @param string $expected
     * @dataProvider imageValues
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('imageValues')]
    public function testImageUrls(string $value, string $expected): void
    {
        $block = $this->block(['image' => $value]);

        $this->assertSame($expected, $block->getImageUrlByPath($value));
        $this->assertSame($expected, $block->getImageUrl('image'));
    }

    /**
     * Test the images of a field with `multiple`: in order, without empty ones, a comma in a path is stored as %2C
     */
    public function testSeveralImageUrls(): void
    {
        $block = $this->block([]);

        $this->assertSame(
            ['https://shop.test/media/wysiwyg/b.jpg', 'https://shop.test/media/wysiwyg/a%2Cc.jpg'],
            $block->getImageUrls('wysiwyg/b.jpg,,wysiwyg/a%2Cc.jpg')
        );
        $this->assertSame([], $block->getImageUrls(''));
        $this->assertSame([], $block->getImageUrls(null));
    }

    /**
     * Link values
     *
     * @return array<string, array<int, mixed>>
     */
    public static function linkValues(): array
    {
        return [
            'absolute' => ['https://example.com/a', 'https://example.com/a'],
            'protocol-relative' => ['//cdn.example.com/x', '//cdn.example.com/x'],
            'mailto' => ['mailto:a@b.c', 'mailto:a@b.c'],
            'tel' => ['tel:+39123', 'tel:+39123'],
            'anchor' => ['#top', '#top'],
            'query only' => ['?page=2', '?page=2'],
            'relative path' => ['about-us', 'https://shop.test/about-us'],
            'leading slash, .html kept without trailing slash' => [
                '/gear/bags.html',
                'https://shop.test/gear/bags.html',
            ],
            'query and fragment kept' => ['/sale?x=1&y=2#list', 'https://shop.test/sale?x=1&y=2#list'],
            'path containing "http"' => ['/blog/http-guide', 'https://shop.test/blog/http-guide'],
            'escaped' => ['/sale?x=1&amp;amp;y=2', 'https://shop.test/sale?x=1&y=2'],
            'script' => ['javascript:alert(1)', ''],
            'escaped script with a line break' => ["java&amp;#10;script:alert(1)", ''],
            'data' => ['data:text/html,x', ''],
            'empty' => ['', ''],
        ];
    }

    /**
     * Test prepared url
     *
     * @param string $value
     * @param string $expected
     * @dataProvider linkValues
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('linkValues')]
    public function testPreparedUrl(string $value, string $expected): void
    {
        $this->assertSame($expected, $this->block([])->getPreparedUrl($value));
    }

    /**
     * Test conditions keep the stored values and an unreadable value gives no rows
     */
    public function testConditionsKeepTheStoredValuesAndAnUnreadableValueGivesNoRows(): void
    {
        $rows = [['title' => 'T &amp; C'], ['title' => 'b']];

        $this->assertSame($rows, $this->block(['conditions' => $this->encoder->encode($rows)])->getConditions());
        $block = $this->block(['conditions_encoded' => $this->encoder->encode($rows)]);
        $this->assertSame($rows, $block->getConditions());
        // saved by 1.0 with a backtick in a text: Conditions::decode() fails on it
        $this->assertSame([], $this->block(['conditions' => '^[`1`:^[`title`:`a`b`^]^]'])->getConditions());
        $this->assertSame([], $this->block([])->getConditions());
    }

    /**
     * Test rows as objects
     */
    public function testRowsAsObjects(): void
    {
        $objects = $this->block(['repeatable_items' => $this->encoder->encode([['title' => 'a']])])
            ->getRepeatableFieldAsObject('repeatable_items');

        $this->assertCount(1, $objects);
        $this->assertSame('a', $objects[0]->getData('title'));
    }

    /**
     * Test the description is sanitized
     */
    public function testPreparedDescription(): void
    {
        $block = $this->block([
            'text' => '&lt;b&gt;one&lt;/b&gt;\EOLtwo<img src="x" onerror="x()"><script>x()</script>',
        ]);

        $this->assertSame('<b>one</b><br />two<img src="x" alt="x" />', $block->getPreparedDescription('text'));
        $this->assertSame('', $block->getPreparedDescription('missing'));
    }

    /**
     * Test the tags of what the view models loaded
     */
    public function testIdentities(): void
    {
        $block = $this->block([]);
        $this->assertSame([], $block->getIdentities());

        $this->cacheTags->add('cat_p', 5);
        $this->cacheTags->add('cat_p', 5);
        $this->cacheTags->add('cat_c', 5);
        $this->assertSame(['cat_p_5', 'cat_c_5'], $block->getIdentities());

        $this->cacheTags->_resetState();
        $this->assertSame([], $block->getIdentities());
    }
}
