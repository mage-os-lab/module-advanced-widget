<?php
declare(strict_types=1);

namespace MageOS\AdvancedWidget\Controller\Adminhtml\Row;

use InvalidArgumentException;
use MageOS\AdvancedWidget\Model\FieldOptions;
use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Controller\Result\Json;
use Magento\Framework\Controller\Result\JsonFactory;

/**
 * The options of a row field that depends on another field (js/field/field-options.js)
 */
class Options extends Action implements HttpPostActionInterface
{
    public const ADMIN_RESOURCE = 'Magento_Widget::widget_instance';

    /**
     * Constructor
     *
     * @param Context $context
     * @param JsonFactory $resultJsonFactory
     * @param FieldOptions $fieldOptions
     */
    public function __construct(
        Context $context,
        private readonly JsonFactory $resultJsonFactory,
        private readonly FieldOptions $fieldOptions
    ) {
        parent::__construct($context);
    }

    /**
     * Content > Widgets, or the CMS Widget element of mage-os/module-page-builder-widget (when it is installed)
     *
     * @return bool
     */
    protected function _isAllowed()
    {
        return parent::_isAllowed() || $this->_authorization->isAllowed('MageOS_PageBuilderWidget::widget');
    }

    /**
     * The options for the value of the other field
     *
     * @return Json
     */
    public function execute(): Json
    {
        $result = $this->resultJsonFactory->create();
        $token = $this->getRequest()->getParam('source');
        $parentValue = $this->getRequest()->getParam('parent');
        try {
            $source = $this->fieldOptions->decodeSource(is_string($token) ? $token : '');
        } catch (InvalidArgumentException $e) {
            return $result->setHttpResponseCode(400)->setData(['error' => true]);
        }

        return $result->setData($this->fieldOptions->toList(
            $this->fieldOptions->getDependentOptions($source, is_string($parentValue) ? $parentValue : '')
        ));
    }
}
