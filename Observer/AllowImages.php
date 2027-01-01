<?php
declare(strict_types=1);

namespace MageOS\AdvancedWidget\Observer;

use MageOS\AdvancedWidget\Model\WidgetFieldRequest;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;

/**
 * Lets the media gallery return static image URLs for widget fields only.
 *
 * A widget parameter can't hold a {{media}} directive, so the widget fields store the image path.
 * Every other editor keeps the store setting ("Use Static URLs for Media Content in WYSIWYG").
 */
class AllowImages implements ObserverInterface
{
    /**
     * Constructor
     *
     * @param RequestInterface $request
     */
    public function __construct(
        protected RequestInterface $request
    ) {
    }

    /**
     * Allows the media gallery for an image field of a widget
     *
     * @param Observer $observer
     */
    public function execute(Observer $observer): void
    {
        if (WidgetFieldRequest::isWidgetFieldRequest($this->request)) {
            $observer->getResult()->isAllowed = true;
        }
    }
}
