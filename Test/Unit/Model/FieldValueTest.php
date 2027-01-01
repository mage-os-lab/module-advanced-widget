<?php
declare(strict_types=1);

namespace MageOS\AdvancedWidget\Test\Unit\Model;

use MageOS\AdvancedWidget\Model\FieldValue;
use Magento\Framework\Escaper;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class FieldValueTest extends TestCase
{
    /**
     * @var FieldValue
     */
    private FieldValue $fieldValue;

    /**
     * Set up
     */
    protected function setUp(): void
    {
        $this->fieldValue = new FieldValue(new Escaper());
    }

    /**
     * Layers
     *
     * @return array<string, array<int, mixed>>
     */
    public static function layers(): array
    {
        return [
            'none' => ['<p>Hi & bye</p>', '<p>Hi & bye</p>'],
            'one' => ['&lt;p&gt;Hi &amp; bye&lt;/p&gt;', '<p>Hi & bye</p>'],
            'two (Page Builder CMS Widget element)' => [
                '&amp;lt;p&amp;gt;Hi &amp;amp; bye&amp;lt;/p&amp;gt;',
                '<p>Hi & bye</p>',
            ],
            'quotes' => ['say &amp;quot;hi&amp;quot; it&amp;#039;s', 'say "hi" it\'s'],
            'plain' => ['a|b `c`', 'a|b `c`'],
        ];
    }

    /**
     * Test decode removes every escaping layer
     *
     * @param string $stored
     * @param string $expected
     * @dataProvider layers
     */
    #[DataProvider('layers')]
    public function testDecodeRemovesEveryEscapingLayer(string $stored, string $expected): void
    {
        $this->assertSame($expected, $this->fieldValue->decode($stored));
    }

    /**
     * Test decode of non scalar values
     */
    public function testDecodeOfNonScalarValues(): void
    {
        $this->assertSame('', $this->fieldValue->decode(null));
        $this->assertSame('', $this->fieldValue->decode(['a']));
        $this->assertSame('12', $this->fieldValue->decode(12));
    }

    /**
     * Test html keeps formatting and removes unsafe markup
     */
    public function testHtmlKeepsFormattingAndRemovesUnsafeMarkup(): void
    {
        $stored = htmlspecialchars(htmlspecialchars(
            '<p style="color: red;">Hello <strong>bold</strong> '
            . '<a href="https://example.com/?a=1&amp;b=2" target="_blank">link</a></p>'
            . '<ul><li>one</li></ul><script>alert(1)</script><img src="x" onerror="alert(2)">'
            . '<a href="javascript:alert(3)">bad</a><iframe src="https://evil.example"></iframe>'
        ));

        $html = $this->fieldValue->html($stored);

        $this->assertStringContainsString('<strong>bold</strong>', $html);
        $this->assertStringContainsString('<li>one</li>', $html);
        $this->assertStringContainsString('style="color:#FF0000;"', $html);
        $this->assertStringContainsString('href="https://example.com/?a=1&amp;b=2"', $html);
        $this->assertStringNotContainsString('<script', $html);
        $this->assertStringNotContainsString('onerror', $html);
        $this->assertStringNotContainsString('javascript:', $html);
        $this->assertStringNotContainsString('<iframe', $html);
    }

    /**
     * Test html without sanitizing returns the decoded value
     */
    public function testHtmlWithoutSanitizingReturnsTheDecodedValue(): void
    {
        $this->assertSame(
            '<script>x</script>',
            $this->fieldValue->html('&amp;lt;script&amp;gt;x&amp;lt;/script&amp;gt;', false)
        );
    }

    /**
     * Test html of an empty value
     */
    public function testHtmlOfAnEmptyValue(): void
    {
        $this->assertSame('', $this->fieldValue->html(null));
    }

    /**
     * Test text with breaks escapes and keeps line breaks
     */
    public function testTextWithBreaksEscapesAndKeepsLineBreaks(): void
    {
        $this->assertSame(
            "Line &lt;b&gt;one&lt;/b&gt; &amp; more<br />\nline two",
            $this->fieldValue->textWithBreaks("Line &amp;lt;b&amp;gt;one&amp;lt;/b&amp;gt; &amp;amp; more\nline two")
        );
    }

    /**
     * Test media directives become urls
     *
     * Images inserted into a WYSIWYG field with Magento's media gallery are {{media}} directives, which the CMS filter
     * doesn't process inside a widget parameter.
     */
    public function testMediaDirectivesBecomeUrls(): void
    {
        $stored = '&lt;p&gt;&lt;img src=&quot;{{media url=&amp;quot;wysiwyg/a.jpg&amp;quot;}}&quot; '
            . 'alt=&quot;A&quot;&gt;'
            . "{{media url='/wysiwyg/b.jpg'}} {{media url=wysiwyg/c.jpg}}&lt;/p&gt;";

        $this->assertSame(
            '<p><img src="https://shop.test/media/wysiwyg/a.jpg" alt="A" />'
            . 'https://shop.test/media/wysiwyg/b.jpg https://shop.test/media/wysiwyg/c.jpg</p>',
            $this->fieldValue->html($stored, true, 'https://shop.test/media/')
        );
    }

    /**
     * Test media directives stay without A media url
     */
    public function testMediaDirectivesStayWithoutAMediaUrl(): void
    {
        $this->assertSame(
            '{{media url="wysiwyg/a.jpg"}}',
            $this->fieldValue->html('{{media url="wysiwyg/a.jpg"}}', false)
        );
    }

    /**
     * Test the schemes of a link
     */
    public function testSafeUrl(): void
    {
        foreach (['https://a.test/x:y', 'MAILTO:a@b.c', '/a:b', '#a:b', '?a=b:c', 'a/b:c', ''] as $url) {
            $this->assertSame($url, $this->fieldValue->safeUrl($url));
        }
        foreach (['javascript:x()', " Java\nScript:x()", "\x01data:text/html,x", 'sms:123'] as $url) {
            $this->assertSame('', $this->fieldValue->safeUrl($url));
        }
        $this->assertSame('sms:123', (new FieldValue(new Escaper(), 'p', ['sms']))->safeUrl('sms:123'));
    }
}
