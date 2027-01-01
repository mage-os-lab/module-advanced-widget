<?php
declare(strict_types=1);

namespace MageOS\AdvancedWidget\Test\Integration;

use InvalidArgumentException;
use MageOS\AdvancedWidget\Model\FieldOptions;
use MageOS\AdvancedWidget\Model\Source\ProductAttributes;
use MageOS\AdvancedWidget\Model\Source\ProductAttributeValues;
use MageOS\AdvancedWidget\Test\Integration\Fixture\DependentOptions;
use MageOS\AdvancedWidget\Test\Integration\Fixture\GroupedOptions;
use Magento\Framework\Encryption\EncryptorInterface;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The options of select row fields, with the real source models and encryption
 */
class FieldOptionsTest extends TestCase
{
    /**
     * Test a source model sent to the browser is read back, and its options
     */
    public function testDependentOptions(): void
    {
        $options = $this->fieldOptions();
        $token = $options->encodeSource(DependentOptions::class);

        $this->assertStringNotContainsString('DependentOptions', $token);
        $source = $options->decodeSource($token);
        $this->assertSame([
            ['id' => 'a1', 'name' => 'One of a', 'detail' => ''],
            ['id' => 'a2', 'name' => 'Two of a', 'detail' => 'Group'],
        ], $options->toList($options->getDependentOptions($source, 'a')));
        $this->assertSame([], $options->getDependentOptions($source, ''));
    }

    /**
     * Test a request can't name a class, or use something else that was encrypted with the key of the shop
     *
     * @param string $token
     * @dataProvider invalidTokens
     */
    #[DataProvider('invalidTokens')]
    public function testOnlyATokenOfTheModuleIsAccepted(string $token): void
    {
        if ($token === 'encrypted') {
            $token = Bootstrap::getObjectManager()->get(EncryptorInterface::class)->encrypt(DependentOptions::class);
        }
        $this->expectException(InvalidArgumentException::class);
        $this->fieldOptions()->decodeSource($token);
    }

    /**
     * Invalid tokens
     *
     * @return array<string, array{string}>
     */
    public static function invalidTokens(): array
    {
        return [
            'empty' => [''],
            'class name' => [DependentOptions::class],
            'garbage' => ['0:3:' . base64_encode('garbage')],
            'old cipher' => ['0:2:abcdefghijklmnopqrstuvwxyz012345:' . base64_encode(str_repeat('x', 32))],
            'encrypted for something else' => ['encrypted'],
        ];
    }

    /**
     * Test a source model without the interface is refused when the form is opened
     */
    public function testASourceModelWithoutTheInterfaceIsRefused(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->fieldOptions()->encodeSource(GroupedOptions::class);
    }

    /**
     * Test the attributes of the shop and their values
     */
    public function testProductAttributesAndTheirValues(): void
    {
        $objectManager = Bootstrap::getObjectManager();
        $codes = array_column($objectManager->get(ProductAttributes::class)->toOptionArray(), 'label', 'value');
        $values = $objectManager->get(ProductAttributeValues::class);

        $this->assertSame('Color (color)', $codes['color'] ?? null);
        $this->assertArrayNotHasKey('tax_class_id', $codes, 'an attribute of Magento itself');
        $this->assertArrayNotHasKey('name', $codes);
        $this->assertSame([], $values->getOptions('mageos_missing'));
        $this->assertSame([], $values->getOptions('name'), 'a text attribute has no values');
        $this->assertContains('Enabled', array_map(
            static fn (array $option): string => (string)$option['label'],
            $values->getOptions('status')
        ));
    }

    /**
     * Field options
     */
    private function fieldOptions(): FieldOptions
    {
        return Bootstrap::getObjectManager()->get(FieldOptions::class);
    }

    /**
     * Test groups with the same label, like the store views of two websites, are one group with all options
     */
    public function testGroupsWithTheSameLabel(): void
    {
        $source = new class implements \Magento\Framework\Data\OptionSourceInterface {
            /**
             * @inheritDoc
             */
            public function toOptionArray(): array
            {
                return [
                    ['label' => 'Main', 'value' => [['value' => '1', 'label' => 'One']]],
                    ['label' => 'Main', 'value' => [['value' => '2', 'label' => 'Two']]],
                ];
            }
        };
        Bootstrap::getObjectManager()->addSharedInstance($source, $source::class);

        $this->assertSame(
            ['Main' => ['1' => 'One', '2' => 'Two']],
            $this->fieldOptions()->getOptions(['source_model' => $source::class])
        );
    }
}
