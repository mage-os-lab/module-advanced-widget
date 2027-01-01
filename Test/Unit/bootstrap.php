<?php
declare(strict_types=1);

/**
 * For the unit tests on their own (phpunit.xml.dist): creates the factories Magento generates, like the bootstrap of
 * Magento's unit tests does in a store.
 */

use Magento\Framework\Code\Generator\Io;
use Magento\Framework\Filesystem\Driver\File;
use Magento\Framework\TestFramework\Unit\Autoloader\FactoryGenerator;
use Magento\Framework\TestFramework\Unit\Autoloader\GeneratedClassesAutoloader;

$vendor = dirname(__DIR__, 2) . '/vendor';
require $vendor . '/autoload.php';

$factories = new GeneratedClassesAutoloader(
    [new FactoryGenerator()],
    new Io(new File(), $vendor . '/generated-test-classes')
);
spl_autoload_register(static function (string $class) use ($factories): void {
    $factories->load($class);
});
