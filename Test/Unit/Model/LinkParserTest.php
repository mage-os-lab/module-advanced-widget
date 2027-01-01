<?php
declare(strict_types=1);

namespace MageOS\AdvancedWidget\Test\Unit\Model;

use MageOS\AdvancedWidget\Model\LinkParser;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class LinkParserTest extends TestCase
{
    /**
     * Test the parts of a link
     *
     * @param mixed $value
     * @param array<string, mixed>|null $link
     * @dataProvider links
     */
    #[DataProvider('links')]
    public function testParse(mixed $value, ?array $link): void
    {
        $this->assertSame($link, (new LinkParser())->parse($value));
    }

    /**
     * Links
     *
     * @return array<string, array{mixed, array<string, mixed>|null}>
     */
    public static function links(): array
    {
        $category = ['type' => 'category', 'id' => 12, 'url' => '', 'newTab' => false];
        $url = ['type' => 'url', 'id' => 0, 'url' => 'https://example.com/a:b?c=1', 'newTab' => false];

        return [
            'category' => ['category:12', $category],
            'new tab' => ['blank:category:12', array_merge($category, ['newTab' => true])],
            'url' => ['url:https://example.com/a:b?c=1', $url],
            'no link' => ['', null],
            'no target' => ['category:', null],
            'no url' => ['blank:url: ', null],
            'no id' => ['product:abc', null],
            'zero' => ['page:0', null],
            'unknown type' => ['block:3', null],
            'only a new tab' => ['blank:', null],
            'plain text' => ['about-us', null],
            'missing' => [null, null],
            'a list' => [['category:12'], null],
        ];
    }
}
