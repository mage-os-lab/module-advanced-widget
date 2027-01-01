<?php
declare(strict_types=1);

namespace MageOS\AdvancedWidget\Model;

/**
 * Reads the value of a `link` row field: `<type>:<target>`, e.g. `category:12` or `url:https://example.com`, with
 * `blank:` in front for a link that opens in a new tab.
 */
class LinkParser
{
    public const TYPE_PAGE = 'page';
    public const TYPE_CATEGORY = 'category';
    public const TYPE_PRODUCT = 'product';
    public const TYPE_URL = 'url';

    private const NEW_TAB = 'blank:';

    /**
     * The parts of a link
     *
     * @param mixed $value
     * @return array{type: string, id: int, url: string, newTab: bool}|null null without a (complete) link; `id` is 0
     *     for the type "url", `url` is empty for the others
     */
    public function parse(mixed $value): ?array
    {
        $value = is_scalar($value) ? trim((string)$value) : '';
        $isNewTab = str_starts_with($value, self::NEW_TAB);
        if ($isNewTab) {
            $value = substr($value, strlen(self::NEW_TAB));
        }
        [$type, $target] = explode(':', $value, 2) + ['', ''];
        $target = trim($target);
        if ($type === self::TYPE_URL && $target !== '') {
            return ['type' => $type, 'id' => 0, 'url' => $target, 'newTab' => $isNewTab];
        }
        $isEntity = in_array($type, [self::TYPE_PAGE, self::TYPE_CATEGORY, self::TYPE_PRODUCT], true);

        return $isEntity && ctype_digit($target) && (int)$target > 0
            ? ['type' => $type, 'id' => (int)$target, 'url' => '', 'newTab' => $isNewTab]
            : null;
    }
}
