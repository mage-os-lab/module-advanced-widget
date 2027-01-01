<?php
declare(strict_types=1);

namespace MageOS\AdvancedWidget\Test\Unit\Controller\Adminhtml\Product\Widget;

use MageOS\AdvancedWidget\Controller\Adminhtml\Product\Widget\Chooser;
use PHPUnit\Framework\TestCase;

class ChooserTest extends TestCase
{
    /**
     * Test uses the acl resource of Magento's widget product chooser
     *
     * The product picker must be allowed to the same admins as Magento's own widget product chooser; a resource that is
     * not declared in any acl.xml is only granted to full-access admins.
     */
    public function testUsesTheAclResourceOfMagentosWidgetProductChooser(): void
    {
        $this->assertSame(
            \Magento\Catalog\Controller\Adminhtml\Product\Widget\Chooser::ADMIN_RESOURCE,
            Chooser::ADMIN_RESOURCE
        );
    }
}
