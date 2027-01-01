<?php
declare(strict_types=1);

namespace MageOS\AdvancedWidget\Test\Unit\Block\Widgets;

use MageOS\AdvancedWidget\Block\Widgets\Template;
use Magento\Framework\TestFramework\Unit\Helper\ObjectManager;
use PHPUnit\Framework\TestCase;

#[\PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations]
class TemplateTest extends TestCase
{
    /**
     * Test expressions
     *
     * @param array<int|string,mixed> $expressions
     * @param array<string,mixed> $params
     * @param string|null $expected
     * @dataProvider expressions
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('expressions')]
    public function testResolveExpression(array $expressions, array $params, ?string $expected): void
    {
        $block = (new ObjectManager($this))->getObject(Template::class);
        $this->assertInstanceOf(Template::class, $block);

        $this->assertSame($expected, $block->resolveExpression($expressions, $params));
    }

    /**
     * Expressions
     *
     * @return array<string, array{array<int|string,mixed>, array<string,mixed>, string|null}>
     */
    public static function expressions(): array
    {
        return [
            'plain' => [['a', 'b c'], [], 'a b c'],
            'conditions' => [['on' => true, 'off' => false, 'empty' => '', 'none' => null], [], 'on'],
            'nothing' => [['off' => false], [], null],
            'the value of the condition' => [['w-{0}' => 5], [], 'w-5'],
            'a parameter' => [['w-{size}'], ['size' => 'xl'], 'w-xl'],
            'a missing parameter' => [['w-{size}'], [], null],
            'numbers and flags' => [
                ['w-{size}', 'on {@flag}', 'off {@no}'],
                ['size' => 0, 'flag' => true, 'no' => false],
                'w-0 on',
            ],
            'equal' => [['row {@dir: horizontal|h}', 'col {@dir: vertical}'], ['dir' => 'vertical'], 'col'],
            'equal to a number' => [['one {@columns: 1}', 'two {@columns: 2}'], ['columns' => 2], 'two'],
            'not' => [['a {@!x}', 'b {@!y}'], ['x' => 'set'], 'b'],
            'optional' => [['a[-{x}][-{y}] {@z}'], ['x' => '1', 'z' => '1'], 'a-1'],
            'percent sign' => [['w-{x}[-{y}]'], ['x' => '50%', 'y' => '%s 10%'], 'w-50%-%s 10%'],
            'a list' => [['a {x}'], ['x' => ['b']], null],
        ];
    }
}
