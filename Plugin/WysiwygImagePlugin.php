<?php
declare(strict_types=1);

namespace MageOS\AdvancedWidget\Plugin;

use MageOS\AdvancedWidget\Model\WidgetFieldRequest;
use Magento\Cms\Block\Adminhtml\Wysiwyg\Images\Content as WysiwygImageContent;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Serialize\Serializer\Json;

/**
 * Sends the media gallery "insert" of the widget fields to this module's controller.
 *
 * Only media galleries opened from a widget field carry the `widget` request parameter
 * (see WidgetFieldRequest); every other editor keeps Magento's own insert.
 *
 * The URL is set in the gallery configuration and not in `getOnInsertUrl()`: an `around` plugin of another module
 * that doesn't call `$proceed()` would skip this one, and `sortOrder` can't move it before a plugin without one.
 */
class WysiwygImagePlugin
{
    /**
     * Constructor
     *
     * @param RequestInterface $request
     * @param Json $json
     */
    public function __construct(
        protected RequestInterface $request,
        protected Json $json
    ) {
    }

    /**
     * Sends images chosen for a widget field to this module's insert action
     *
     * @param WysiwygImageContent $subject
     * @param string $result the gallery configuration (JSON)
     * @return string
     */
    public function afterGetFilebrowserSetupObject(WysiwygImageContent $subject, $result): string
    {
        $result = (string)$result;
        if (!WidgetFieldRequest::isWidgetFieldRequest($this->request)) {
            return $result;
        }
        $setup = $this->json->unserialize($result);
        if (!is_array($setup)) {
            return $result;
        }
        $setup['onInsertUrl'] = $subject->getUrl(
            'advanced_widget/image/chooser',
            [WidgetFieldRequest::PARAM => WidgetFieldRequest::VALUE]
        );

        return (string)$this->json->serialize($setup);
    }
}
