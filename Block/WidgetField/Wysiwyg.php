<?php
declare(strict_types=1);

namespace MageOS\AdvancedWidget\Block\WidgetField;

use MageOS\AdvancedWidget\Model\WidgetFieldRequest;
use Magento\Backend\Block\Template;
use Magento\Backend\Block\Template\Context;
use Magento\Cms\Model\Wysiwyg\Config;
use Magento\Framework\DataObject;
use Magento\Framework\Data\Form\Element\AbstractElement;
use Magento\Framework\Data\Form\Element\Factory;

class Wysiwyg extends Template
{
    /**
     * @var Factory
     */
    private Factory $factoryElement;
    /**
     * @var Config
     */
    private Config $wysiwygConfig;

    /**
     * Constructor
     *
     * @param Context $context
     * @param Factory $factoryElement
     * @param Config $wysiwygConfig
     * @param array<string,mixed> $data
     */
    public function __construct(
        Context $context,
        Factory $factoryElement,
        Config $wysiwygConfig,
        array $data = []
    ) {
        $this->factoryElement = $factoryElement;
        $this->wysiwygConfig = $wysiwygConfig;
        parent::__construct($context, $data);
    }

    /**
     * Prepare chooser element HTML
     *
     * @param AbstractElement $element Form Element
     * @return AbstractElement
     */
    public function prepareElementHtml(AbstractElement $element): AbstractElement
    {
        $editor = $this->factoryElement->create('editor', ['data' => $element->getData()])
            ->setLabel('')
            ->setWysiwyg(true)
            ->setConfig($this->getEditorConfig())
            ->setForceLoad(true)
            ->setForm($element->getForm());

        if ($element->getRequired()) {
            $editor->addClass('required-entry');
        }

        // the parameter's own field (a label) would show the value as text next to the editor
        $element->setValue(null);
        $element->setData('after_element_html', $editor->getElementHtml());

        return $element;
    }

    /**
     * Editor config whose media gallery inserts images the way a widget parameter can store them.
     *
     * @return DataObject
     */
    protected function getEditorConfig(): DataObject
    {
        $config = $this->wysiwygConfig->getConfig([
            // getHtml() doesn't replace variables, so a widget has to ask for them
            'add_variables' => filter_var($this->getData('add_variables'), FILTER_VALIDATE_BOOLEAN),
            'add_widgets' => false,
            'add_images' => true
        ]);
        $browserUrl = (string)$config->getData('files_browser_window_url');
        if (str_contains($browserUrl, '/wysiwyg_images/')) {
            $config->setData('files_browser_window_url', $this->getUrl(
                'cms/wysiwyg_images/index',
                [WidgetFieldRequest::PARAM => WidgetFieldRequest::VALUE]
            ));
        }

        return $config;
    }
}
