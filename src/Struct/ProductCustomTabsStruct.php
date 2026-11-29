<?php declare(strict_types=1);

namespace SellermaxProductCustomTabs\Struct;

use Shopware\Core\Framework\Struct\Struct;

/**
 * @phpstan-type Tab array{
 *     tabId: string,
 *     tabHref: string,
 *     tabContentId: string,
 *     layoutKey: string,
 *     kind: 'html'|'twig',
 *     presentation?: 'default'|'document_download',
 *     content?: string,
 *     template?: string,
 *     title?: string,
 *     titleSnippet?: string
 * }
 */
final class ProductCustomTabsStruct extends Struct
{
    public const DISPLAY_MODE_TABS = 'tabs';

    public const DISPLAY_MODE_ANCHORS = 'anchors';

    public const REVIEWS_LAYOUT_DEFAULT = 'default';

    public const REVIEWS_LAYOUT_REVIEWS_FIRST = 'reviews_first';

    public const REVIEWS_LAYOUT_AFTER_CF = 'reviews_after_custom_fields';

    public const REVIEWS_LAYOUT_BELOW_DESCRIPTION = 'reviews_below_description';

    public const MEASUREMENTS_PROPERTIES_ORDER_MEASUREMENTS_FIRST = 'measurements_first';

    public const MEASUREMENTS_PROPERTIES_ORDER_PROPERTIES_FIRST = 'properties_first';

    /**
     * @param list<Tab> $tabsAfterDescription
     * @param list<Tab> $tabsAfterReview
     * @param list<array{columns: list<string|null>}> $anchorLayout
     */
    public function __construct(
        protected array $tabsAfterDescription = [],
        protected array $tabsAfterReview = [],
        protected bool $hideInlineProperties = false,
        protected string $reviewsLayout = self::REVIEWS_LAYOUT_DEFAULT,
        protected string $measurementsPropertiesOrder = self::MEASUREMENTS_PROPERTIES_ORDER_MEASUREMENTS_FIRST,
        protected string $displayMode = self::DISPLAY_MODE_TABS,
        protected array $anchorLayout = [],
    ) {
    }

    public function shouldHideInlineProperties(): bool
    {
        return $this->hideInlineProperties;
    }

    public function getHideInlineProperties(): bool
    {
        return $this->hideInlineProperties;
    }

    /**
     * @return list<Tab>
     */
    public function getTabsAfterDescription(): array
    {
        return $this->tabsAfterDescription;
    }

    /**
     * @return list<Tab>
     */
    public function getTabsAfterReview(): array
    {
        return $this->tabsAfterReview;
    }

    public function getReviewsLayout(): string
    {
        return $this->reviewsLayout;
    }

    public function getMeasurementsPropertiesOrder(): string
    {
        return $this->measurementsPropertiesOrder;
    }

    public function getDisplayMode(): string
    {
        return $this->displayMode;
    }

    /**
     * @return list<array{columns: list<string|null>}>
     */
    public function getAnchorLayout(): array
    {
        return $this->anchorLayout;
    }

    /**
     * @param list<array<string, mixed>> $items
     *
     * @return list<array<string, mixed>>
     */
    public function normalizeAnchorItems(array $items): array
    {
        $byKey = [];
        $downloadsKey = 'custom:sellermax_product_downloads_data';
        $downloads = null;

        foreach ($items as $item) {
            $id = $item['tabContentId'] ?? '';
            if (!\is_string($id) || $id === '') {
                continue;
            }
            if (str_starts_with($id, 'sellermax-product-downloads-tab-')) {
                $item['layoutKey'] = $downloadsKey;
                $downloads = $item;
            }
            $byKey[($item['layoutKey'] ?? '') ?: $id] = $item;
        }

        if ($downloads !== null) {
            $byKey[$downloadsKey] = $downloads;
        }

        return array_values($byKey);
    }

    public function isAnchorLayoutKeyAssigned(?string $layoutKey): bool
    {
        if ($layoutKey === null || $layoutKey === '') {
            return false;
        }

        foreach ($this->anchorLayout as $row) {
            foreach ($row['columns'] ?? [] as $columnKey) {
                if ($columnKey === $layoutKey) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * @return list<Tab>
     *
     * @deprecated Verwende getTabsAfterDescription() und getTabsAfterReview().
     */
    public function getTabs(): array
    {
        return array_merge($this->tabsAfterDescription, $this->tabsAfterReview);
    }
}
