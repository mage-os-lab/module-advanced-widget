<?php
declare(strict_types=1);

namespace MageOS\AdvancedWidget\Plugin;

use Magento\Widget\Model\Widget;
use Magento\Widget\Model\Widget\Instance;

/**
 * Widget instances (Content > Widgets) keep their parameters as an array and Magento writes them into the layout update
 * as strings: an array parameter is joined with commas, which fails for rows (arrays of arrays: "Array to string
 * conversion", the instance can't be saved). While the layout update is generated, the rows are given to Magento
 * encoded like in a widget directive; the stored parameters stay an array.
 */
class WidgetInstanceRepeatableItems
{
    /**
     * Constructor
     *
     * @param SaveRepeatableItems $repeatableItems
     * @param Widget $widget
     */
    public function __construct(
        protected SaveRepeatableItems $repeatableItems,
        protected Widget $widget
    ) {
    }

    /**
     * Encodes the rows of repeatable parameters before the widget instance writes its layout update
     *
     * @param Instance $subject
     * @param callable $proceed
     * @param mixed $arguments container and template path
     * @return string
     */
    public function aroundGenerateLayoutUpdateXml(Instance $subject, callable $proceed, ...$arguments): string
    {
        $parameters = $subject->getWidgetParameters();
        $encoded = $this->repeatableItems->encodeRepeatableParams($this->widget, $subject->getType(), $parameters);
        if ($encoded === $parameters) {
            return (string)$proceed(...$arguments);
        }

        $stored = $subject->getData('widget_parameters');
        $subject->setData('widget_parameters', $encoded);
        try {
            return (string)$proceed(...$arguments);
        } finally {
            $subject->setData('widget_parameters', $stored);
        }
    }
}
