<?php
declare(strict_types=1);

namespace MageOS\AdvancedWidget\Test\Integration\Fixture;

use MageOS\AdvancedWidget\Block\Widgets\Repeatable;

/**
 * Test widget: prints what its template would read, as JSON
 */
class SlidesWidget extends Repeatable
{
    public const WIDGET_ID = 'mageos_aw_test_slides';

    /**
     * The rows and the title as the widget's helpers return them
     */
    protected function _toHtml(): string
    {
        return (string)json_encode([
            'title' => $this->getText('title'),
            'slides' => $this->getRepeatableField('slides'),
        ]);
    }
}
