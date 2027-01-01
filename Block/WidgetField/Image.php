<?php
declare(strict_types=1);

namespace MageOS\AdvancedWidget\Block\WidgetField;

use MageOS\AdvancedWidget\Model\WidgetFieldRequest;
use Magento\Backend\Block\Template;
use Magento\Backend\Block\Template\Context;
use Magento\Backend\Block\Widget\Button;
use Magento\Framework\Data\Form\Element\AbstractElement;
use Magento\Framework\Data\Form\Element\Factory;
use Magento\Framework\Data\Form\Element\Text;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\View\Helper\SecureHtmlRenderer;

/**
 * Image widget parameter: a text input with a button opening the media gallery
 */
class Image extends Template
{
    /**
     * Constructor
     *
     * @param Context $context
     * @param Factory $elementFactory
     * @param SecureHtmlRenderer $secureRenderer
     * @param array<string,mixed> $data
     */
    public function __construct(
        Context $context,
        protected Factory $elementFactory,
        private readonly SecureHtmlRenderer $secureRenderer,
        array $data = []
    ) {
        parent::__construct($context, $data);
    }

    /**
     * Adds the image input and its media gallery button to the parameter
     *
     * @param AbstractElement $element Form Element
     * @return AbstractElement
     * @throws LocalizedException
     */
    public function prepareElementHtml(AbstractElement $element): AbstractElement
    {
        $config = $this->_getData('config');
        $sourceUrl = $this->getUrl(
            'cms/wysiwyg_images/index',
            [
                'target_element_id' => $element->getId(),
                'type' => 'image',
            ] + WidgetFieldRequest::MEDIA_BROWSER_PARAMS
        );

        /** @var Button $chooser */
        $chooser = $this->getLayout()->createBlock(Button::class)
            ->setType('button')
            ->setClass('btn-chooser')
            ->setLabel($config['button']['open'] ?? __('Choose Image...'))
            ->setOnClick('MediabrowserUtility.openDialog(' . json_encode($sourceUrl, JSON_HEX_APOS | JSON_HEX_QUOT)
                . ', 0, 0, "MediaBrowser", {})')
            ->setDisabled($element->getReadonly());

        /** @var Text $input */
        $input = $this->elementFactory->create('text', ['data' => $element->getData()]);
        $input->setId($element->getId());
        $input->setForm($element->getForm());
        $input->setClass('widget-option input-text admin__control-text');
        if ($element->getRequired()) {
            $input->addClass('required-entry');
        }
        // the parameter's own field (a label) would show the value as text next to the input
        $element->setValue(null);

        $element->setData('after_element_html', $input->getElementHtml() . $chooser->toHtml()
            . $this->secureRenderer->renderTag('script', [], "require(['mage/adminhtml/browser']);", false));

        return $element;
    }
}
