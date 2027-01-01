<?php
declare(strict_types=1);

namespace MageOS\AdvancedWidget\Test\Unit\Observer;

use MageOS\AdvancedWidget\Observer\AllowImages;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\DataObject;
use Magento\Framework\Event\Observer;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class AllowImagesTest extends TestCase
{
    /**
     * Requests
     *
     * @return array<string, array<int, mixed>>
     */
    public static function requests(): array
    {
        return [
            'another editor keeps the store setting (off)' => [null, false, false],
            'another editor keeps the store setting (on)' => [null, true, true],
            'widget field gets static URLs' => ['1', false, true],
        ];
    }

    /**
     * Test static urls are allowed only for widget fields
     *
     * @param string|null $widgetParam
     * @param bool $before
     * @param bool $expected
     * @dataProvider requests
     */
    #[DataProvider('requests')]
    public function testStaticUrlsAreAllowedOnlyForWidgetFields(
        ?string $widgetParam,
        bool $before,
        bool $expected
    ): void {
        $request = $this->createStub(RequestInterface::class);
        $request->method('getParam')->willReturnMap([['widget', null, $widgetParam]]);
        $result = new \stdClass();
        $result->isAllowed = $before;

        (new AllowImages($request))->execute(new Observer(['result' => $result]));

        $this->assertSame($expected, $result->isAllowed);
    }
}
