<?php
declare(strict_types=1);

namespace MageOS\AdvancedWidget\Block\Widgets;

use InvalidArgumentException;
use MageOS\AdvancedWidget\Model\CacheTags;
use MageOS\AdvancedWidget\Model\FieldValue;
use MageOS\AdvancedWidget\Model\RepeatableValueEncoder;
use Magento\Framework\App\ObjectManager;
use Magento\Framework\DataObject;
use Magento\Framework\DataObject\IdentityInterface;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\UrlInterface;
use Magento\Store\Model\Store;
use Magento\Framework\View\Element\Template\Context;
use Magento\Widget\Block\BlockInterface;
use Magento\Widget\Helper\Conditions;

class AbstractColumns extends Template implements BlockInterface, IdentityInterface
{
    /**
     * @var FieldValue
     */
    protected FieldValue $fieldValue;

    /**
     * @var RepeatableValueEncoder
     */
    protected RepeatableValueEncoder $repeatableValueEncoder;

    /**
     * @var CacheTags
     */
    private CacheTags $cacheTags;

    /**
     * @var array<string, array{value: mixed, rows: array<string, array<string, mixed>>}> see getLinkedRows()
     */
    private array $rowsById = [];

    /**
     * Constructor
     *
     * @param Conditions $conditionsHelper not used any more; kept for widgets that call this constructor
     * @param Context $context
     * @param array<string,mixed> $data
     * @param FieldValue|null $fieldValue
     * @param RepeatableValueEncoder|null $repeatableValueEncoder
     * @param CacheTags|null $cacheTags
     */
    public function __construct(
        protected Conditions $conditionsHelper,
        Context $context,
        array $data = [],
        ?FieldValue $fieldValue = null,
        ?RepeatableValueEncoder $repeatableValueEncoder = null,
        ?CacheTags $cacheTags = null
    ) {
        parent::__construct($context, $data);
        if ($fieldValue === null) {
            /** @var FieldValue $fieldValue */
            $fieldValue = ObjectManager::getInstance()->get(FieldValue::class);
        }
        if ($repeatableValueEncoder === null) {
            /** @var RepeatableValueEncoder $repeatableValueEncoder */
            $repeatableValueEncoder = ObjectManager::getInstance()->get(RepeatableValueEncoder::class);
        }
        if ($cacheTags === null) {
            /** @var CacheTags $cacheTags */
            $cacheTags = ObjectManager::getInstance()->get(CacheTags::class);
        }
        $this->fieldValue = $fieldValue;
        $this->repeatableValueEncoder = $repeatableValueEncoder;
        $this->cacheTags = $cacheTags;
    }

    /**
     * The cache tags of the entities the view models of this module gave to the widgets of the page
     *
     * Magento asks for them after the page is rendered. Without a return type: a widget can have this method already.
     *
     * @return string[]
     */
    public function getIdentities()
    {
        return $this->cacheTags->getTags();
    }

    /**
     * Get repeatable field
     *
     * Rows of a repeatable parameter, each an array of `field => value`. String values are decoded (no escaping layers
     * left): escape them for the output context, or use getRowText() / getRowHtml(). A value that can't be decoded
     * gives no rows (logged) instead of breaking the page.
     *
     * @param string $name
     * @return list<array<string, mixed>>
     */
    public function getRepeatableField(string $name): array
    {
        $rows = $this->decodeRows($name);
        foreach ($rows as $index => $row) {
            foreach ($row as $key => $value) {
                if (is_string($value)) {
                    $rows[$index][$key] = $this->fieldValue->decode($value);
                }
            }
        }
        // a list in the order of the admin table (rows moved there keep their original index as key)
        return array_values($rows);
    }

    /**
     * The rows a `row` field links to
     *
     * @param string $source the repeatable parameter with the linked rows (the field's `source`)
     * @param mixed $ids the value of the field: row ids in order, e.g. "r3f9a1c2b5d,r77d0e41a02"
     * @return list<array<string, mixed>> rows as of getRepeatableField(), in the stored order, without deleted ones
     */
    public function getLinkedRows(string $source, mixed $ids): array
    {
        $value = $this->getData($source);
        if (!isset($this->rowsById[$source]) || $this->rowsById[$source]['value'] !== $value) {
            $this->rowsById[$source] = ['value' => $value, 'rows' => []];
            foreach ($this->getRepeatableField($source) as $row) {
                // rows last saved before rows had an id have none
                if (($row['_id'] ?? '') !== '') {
                    $this->rowsById[$source]['rows'][$row['_id']] = $row;
                }
            }
        }
        $rows = [];
        foreach (array_unique(array_map('trim', explode(',', is_scalar($ids) ? (string)$ids : ''))) as $id) {
            if (isset($this->rowsById[$source]['rows'][$id])) {
                $rows[] = $this->rowsById[$source]['rows'][$id];
            }
        }

        return $rows;
    }

    /**
     * Decode rows
     *
     * The rows stored in a parameter, values as stored (not decoded); a value that can't be decoded gives no rows
     * (logged) instead of breaking the page
     *
     * @param string $name
     * @return array<int|string, array<string, mixed>>
     */
    private function decodeRows(string $name): array
    {
        try {
            $rows = $this->repeatableValueEncoder->decode($this->getData($name));
        } catch (InvalidArgumentException $e) {
            $this->_logger->warning(
                sprintf('MageOS_AdvancedWidget: the rows of "%s" could not be decoded: %s', $name, $e->getMessage())
            );
            return [];
        }

        return array_filter($rows, 'is_array');
    }

    /**
     * A text parameter as the editor entered it (TextArea, text): escape it for the output context.
     *
     * @param string $field
     * @return string
     */
    public function getText(string $field): string
    {
        return $this->fieldValue->decode($this->getData($field));
    }

    /**
     * A text parameter escaped for HTML, with its line breaks as `<br />` (TextArea).
     *
     * @param string $field
     * @return string
     */
    public function getTextWithBreaks(string $field): string
    {
        return $this->fieldValue->textWithBreaks($this->getData($field));
    }

    /**
     * An HTML parameter (WYSIWYG) ready to print: decoded and sanitized against the allow-list of FieldValue.
     *
     * @param string $field
     * @param bool $sanitize false returns the decoded HTML without sanitizing (only for trusted content)
     * @return string
     */
    public function getHtml(string $field, bool $sanitize = true): string
    {
        return $this->fieldValue->html($this->getData($field), $sanitize, $this->getMediaUrl());
    }

    /**
     * A text value of a row from getRepeatableField(), escaped for HTML, with line breaks as `<br />`.
     *
     * @param array<string,mixed> $row
     * @param string $key
     * @return string
     */
    public function getRowText(array $row, string $key): string
    {
        return $this->fieldValue->textWithBreaks($row[$key] ?? '');
    }

    /**
     * An HTML value of a row from getRepeatableField() (wysiwyg row field), sanitized and ready to print.
     *
     * @param array<string,mixed> $row
     * @param string $key
     * @param bool $sanitize
     * @return string
     */
    public function getRowHtml(array $row, string $key, bool $sanitize = true): string
    {
        return $this->fieldValue->html($row[$key] ?? '', $sanitize, $this->getMediaUrl());
    }

    /**
     * The rows of getRepeatableField() as DataObjects
     *
     * @param string $name
     * @return DataObject[]
     */
    public function getRepeatableFieldAsObject(string $name): array
    {
        return array_map(static fn (array $row): DataObject => new DataObject($row), $this->getRepeatableField($name));
    }

    /**
     * The rows of the "conditions" (or "conditions_encoded") parameter, values as stored (the format of version 1.0)
     *
     * @return array<int|string, array<string, mixed>>
     */
    public function getConditions(): array
    {
        return $this->decodeRows($this->getData('conditions_encoded') ? 'conditions_encoded' : 'conditions');
    }

    /**
     * Get image url by path
     *
     * Full URL of an image value. Accepts every form an image field can hold: a media-relative path (`wysiwyg/a.jpg`),
     * a path with the media folder (`/media/wysiwyg/a.jpg`, `/pub/media/...`, as the media gallery inserts it), a
     * `{{media url="..."}}` directive, or an absolute / protocol-relative URL (returned as it is, e.g. a CDN). An empty
     * value gives an empty string.
     *
     * @param string $path
     * @return string
     * @throws NoSuchEntityException
     */
    public function getImageUrlByPath(string $path): string
    {
        $path = trim($this->fieldValue->decode($path));
        if ($path === '') {
            return '';
        }
        if (preg_match('/^\{\{media\s+url=(["\']?)([^"\'}]+)\1\s*\}\}$/i', $path, $directive)) {
            $path = trim($directive[2]);
        }
        if (preg_match('#^(?:[a-z][a-z0-9+.\-]*:)?//#i', $path)) {
            return $path;
        }
        $mediaUrl = $this->getMediaUrl();
        $normalized = '/' . ltrim($path, '/');
        // phpcs:ignore Magento2.Functions.DiscouragedFunction -- only the path of the store's own media URL
        $mediaPath = '/' . trim((string)parse_url($mediaUrl, PHP_URL_PATH), '/') . '/';
        foreach (array_unique([$mediaPath, '/pub/media/', '/media/']) as $prefix) {
            if ($prefix !== '//' && str_starts_with($normalized, $prefix)) {
                $normalized = substr($normalized, strlen($prefix) - 1);
                break;
            }
        }

        return rtrim($mediaUrl, '/') . '/' . ltrim($normalized, '/');
    }

    /**
     * Full URLs of the images of an `image` row field with `multiple`, in the stored order
     *
     * @param mixed $paths the value of the field: paths separated by commas
     * @return list<string>
     * @throws NoSuchEntityException
     */
    public function getImageUrls(mixed $paths): array
    {
        return array_values(array_filter(array_map(
            $this->getImageUrlByPath(...),
            explode(',', is_scalar($paths) ? (string)$paths : '')
        )));
    }

    /**
     * Full URL of the image stored in a parameter (see getImageUrlByPath()).
     *
     * @param string $imageField
     * @return string
     * @throws NoSuchEntityException
     */
    public function getImageUrl(string $imageField = 'image'): string
    {
        return $this->getImageUrlByPath((string)$this->getData($imageField));
    }

    /**
     * Media URL of the current store
     *
     * @return string
     * @throws NoSuchEntityException
     */
    public function getMediaUrl(): string
    {
        $store = $this->_storeManager->getStore();

        return $store instanceof Store ? $store->getBaseUrl(UrlInterface::URL_TYPE_MEDIA) : '';
    }

    /**
     * Get prepared url
     *
     * A link value ready for href: absolute URLs, protocol-relative URLs, `mailto:` and `tel:`, anchors (`#top`) and
     * query-only links are returned as they are; other schemes (`javascript:`) give an empty string, see the
     * `allowedSchemes` of FieldValue; a relative path (`about-us`, `/gear/bags.html?x=1#y`)
     * becomes a URL of the current store with the path kept exactly as typed (no trailing slash is added).
     *
     * @param mixed $urlLink
     * @return string
     */
    public function getPreparedUrl($urlLink): string
    {
        $url = $this->fieldValue->safeUrl($this->fieldValue->decode((string)$urlLink));
        if ($url === '' || preg_match('#^(?:[a-z][a-z0-9+.\-]*:|//|\#|\?)#i', $url)) {
            return $url;
        }
        $suffix = '';
        $position = strcspn($url, '?#');
        if ($position < strlen($url)) {
            $suffix = substr($url, $position);
            $url = substr($url, 0, $position);
        }

        return $this->_urlBuilder->getDirectUrl(ltrim($url, '/')) . $suffix;
    }

    /**
     * A description parameter ready to print: sanitized HTML as of getHtml(), `\EOL` markers as `<br />`
     *
     * @param string $descriptionField
     * @return string
     */
    public function getPreparedDescription(string $descriptionField = 'description'): string
    {
        return $this->fieldValue->html(
            str_replace('\EOL', '<br />', (string)$this->getData($descriptionField)),
            true,
            $this->getMediaUrl()
        );
    }
}
