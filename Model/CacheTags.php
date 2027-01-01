<?php
declare(strict_types=1);

namespace MageOS\AdvancedWidget\Model;

use Magento\Framework\ObjectManager\ResetAfterRequestInterface;

/**
 * The cache tags of the products, categories and pages the widgets of the current page were built from.
 *
 * The view models add them when a template asks for an entity, and Block\Widgets\AbstractColumns gives them to
 * Magento, so a cached page is refreshed when one of them changes. An entity that is disabled or doesn't exist is added
 * too: the page changes when it is enabled.
 */
class CacheTags implements ResetAfterRequestInterface
{
    /**
     * @var array<string, string>
     */
    private array $tags = [];

    /**
     * Adds the tag of an entity
     *
     * @param string $prefix the CACHE_TAG of the entity's model
     * @param int $id
     * @return void
     */
    public function add(string $prefix, int $id): void
    {
        $tag = $prefix . '_' . $id;
        $this->tags[$tag] = $tag;
    }

    /**
     * The tags added so far
     *
     * @return list<string>
     */
    public function getTags(): array
    {
        return array_values($this->tags);
    }

    /**
     * @inheritDoc
     */
    public function _resetState(): void
    {
        $this->tags = [];
    }
}
