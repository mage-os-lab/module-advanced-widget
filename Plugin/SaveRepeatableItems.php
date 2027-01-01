<?php
declare(strict_types=1);

namespace MageOS\AdvancedWidget\Plugin;

use MageOS\AdvancedWidget\Block\WidgetField\Rows;
use MageOS\AdvancedWidget\Model\RepeatableValueEncoder;
use Magento\Framework\DataObject;
use Magento\Framework\ObjectManager\ConfigInterface as ObjectManagerConfig;
use Throwable;

class SaveRepeatableItems
{
    /**
     * Constructor
     *
     * @param RepeatableValueEncoder $encoder
     * @param ObjectManagerConfig $objectManagerConfig
     */
    public function __construct(
        protected RepeatableValueEncoder $encoder,
        protected ObjectManagerConfig $objectManagerConfig
    ) {
    }

    /**
     * Encodes the rows of repeatable parameters so they fit in the widget directive.
     *
     * @param \Magento\Widget\Model\Widget $subject
     * @param mixed $type
     * @param mixed $params
     * @param mixed $asIs
     * @return array{0: mixed, 1: array<string, mixed>, 2: mixed}
     */
    public function beforeGetWidgetDeclaration(
        \Magento\Widget\Model\Widget $subject,
        $type,
        $params = [],
        $asIs = true
    ): array {
        return [$type, $this->encodeRepeatableParams($subject, $type, (array)$params), $asIs];
    }

    /**
     * The parameters with the rows of repeatable parameters encoded as a string.
     *
     * @param \Magento\Widget\Model\Widget $widget
     * @param mixed $type widget type (block class)
     * @param array<string,mixed> $params
     * @return array<string, mixed>
     */
    public function encodeRepeatableParams(\Magento\Widget\Model\Widget $widget, $type, array $params): array
    {
        $parameters = $this->getParameterConfig($widget, $type);
        foreach ($params as $name => $value) {
            if (!is_array($value) || !$this->isRepeatable((string)$name, $parameters)) {
                continue;
            }
            if ($name === 'conditions') {
                // Magento would encode it again; it saves this parameter as `conditions_encoded` and reads it there
                unset($params[$name]);
                $name = 'conditions_encoded';
            }
            $params[$name] = $this->serialize($value);
        }

        return $params;
    }

    /**
     * Is repeatable
     *
     * A parameter is repeatable when its block is a Rows field. Without a widget config (unknown type) the name
     * decides: it must start with `repeatable_`.
     *
     * @param string $name
     * @param array<string,mixed>|null $parameters
     * @return bool
     */
    protected function isRepeatable(string $name, ?array $parameters): bool
    {
        if ($parameters === null || !isset($parameters[$name])) {
            return str_starts_with($name, 'repeatable_');
        }
        $parameter = $parameters[$name];
        $helperBlock = $parameter instanceof DataObject ? $parameter->getData('helper_block') : null;
        $class = $helperBlock instanceof DataObject ? (string)$helperBlock->getData('type') : '';
        if ($class === '') {
            return false;
        }
        $class = ltrim((string)$this->objectManagerConfig->getInstanceType($class), '\\');

        return is_a($class, Rows::class, true);
    }

    /**
     * The parameters of the widget type as declared in widget.xml
     *
     * @param \Magento\Widget\Model\Widget $widget
     * @param mixed $type
     * @return array<string, mixed>|null
     */
    protected function getParameterConfig(\Magento\Widget\Model\Widget $widget, $type): ?array
    {
        if (!is_string($type) || $type === '') {
            return null;
        }
        try {
            $parameters = $widget->getConfigAsObject($type)->getData('parameters');
        } catch (Throwable) {
            return null;
        }

        return is_array($parameters) && $parameters !== [] ? $parameters : null;
    }

    /**
     * The rows encoded for the directive, as a list in the order they were posted.
     *
     * @param array<int|string,mixed> $value rows
     * @return string
     */
    public function serialize(array $value): string
    {
        // the form posts each row under the index it was created with; store them as a list in the order shown
        return $this->encoder->encode(array_values($value));
    }
}
