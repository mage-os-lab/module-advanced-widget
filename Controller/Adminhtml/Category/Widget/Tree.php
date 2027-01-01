<?php
declare(strict_types=1);

namespace MageOS\AdvancedWidget\Controller\Adminhtml\Category\Widget;

use MageOS\AdvancedWidget\Model\CategoryList;
use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Controller\Result\Json;
use Magento\Framework\Controller\Result\JsonFactory;

/**
 * The category tree of the category and categories row fields (js/category-selection.js)
 */
class Tree extends Action implements HttpPostActionInterface
{
    public const ADMIN_RESOURCE = 'Magento_Widget::widget_instance';

    /**
     * Constructor
     *
     * @param Context $context
     * @param JsonFactory $resultJsonFactory
     * @param CategoryList $categoryList
     */
    public function __construct(
        Context $context,
        private readonly JsonFactory $resultJsonFactory,
        private readonly CategoryList $categoryList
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
     * All categories, as jsTree data
     *
     * @return Json
     */
    public function execute(): Json
    {
        return $this->resultJsonFactory->create()->setData($this->categoryList->getTree());
    }
}
