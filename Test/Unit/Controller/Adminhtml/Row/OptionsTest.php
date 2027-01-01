<?php
declare(strict_types=1);

namespace MageOS\AdvancedWidget\Test\Unit\Controller\Adminhtml\Row;

use MageOS\AdvancedWidget\Controller\Adminhtml\Product\Widget\Chooser;
use MageOS\AdvancedWidget\Controller\Adminhtml\Row\Options;
use PHPUnit\Framework\TestCase;

class OptionsTest extends TestCase
{
    /**
     * Test the options are allowed to the same admins as the product grid
     */
    public function testUsesTheAclResourceOfTheProductGrid(): void
    {
        $this->assertSame(Chooser::ADMIN_RESOURCE, Options::ADMIN_RESOURCE);
    }
}
