<?php
declare(strict_types=1);

namespace MageOS\AdvancedWidget\Test\Unit\Controller\Adminhtml\Category\Widget;

use MageOS\AdvancedWidget\Controller\Adminhtml\Category\Widget\Tree;
use MageOS\AdvancedWidget\Controller\Adminhtml\Product\Widget\Chooser;
use PHPUnit\Framework\TestCase;

class TreeTest extends TestCase
{
    /**
     * Test the category tree is allowed to the same admins as the product grid
     */
    public function testUsesTheAclResourceOfTheProductGrid(): void
    {
        $this->assertSame(Chooser::ADMIN_RESOURCE, Tree::ADMIN_RESOURCE);
    }
}
