<?php
declare(strict_types=1);

namespace MageOS\AdvancedWidget\Block\WidgetField;

use MageOS\AdvancedWidget\Block\Adminhtml\Renderer\ParameterField;
use Magento\Backend\Block\Template;
use Magento\Framework\Data\Form\Element\AbstractElement;
use Magento\Framework\DataObject;
use Magento\Framework\Exception\LocalizedException;
use Magento\Widget\Block\Adminhtml\Widget\Options;
use Magento\Widget\Model\Widget;

/**
 * A field type of the repeatable rows as a widget parameter of its own: a link, a colour, several products...
 *
 * The item "field" of the block's data in widget.xml has the keys of a row field (`type`, `multiple`...). The value is
 * stored like in a row.
 */
class Field extends Template
{
    /**
     * Keys that are true or false; widget.xml gives them as text
     */
    private const FLAGS = ['multiple', 'searchable'];

    /**
     * Constructor
     *
     * @param Template\Context $context
     * @param Widget $widget
     * @param array<string,mixed> $data
     */
    public function __construct(
        Template\Context $context,
        private readonly Widget $widget,
        array $data = []
    ) {
        parent::__construct($context, $data);
    }

    /**
     * Adds the field to the parameter
     *
     * @param AbstractElement $element
     * @return AbstractElement
     * @throws LocalizedException
     */
    public function prepareElementHtml(AbstractElement $element): AbstractElement
    {
        $field = $this->readBooleans((array)$this->getData('field'));
        $field['label'] = (string)$element->getData('label');
        $field['required'] = (bool)$element->getData('required');

        /** @var ParameterField $renderer */
        $renderer = $this->getLayout()->createBlock(ParameterField::class);
        $html = $renderer->renderField($element, $field, $this->getParentField($element, $field));
        // the parameter's own field (a label) would show the value as text next to the field
        $element->setValue(null);
        $element->setData('after_element_html', $html);

        return $element;
    }

    /**
     * The definition of a field with real booleans: widget.xml gives `true` and `false` as text
     *
     * The default of other types is left as it is, "true" can be one of their options.
     *
     * @param array<string,mixed> $field
     * @return array<string, mixed>
     */
    private function readBooleans(array $field): array
    {
        $keys = self::FLAGS;
        if (($field['type'] ?? null) === 'toggle' && ($field['default'] ?? '') !== '') {
            $keys[] = 'default';
        }
        foreach (array_intersect($keys, array_keys($field)) as $key) {
            $field[$key] = filter_var($field[$key], FILTER_VALIDATE_BOOLEAN);
        }

        return $field;
    }

    /**
     * What the renderer needs of the parameter in `depends_on`: one with this block, or one of Magento's own types
     *
     * @param AbstractElement $element
     * @param array<string,mixed> $field
     * @return array<string, mixed>|null null without `depends_on`, or when the widget has no such parameter
     */
    private function getParentField(AbstractElement $element, array $field): ?array
    {
        $name = (string)($field['depends_on'] ?? '');
        $options = $element->getForm()->getData('parent');
        if ($name === '' || !$options instanceof Options) {
            return null;
        }
        $parameters = $this->widget->getConfigAsObject((string)$options->getData('widget_type'))->getData('parameters');
        foreach (is_array($parameters) ? $parameters : [] as $parameter) {
            if ($parameter->getData('key') !== $name) {
                continue;
            }
            $helper = $parameter->getData('helper_block');
            $definition = $this->readBooleans($helper instanceof DataObject ? (array)$helper->getData('field') : []);
            $values = $options->getData('widget_values');

            return [
                'label' => (string)$parameter->getData('label'),
                'multiple' => $parameter->getData('type') === 'multiselect'
                    || !empty($definition['multiple']),
                'default' => $definition['default'] ?? $parameter->getData('value'),
                'value' => is_array($values) ? $values[$name] ?? '' : '',
            ];
        }

        return null;
    }
}
