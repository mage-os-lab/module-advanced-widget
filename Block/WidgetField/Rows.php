<?php
declare(strict_types=1);

namespace MageOS\AdvancedWidget\Block\WidgetField;

use InvalidArgumentException;
use Magento\Backend\Block\Template\Context;
use Magento\Framework\App\ObjectManager;
use Magento\Widget\Helper\Conditions;
use MageOS\AdvancedWidget\Block\Adminhtml\Renderer\Repeatable;
use MageOS\AdvancedWidget\Model\RepeatableValueEncoder;
use Magento\Backend\Block\Template;
use Magento\Framework\Data\Form\Element\AbstractElement;
use Magento\Framework\Exception\LocalizedException;

class Rows extends Template
{

    /**
     * @var array<string, mixed>
     */
    protected $rows = [];

    /**
     * @var RepeatableValueEncoder
     */
    protected RepeatableValueEncoder $encoder;

    /**
     * Constructor
     *
     * @param Conditions $conditions not used any more; kept for row classes that call this constructor
     * @param Context $context
     * @param array<string,mixed> $data
     * @param RepeatableValueEncoder|null $encoder
     */
    public function __construct(
        protected Conditions $conditions,
        Context $context,
        array $data = [],
        ?RepeatableValueEncoder $encoder = null
    ) {
        parent::__construct($context, $data);
        if ($encoder === null) {
            /** @var RepeatableValueEncoder $encoder */
            $encoder = ObjectManager::getInstance()->get(RepeatableValueEncoder::class);
        }
        $this->encoder = $encoder;
    }

    /**
     * Replaces the parameter's field with the rows table
     *
     * @param AbstractElement $element
     * @return void
     * @throws LocalizedException
     */
    public function prepareElementHtml(AbstractElement $element): void
    {
        /** @var Repeatable $fieldRenderer */
        $fieldRenderer = $this->getLayout()->createBlock(Repeatable::class);
        if (!empty($element->getValue())) {
            try {
                $element->setData('value', $this->encoder->decode($element->getValue()));
            } catch (InvalidArgumentException $e) {
                // saved by an earlier version with text it could not encode: show the form instead of failing it
                $element->setData('value', []);
                $element->setData('note', __(
                    'The saved rows of this field could not be read and are shown empty. Saving replaces them.'
                ));
            }
        }
        $fieldRenderer->setRows($this->rows);
        $element->setRenderer($fieldRenderer);
    }
}
