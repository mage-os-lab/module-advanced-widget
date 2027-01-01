<?php
declare(strict_types=1);

namespace MageOS\AdvancedWidget\Block\WidgetField;

use MageOS\AdvancedWidget\Block\Adminhtml\Renderer\ParameterField;
use MageOS\AdvancedWidget\Model\FieldOptions;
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
     * @param FieldOptions $fieldOptions
     * @param array<string,mixed> $data
     */
    public function __construct(
        Template\Context $context,
        private readonly Widget $widget,
        private readonly FieldOptions $fieldOptions,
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
        $field = $this->readDefinition((array)$this->getData('field'), $element);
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
     * The definition of a field as widget.xml means it
     *
     * Magento gives `true` and `false` as text, and "0" as an empty array. The default of other types than a toggle is
     * not read as a boolean, "true" can be one of their options.
     *
     * @param array<string,mixed> $field
     * @param AbstractElement $element
     * @return array<string, mixed>
     * @throws LocalizedException
     */
    private function readDefinition(array $field, AbstractElement $element): array
    {
        $field = array_map(
            fn (mixed $value): mixed => is_array($value) ? $this->restoreZeros($value) : $value,
            $field
        );
        $keys = self::FLAGS;
        if (($field['type'] ?? null) === 'toggle' && ($field['default'] ?? '') !== '') {
            $keys[] = 'default';
        } elseif (($field['default'] ?? null) === []) {
            $field['default'] = $this->isZeroDefault($field, $element) ? '0' : '';
        }
        foreach (array_intersect($keys, array_keys($field)) as $key) {
            $field[$key] = filter_var($field[$key], FILTER_VALIDATE_BOOLEAN);
        }

        return $field;
    }

    /**
     * The values of a list with "0" where Magento left an empty array: an entry of a default, the label of an option...
     *
     * @param array<int|string,mixed> $values
     * @return array<int|string, mixed>
     */
    private function restoreZeros(array $values): array
    {
        return array_map(
            fn (mixed $value): mixed => match (true) {
                $value === [] => '0',
                is_array($value) => $this->restoreZeros($value),
                default => $value,
            },
            $values
        );
    }

    /**
     * Whether an empty default was "0": only a field with one value that has this option, else it was left empty
     *
     * The options of a field with `depends_on` are those for the default of the other field.
     *
     * @param array<string,mixed> $field
     * @param AbstractElement $element
     * @return bool
     * @throws LocalizedException
     */
    private function isZeroDefault(array $field, AbstractElement $element): bool
    {
        if (($field['type'] ?? null) !== 'select' || filter_var($field['multiple'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
            return false;
        }

        if ($this->fieldOptions->isDependent($field)) {
            $parentDefault = $this->getParentField($element, $field)['default'] ?? '';
            $parentDefault = is_bool($parentDefault) ? (int)$parentDefault : $parentDefault;
            $options = $this->fieldOptions->getDependentOptions(
                (string)$field['source_model'],
                is_scalar($parentDefault) ? (string)$parentDefault : ''
            );
        } else {
            $options = $this->fieldOptions->getOptions($field);
        }

        return in_array('0', array_column($this->fieldOptions->toList($options), 'id'), true);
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
            $definition = $this->readDefinition(
                $helper instanceof DataObject ? (array)$helper->getData('field') : [],
                $element
            );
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
