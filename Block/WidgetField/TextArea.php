<?php
declare(strict_types=1);

namespace MageOS\AdvancedWidget\Block\WidgetField;

use Magento\Backend\Block\Template\Context;
use Magento\Framework\Data\Form\Element\AbstractElement;
use Magento\Framework\Data\Form\Element\Factory;

class TextArea extends \Magento\Backend\Block\Template
{

    /**
     * Constructor
     *
     * @param Context $context
     * @param Factory $elementFactory
     * @param array<string,mixed> $data
     */
    public function __construct(
        Context $context,
        protected Factory $elementFactory,
        array $data = []
    ) {
        parent::__construct($context, $data);
    }

    /**
     * Replaces the parameter's field with a textarea
     *
     * @param AbstractElement $element
     * @return AbstractElement
     */
    public function prepareElementHtml(AbstractElement $element): AbstractElement
    {
        $input = $this->elementFactory->create("textarea", ['data' => $element->getData()]);
        $input->setId($element->getId());
        $input->setForm($element->getForm());
        $input->setClass("widget-option input-textarea admin__control-text");
        if ($element->getRequired()) {
            $input->addClass('required-entry');
        }

        // the parameter's own field (a label) would show the value as text next to the textarea
        $element->setValue(null);
        $element->setData('after_element_html', $input->getElementHtml());
        return $element;
    }
}
