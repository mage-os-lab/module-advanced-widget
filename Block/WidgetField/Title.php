<?php
declare(strict_types=1);

namespace MageOS\AdvancedWidget\Block\WidgetField;

use Magento\Backend\Block\Template;
use Magento\Framework\Data\Form\Element\AbstractElement;
use Magento\Framework\Data\Form\Element\Renderer\RendererInterface as FormElementRenderer;

class Title extends Template implements FormElementRenderer
{

    /**
     * @var AbstractElement
     */
    protected AbstractElement $element;

    /**
     * @var string
     */
    protected $_template = 'MageOS_AdvancedWidget::widget/field/title.phtml';

    /**
     * Renders the section title
     *
     * @param AbstractElement $element
     * @return string
     */
    public function render(AbstractElement $element): string
    {
        $this->element = $element;
        return $this->toHtml();
    }

    /**
     * The element being rendered
     *
     * @return AbstractElement
     */
    public function getElement(): AbstractElement
    {
        return $this->element;
    }
}
