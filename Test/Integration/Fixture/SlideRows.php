<?php
declare(strict_types=1);

namespace MageOS\AdvancedWidget\Test\Integration\Fixture;

use MageOS\AdvancedWidget\Block\WidgetField\Rows;

/**
 * Rows parameter of the test widget: a text, a textarea and a product field
 */
class SlideRows extends Rows
{
    /**
     * @var array<string, array<string, mixed>>
     */
    protected $rows = [
        'title' => ['label' => 'Title', 'type' => 'text', 'required' => true],
        'body' => ['label' => 'Body', 'type' => 'textarea'],
        'product' => ['label' => 'Product', 'type' => 'product'],
    ];
}
