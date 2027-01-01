<?php
declare(strict_types=1);

namespace MageOS\AdvancedWidget\Model;

use InvalidArgumentException;
use MageOS\AdvancedWidget\Api\DependentOptionSourceInterface;
use Magento\Framework\Encryption\EncryptorInterface;
use Magento\Framework\ObjectManagerInterface;
use Magento\Framework\Option\ArrayPool;

/**
 * The options of select row fields: the `options` or the `source_model` of the field's definition.
 *
 * Options are a `value => label` map; a group of options is such a map, by the label of the group.
 */
class FieldOptions
{
    private const TOKEN_PREFIX = 'mageos_row_field_source|';

    /**
     * @var array<string, array<int|string, mixed>> by source model and value of the other field
     */
    private array $dependentOptions = [];

    /**
     * Constructor
     *
     * @param ArrayPool $sourceModelPool
     * @param ObjectManagerInterface $objectManager
     * @param EncryptorInterface $encryptor
     */
    public function __construct(
        private readonly ArrayPool $sourceModelPool,
        private readonly ObjectManagerInterface $objectManager,
        private readonly EncryptorInterface $encryptor
    ) {
    }

    /**
     * Whether the options of a field depend on another field of the row
     *
     * @param array<string,mixed> $field the field's definition
     * @return bool
     */
    public function isDependent(array $field): bool
    {
        return !empty($field['depends_on']) && !empty($field['source_model']);
    }

    /**
     * The options of a field that doesn't depend on another one
     *
     * @param array<string,mixed> $field the field's definition
     * @return array<int|string, mixed>
     */
    public function getOptions(array $field): array
    {
        if (empty($field['source_model'])) {
            return (array)($field['options'] ?? []);
        }

        return $this->toMap($this->sourceModelPool->get((string)$field['source_model'])->toOptionArray());
    }

    /**
     * The options of a field that depends on another one
     *
     * @param string $sourceModel class that implements DependentOptionSourceInterface
     * @param string $parentValue the value of the other field
     * @return array<int|string, mixed>
     */
    public function getDependentOptions(string $sourceModel, string $parentValue): array
    {
        if ($parentValue === '') {
            return [];
        }

        return $this->dependentOptions[$sourceModel . '|' . $parentValue]
            ??= $this->toMap($this->getDependentSource($sourceModel)->getOptions($parentValue));
    }

    /**
     * Options as a list for the admin scripts (js/field/field-options.js), without the empty one
     *
     * @param array<int|string,mixed> $options
     * @return list<array{id: string, name: string, detail: string}> detail: the label of the group
     */
    public function toList(array $options): array
    {
        $list = [];
        foreach ($options as $value => $label) {
            $isGroup = is_array($label);
            foreach ($isGroup ? $label : [$value => $label] as $optionValue => $optionLabel) {
                if ((string)$optionValue !== '') {
                    $list[] = [
                        'id' => (string)$optionValue,
                        'name' => $this->translate($optionLabel),
                        'detail' => $isGroup ? $this->translate($value) : '',
                    ];
                }
            }
        }

        return $list;
    }

    /**
     * The source model of a field for the browser, which sends it back to load the options (decodeSource())
     *
     * Encrypted, so a request can only name a source model that a widget declares.
     *
     * @param string $sourceModel
     * @return string
     */
    public function encodeSource(string $sourceModel): string
    {
        // a wrong class fails here, when the form is opened
        $this->getDependentSource($sourceModel);

        return $this->encryptor->encrypt(self::TOKEN_PREFIX . $sourceModel);
    }

    /**
     * The source model of encodeSource()
     *
     * @param string $token
     * @return string
     * @throws InvalidArgumentException when the token wasn't made by encodeSource()
     */
    public function decodeSource(string $token): string
    {
        try {
            $source = $this->encryptor->decrypt($token);
        } catch (\Throwable $e) {
            throw new InvalidArgumentException('Invalid source of options.', 0, $e);
        }
        if (!str_starts_with($source, self::TOKEN_PREFIX)) {
            throw new InvalidArgumentException('Invalid source of options.');
        }

        return substr($source, strlen(self::TOKEN_PREFIX));
    }

    /**
     * Dependent source
     *
     * @param string $sourceModel
     * @return DependentOptionSourceInterface
     */
    private function getDependentSource(string $sourceModel): DependentOptionSourceInterface
    {
        $source = is_subclass_of($sourceModel, DependentOptionSourceInterface::class)
            ? $this->objectManager->get($sourceModel)
            : null;
        if (!$source instanceof DependentOptionSourceInterface) {
            throw new InvalidArgumentException(
                $sourceModel . ' must implement ' . DependentOptionSourceInterface::class . ' (field with depends_on).'
            );
        }

        return $source;
    }

    /**
     * The options of a source model as a map
     *
     * @param array<int|string,array<string,mixed>> $options
     * @return array<int|string, mixed>
     */
    private function toMap(array $options): array
    {
        $map = [];
        foreach ($options as $option) {
            if (is_array($option['value'])) {
                // groups with the same label (stores of two websites) become one
                $label = (string)$option['label'];
                $map[$label] = (is_array($map[$label] ?? null) ? $map[$label] : [])
                    + array_column($option['value'], 'label', 'value');
            } else {
                $map[(string)$option['value']] = $option['label'];
            }
        }

        return $map;
    }

    /**
     * Translate
     *
     * @param mixed $label
     * @return string
     */
    private function translate(mixed $label): string
    {
        $label = trim((string)$label);

        // phpcs:ignore Magento2.Translation.ConstantUsage -- the label is declared by the widget or its source model
        return $label === '' ? '' : (string)__($label);
    }
}
