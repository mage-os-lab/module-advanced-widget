<?php
declare(strict_types=1);

namespace MageOS\AdvancedWidget\Test\Unit\Model;

use InvalidArgumentException;
use MageOS\AdvancedWidget\Model\RepeatableValueEncoder;
use Magento\Framework\Data\Wysiwyg\Normalizer;
use Magento\Framework\Escaper;
use Magento\Framework\Filter\Template;
use Magento\Framework\Filter\Template\Tokenizer\Parameter;
use Magento\Framework\Serialize\Serializer\Json;
use Magento\Widget\Helper\Conditions;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class RepeatableValueEncoderTest extends TestCase
{
    /**
     * @var Conditions
     */
    private Conditions $conditions;
    /**
     * @var RepeatableValueEncoder
     */
    private RepeatableValueEncoder $encoder;

    /**
     * Set up
     */
    protected function setUp(): void
    {
        $this->conditions = new Conditions(new Json(), new Normalizer());
        $this->encoder = new RepeatableValueEncoder($this->conditions, new Normalizer());
    }

    /**
     * Text an editor may type, including every character the Conditions encoding or the directive gives a meaning to.
     *
     * @return array<string, array<int, mixed>>
     */
    public static function values(): array
    {
        return [
            'plain' => ['Plain text'],
            'pipe' => ['a|b'],
            'backtick' => ['a`b'],
            'caret brackets' => ['^[x^]'],
            'braces' => ['{x}'],
            'directive end' => ['a}}b'],
            'directive start' => ['{{media url="x"}}'],
            'double quote' => ['say "hi"'],
            'single quote' => ["it's"],
            'backslash' => ['C:\\path\\n'],
            'percent sequences' => ['100%25 and %41'],
            'html' => ['<p class="x">Hello <strong>bold</strong> &amp; <a href="https://e.x/?a=1&b=2">link</a></p>'],
            'newlines' => ["line one\nline two\r\n"],
            'unicode' => ['✓ é 日本'],
            'media path' => ['/media/wysiwyg/home/a.jpg'],
            'media path without slash' => ['media/wysiwyg/a.jpg'],
            'media url' => ['https://shop.test/pub/media/wysiwyg/a.jpg'],
            'all together' => ['a|b `c` ^[d^] {e} }} "q" \'s\' <b>x</b> & y \\ %41 ✓'],
        ];
    }

    /**
     * Test round trip
     *
     * @param string $value
     * @dataProvider values
     */
    #[DataProvider('values')]
    public function testRoundTrip(string $value): void
    {
        $rows = [['title' => $value, 'other' => 'x'], ['title' => 'second']];

        $this->assertSame($rows, $this->encoder->decode($this->encoder->encode($rows)));
    }

    /**
     * Test core conditions decode reads the new format
     *
     * @param string $value
     * @dataProvider values
     */
    #[DataProvider('values')]
    public function testCoreConditionsDecodeReadsTheNewFormat(string $value): void
    {
        $rows = [['title' => $value]];

        $this->assertSame($rows, $this->conditions->decode($this->encoder->encode($rows)));
    }

    /**
     * Test encoded value survives directive html escaping and core parser
     *
     * @param string $value
     * @dataProvider values
     */
    #[DataProvider('values')]
    public function testEncodedValueSurvivesDirectiveHtmlEscapingAndCoreParser(string $value): void
    {
        $rows = [['title' => $value]];
        $encoded = $this->encoder->encode($rows);
        $this->assertDoesNotMatchRegularExpression('/[&<>"\'%]|}}/', $encoded);

        $escaper = new Escaper();
        $directive = '{{widget type="X" repeatable_items="' . $escaper->escapeHtmlAttr($encoded, false) . '"}}';
        // Page Builder stores the directive as element text
        $stored = htmlspecialchars($directive, ENT_NOQUOTES, 'UTF-8', true);
        $this->assertSame(1, preg_match(Template::CONSTRUCTION_PATTERN, $stored, $match));
        $tokenizer = new Parameter();
        $tokenizer->setString($match[2] ?? '');
        $params = $tokenizer->tokenize();

        $this->assertSame($rows, $this->encoder->decode($params['repeatable_items']));
    }

    /**
     * Media content patterns
     *
     * The patterns of Magento's media content sync (Magento_MediaContentCms, Magento_MediaContentCatalog and
     * Magento_MediaGalleryRenditions, etc/media_content.xml), copied so the test needs no Magento installation.
     *
     * @return array<string, array<int, mixed>>
     */
    public static function mediaContentPatterns(): array
    {
        return [
            'cms media_gallery' => ['/{{media url="?(.*?)"?}}/'],
            'cms wysiwyg' => ['/src=".*\\/media\\/(.*?)"/'],
            'catalog_image' => ['/^\\/?media\\/(.*)/'],
            'catalog_image_with_pub' => ['/^\\/pub\\/?media\\/(.*)/'],
            'renditions media_gallery_renditions' => [
                '/{{media url=(?:"|&amp;quot;)(?:.renditions)?(.*?)(?:"|&amp;quot;)}}/',
            ],
            'renditions media_gallery' => ['/{{media url="?(?:.*?\\.renditions\\/)?(.*?)"?}}/'],
            'renditions wysiwyg' => ['/src=".*\\/media\\/(?:.renditions\\/)*(.*?)"/'],
        ];
    }

    /**
     * Test media content sync finds no path inside encoded rows
     *
     * Saving content with image paths in rows logged "There is no such media asset with path
     * "wysiwyg/a.jpg`,`title`:..."": the sync's patterns found the path inside the encoded rows and read on to the end
     * of the attribute.
     *
     * @param string $pattern
     * @dataProvider mediaContentPatterns
     */
    #[DataProvider('mediaContentPatterns')]
    public function testMediaContentSyncFindsNoPathInsideEncodedRows(string $pattern): void
    {
        $rows = [
            ['image' => '/media/wysiwyg/home/a.jpg', 'title' => 'First'],
            ['image' => 'media/wysiwyg/b.jpg', 'link' => 'https://shop.test/pub/media/c.jpg'],
            ['image' => '{{media url="wysiwyg/d.jpg"}}', 'title' => 'Directive'],
        ];
        $encoded = $this->encoder->encode($rows);
        // Page Builder content with an image before the widget: the wysiwyg pattern starts at that src
        $content = '<figure><img src="https://shop.test/media/wysiwyg/banner.jpg" alt=""></figure>'
            . '<div data-content-type="mageos_widget">{{widget type="X" repeatable_items="' . $encoded . '"}}</div>';

        $this->assertStringNotContainsString('media/', $encoded);
        $this->assertSame(0, preg_match($pattern, $encoded));
        preg_match_all($pattern, $content, $matches);
        foreach ($matches[1] ?? [] as $path) {
            $this->assertSame('wysiwyg/banner.jpg', $path, 'only the real image of the content is found');
        }
        $this->assertSame($rows, $this->encoder->decode($encoded));
    }

    /**
     * Test rows saved before the media path escape are still read
     */
    public function testRowsSavedBeforeTheMediaPathEscapeAreStillRead(): void
    {
        $rows = [['image' => '/media/wysiwyg/a.jpg', 'title' => 'Saved before']];
        // the encoding of the previous version: "media/" written as it is
        $previous = str_replace('media|u002f', 'media/', $this->encoder->encode($rows));

        $this->assertStringContainsString('/media/wysiwyg/a.jpg', $previous);
        $this->assertSame($rows, $this->encoder->decode($previous));
    }

    /**
     * Test decodes values saved with the previous encoding
     */
    public function testDecodesValuesSavedWithThePreviousEncoding(): void
    {
        $rows = [['title' => 'Old <b>row</b> "quoted"', 'image' => 'wysiwyg/a.jpg']];
        $legacy = str_replace('"', '|', $this->conditions->encode($rows));

        $this->assertSame($rows, $this->encoder->decode($legacy));
    }

    /**
     * Test decode passes arrays through
     */
    public function testDecodePassesArraysThrough(): void
    {
        $rows = [['title' => 'from a widget instance']];

        $this->assertSame($rows, $this->encoder->decode($rows));
    }

    /**
     * Test decode of an empty value gives no rows
     */
    public function testDecodeOfAnEmptyValueGivesNoRows(): void
    {
        $this->assertSame([], $this->encoder->decode(''));
        $this->assertSame([], $this->encoder->decode(null));
    }

    /**
     * Test decode of A broken value throws
     */
    public function testDecodeOfABrokenValueThrows(): void
    {
        $this->expectException(InvalidArgumentException::class);
        // a backtick typed into a row before this fix
        $this->encoder->decode('[^[`title`:`tick a`b`^]]');
    }

    /**
     * Test a long text: a backtracking pattern used up the stack of the regular expression at 8 KB
     */
    public function testALongTextIsKept(): void
    {
        foreach ([8192, 200000] as $length) {
            $rows = [['title' => 'short'], ['html' => str_repeat('<p>é "q" {b}</p>\\', intdiv($length, 17))]];

            $this->assertSame($rows, $this->encoder->decode($this->encoder->encode($rows)));
        }
    }

    /**
     * Test JSON that is no list of rows
     */
    public function testAValueWithoutRowsThrows(): void
    {
        foreach (['5', '0.5', 'true', 'null', '|x|'] as $value) {
            try {
                $this->encoder->decode($value);
                $this->fail($value);
            } catch (InvalidArgumentException $exception) {
                $this->assertNotSame('', $exception->getMessage());
            }
        }
    }
}
