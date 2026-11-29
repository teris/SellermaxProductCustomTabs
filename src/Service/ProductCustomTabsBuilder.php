<?php declare(strict_types=1);

namespace SellermaxProductCustomTabs\Service;

use Shopware\Core\Content\Product\ProductEntity;
use Shopware\Core\Content\Product\SalesChannel\SalesChannelProductEntity;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\EqualsAnyFilter;
use SellermaxProductCustomTabs\Struct\ProductCustomTabsStruct;
use Shopware\Core\System\SalesChannel\SalesChannelContext;
use Shopware\Core\System\SystemConfig\SystemConfigService;

final class ProductCustomTabsBuilder
{
    public const EXTENSION_KEY = 'sellermaxProductCustomTabs';

    private const CONFIG_ENABLED_JSON = 'SellermaxProductCustomTabs.config.enabledFieldNamesJson';

    private const CONFIG_HIDE_EMPTY = 'SellermaxProductCustomTabs.config.hideEmptyTabs';

    private const CONFIG_TAB_MEASUREMENTS = 'SellermaxProductCustomTabs.config.tabMeasurementsEnabled';

    private const CONFIG_TAB_PROPERTIES = 'SellermaxProductCustomTabs.config.tabPropertiesEnabled';

    private const CONFIG_REVIEWS_LAYOUT = 'SellermaxProductCustomTabs.config.reviewsLayout';

    private const CONFIG_MEASUREMENTS_PROPERTIES_ORDER = 'SellermaxProductCustomTabs.config.measurementsPropertiesOrder';

    private const CONFIG_DISPLAY_MODE = 'SellermaxProductCustomTabs.config.displayMode';

    private const CONFIG_ANCHOR_LAYOUT = 'SellermaxProductCustomTabs.config.anchorLayout';

    private const CONFIG_ANCHOR_LAYOUT_LEGACY = 'SellermaxProductCustomTabs.config.anchorLayoutJson';

    private const CONFIG_LAYOUT_SNAPSHOT = 'SellermaxProductCustomTabs.config.layoutSnapshotJson';

    private const CONFIG_DOCUMENT_DOWNLOAD_JSON = 'SellermaxProductCustomTabs.config.documentDownloadFieldNamesJson';

    private const TWIG_MEASUREMENTS_TAB = '@SellermaxProductCustomTabs/storefront/component/sellermax-pcf/measurements-tab.html.twig';

    private const TWIG_PROPERTIES_TAB = '@SellermaxProductCustomTabs/storefront/component/sellermax-pcf/properties-tab.html.twig';

    public function __construct(
        private readonly SystemConfigService $systemConfig,
        private readonly LayoutConfigService $layoutConfig,
        private readonly EntityRepository $customFieldRepository,
        private readonly CustomFieldLabelResolver $labelResolver,
        private readonly EntityRepository $productRepository,
    ) {
    }

    public function resolveCustomFieldLabel(object $field, Context $context): string
    {
        return $this->labelResolver->resolveLabelFromField($field, $context);
    }

    public function enrichProduct(SalesChannelProductEntity $product, SalesChannelContext $context): void
    {
        $salesChannelId = $context->getSalesChannelId();
        // Die eigene Administrationsseite speichert bewusst global. Globale Werte haben daher
        // Vorrang vor eventuell noch vorhandenen Verkaufskanal-Werten aus der Standard-Konfiguration.
        $hideEmpty = (bool) $this->getPluginConfig(self::CONFIG_HIDE_EMPTY, $salesChannelId);
        $tabMeasurements = (bool) $this->getPluginConfig(self::CONFIG_TAB_MEASUREMENTS, $salesChannelId);
        $tabProperties = (bool) $this->getPluginConfig(self::CONFIG_TAB_PROPERTIES, $salesChannelId);
        $reviewsLayout = $this->normalizeReviewsLayout($this->getPluginConfig(self::CONFIG_REVIEWS_LAYOUT, $salesChannelId));
        $mpOrder = $this->normalizeMeasurementsPropertiesOrder($this->getPluginConfig(self::CONFIG_MEASUREMENTS_PROPERTIES_ORDER, $salesChannelId));
        $layoutSnapshot = $this->layoutConfig->load();
        if (!\in_array($layoutSnapshot['version'] ?? null, [2, 3], true)) {
            $layoutSnapshot = $this->decodeLayoutSnapshot($this->getPluginConfig(self::CONFIG_LAYOUT_SNAPSHOT, $salesChannelId));
        }
        $hasLayoutSnapshot = \in_array($layoutSnapshot['version'] ?? null, [1, 2, 3], true);
        $enabledNames = $hasLayoutSnapshot
            ? $this->normalizeEnabledFieldNames($layoutSnapshot['enabledFieldNames'] ?? [])
            : $this->getEnabledFieldNames($salesChannelId);
        $documentDownloadNames = ($layoutSnapshot['version'] ?? null) === 3
            ? $this->normalizeEnabledFieldNames($layoutSnapshot['documentDownloadFieldNames'] ?? [])
            : $this->getDocumentDownloadFieldNames($salesChannelId);
        $documentDownloadSet = array_fill_keys($documentDownloadNames, true);
        $anchorLayout = $hasLayoutSnapshot
            ? $this->normalizeAnchorLayout($layoutSnapshot['anchorLayout'] ?? [])
            : [];
        if (!$hasLayoutSnapshot) {
            $anchorLayout = $this->normalizeAnchorLayout($this->getPluginConfig(self::CONFIG_ANCHOR_LAYOUT, $salesChannelId));
        }
        if (!$hasLayoutSnapshot && $anchorLayout === []) {
            $anchorLayout = $this->normalizeAnchorLayout($this->getPluginConfig(self::CONFIG_ANCHOR_LAYOUT_LEGACY, $salesChannelId));
        }
        $configuredDisplayMode = $this->normalizeDisplayMode(
            $layoutSnapshot['displayMode'] ?? $this->getPluginConfig(self::CONFIG_DISPLAY_MODE, $salesChannelId)
        );
        if ($configuredDisplayMode === ProductCustomTabsStruct::DISPLAY_MODE_ANCHORS || $anchorLayout !== []) {
            // Ein vorhandenes Raster ist die verlässlichste Quelle. Version 1.3.2 konnte parallel
            // einen veralteten false-Wert in anchorModeEnabled speichern, der das Raster trotz
            // sichtbarer Anker-Auswahl wieder auf klassische Tabs zurückgesetzt hat.
            $displayMode = ProductCustomTabsStruct::DISPLAY_MODE_ANCHORS;
        } else {
            $displayMode = ProductCustomTabsStruct::DISPLAY_MODE_TABS;
        }

        $tabProperties = $tabProperties || $displayMode === ProductCustomTabsStruct::DISPLAY_MODE_ANCHORS;

        if (!$tabMeasurements && !$tabProperties && $enabledNames === []) {
            $product->addExtension(self::EXTENSION_KEY, new ProductCustomTabsStruct([], [], false, $reviewsLayout, $mpOrder, $displayMode, $anchorLayout));

            return;
        }

        $productId = $product->getId();
        $tabsAfterDescription = [];
        $hideInlineProperties = false;

        $measurementsTab = null;
        if ($tabMeasurements && (!$hideEmpty || $this->hasMeasurementsForDisplay($product))) {
            $measurementsTab = $this->createTwigTab(
                'sellermax-measurements',
                $productId,
                'system:measurements',
                'sellermax-product-custom-tabs.tabs.measurements',
                self::TWIG_MEASUREMENTS_TAB
            );
        }

        $propertiesTab = null;
        if ($tabProperties && (!$hideEmpty || $this->hasPropertiesForDisplay($product))) {
            $propertiesTab = $this->createTwigTab(
                'sellermax-properties',
                $productId,
                'system:properties',
                'sellermax-product-custom-tabs.tabs.properties',
                self::TWIG_PROPERTIES_TAB
            );
            $hideInlineProperties = true;
        }

        if ($mpOrder === ProductCustomTabsStruct::MEASUREMENTS_PROPERTIES_ORDER_PROPERTIES_FIRST) {
            foreach ([$propertiesTab, $measurementsTab] as $t) {
                if ($t !== null) {
                    $tabsAfterDescription[] = $t;
                }
            }
        } else {
            foreach ([$measurementsTab, $propertiesTab] as $t) {
                if ($t !== null) {
                    $tabsAfterDescription[] = $t;
                }
            }
        }

        $tabsAfterReview = [];
        if ($enabledNames !== []) {
            $customFields = $product->getTranslation('customFields');
            if (!\is_array($customFields)) {
                $customFields = [];
            }

            $this->mergeEnabledCustomFieldValuesFromProduct($product->getId(), $customFields, $enabledNames, $context);

            $labelMap = $this->loadLabelsForNames($enabledNames, $context->getContext());
            foreach ($enabledNames as $name) {
                $name = trim((string) $name);
                if ($name === '') {
                    continue;
                }
                $value = $customFields[$name] ?? null;
                $rendered = $this->stringifyCustomFieldValue($value);
                if ($hideEmpty && trim(strip_tags($rendered)) === '') {
                    continue;
                }
                $safeId = 'sellermax-cf-' . preg_replace('/[^a-zA-Z0-9_-]/', '-', $name) . '-' . $productId;
                $tabsAfterReview[] = [
                    'kind' => 'html',
                    'name' => $name,
                    'layoutKey' => 'custom:' . $name,
                    'tabId' => $safeId,
                    'tabHref' => '#' . $safeId . '-pane',
                    'tabContentId' => $safeId . '-pane',
                    'title' => $labelMap[$name] ?? $name,
                    'content' => $rendered,
                    'presentation' => isset($documentDownloadSet[$name]) ? 'document_download' : 'default',
                ];
            }
        }

        $tabs = new ProductCustomTabsStruct($tabsAfterDescription, $tabsAfterReview, $hideInlineProperties, $reviewsLayout, $mpOrder, $displayMode, $anchorLayout);
        $product->addExtension(self::EXTENSION_KEY, $tabs);
        if ($displayMode === ProductCustomTabsStruct::DISPLAY_MODE_ANCHORS) {
            // Integrations may replace the shared tab extension to add their own tabs.
            $product->addExtension('sellermaxProductCustomTabsAnchorLayout', clone $tabs);
        }
    }

    /**
     * @return list<array{columns: list<string|null>}>
     */
    private function normalizeAnchorLayout(mixed $raw): array
    {
        $decoded = $raw;
        if (\is_string($raw)) {
            if (trim($raw) === '') {
                return [];
            }
            $decoded = json_decode($raw, true);
        }
        if (!\is_array($decoded)) {
            return [];
        }

        $rows = [];
        $used = [];
        foreach (array_slice($decoded, 0, 20) as $row) {
            if (!\is_array($row) || !isset($row['columns']) || !\is_array($row['columns'])) {
                continue;
            }
            $columns = [];
            foreach (array_slice($row['columns'], 0, 3) as $key) {
                if ($key === null || $key === '') {
                    $columns[] = null;
                    continue;
                }
                if (!\is_string($key) || isset($used[$key])) {
                    $columns[] = null;
                    continue;
                }
                $columns[] = $key;
                $used[$key] = true;
            }
            if ($columns !== []) {
                $rows[] = ['columns' => $columns];
            }
        }

        return $rows;
    }

    private function normalizeDisplayMode(mixed $raw): string
    {
        if ($raw === ProductCustomTabsStruct::DISPLAY_MODE_ANCHORS) {
            return ProductCustomTabsStruct::DISPLAY_MODE_ANCHORS;
        }

        return ProductCustomTabsStruct::DISPLAY_MODE_TABS;
    }

    /**
     * @return list<string>
     */
    private function normalizeEnabledFieldNames(mixed $raw): array
    {
        if (!\is_array($raw)) {
            return [];
        }

        $names = [];
        foreach ($raw as $name) {
            if (\is_string($name) && trim($name) !== '') {
                $names[] = trim($name);
            }
        }

        return array_values(array_unique($names));
    }

    /**
     * @return array{displayMode?: mixed, anchorLayout?: mixed, enabledFieldNames?: mixed, documentDownloadFieldNames?: mixed}
     */
    private function decodeLayoutSnapshot(mixed $raw): array
    {
        if (\is_string($raw) && trim($raw) !== '') {
            $decoded = json_decode($raw, true);

            return \is_array($decoded) ? $decoded : [];
        }

        return \is_array($raw) ? $raw : [];
    }

    private function getPluginConfig(string $key, ?string $salesChannelId): mixed
    {
        $global = $this->systemConfig->get($key, null);
        if ($global !== null || $salesChannelId === null) {
            return $global;
        }

        return $this->systemConfig->get($key, $salesChannelId);
    }

    private function normalizeReviewsLayout(mixed $raw): string
    {
        $allowed = [
            ProductCustomTabsStruct::REVIEWS_LAYOUT_DEFAULT,
            ProductCustomTabsStruct::REVIEWS_LAYOUT_REVIEWS_FIRST,
            ProductCustomTabsStruct::REVIEWS_LAYOUT_AFTER_CF,
            ProductCustomTabsStruct::REVIEWS_LAYOUT_BELOW_DESCRIPTION,
        ];
        if (\is_string($raw) && \in_array($raw, $allowed, true)) {
            return $raw;
        }

        return ProductCustomTabsStruct::REVIEWS_LAYOUT_DEFAULT;
    }

    private function normalizeMeasurementsPropertiesOrder(mixed $raw): string
    {
        if ($raw === ProductCustomTabsStruct::MEASUREMENTS_PROPERTIES_ORDER_PROPERTIES_FIRST) {
            return ProductCustomTabsStruct::MEASUREMENTS_PROPERTIES_ORDER_PROPERTIES_FIRST;
        }

        return ProductCustomTabsStruct::MEASUREMENTS_PROPERTIES_ORDER_MEASUREMENTS_FIRST;
    }

    private function createTwigTab(string $prefix, string $productId, string $layoutKey, string $titleSnippet, string $template): array
    {
        $base = $prefix . '-' . $productId;

        return [
            'kind' => 'twig',
            'layoutKey' => $layoutKey,
            'tabId' => $base,
            'tabHref' => '#' . $base . '-pane',
            'tabContentId' => $base . '-pane',
            'titleSnippet' => $titleSnippet,
            'template' => $template,
        ];
    }

    private function hasMeasurementsForDisplay(SalesChannelProductEntity $product): bool
    {
        if (method_exists($product, 'getMeasurements')) {
            $m = $product->getMeasurements();
            if (\is_object($m) && method_exists($m, 'getType')) {
                foreach (['weight', 'length', 'width', 'height'] as $type) {
                    $u = $m->getType($type);
                    if (\is_object($u) && property_exists($u, 'value') && (float) $u->value > 0) {
                        return true;
                    }
                }
            }
        }

        return ($product->getWeight() ?? 0) > 0
            || ($product->getLength() ?? 0) > 0
            || ($product->getWidth() ?? 0) > 0
            || ($product->getHeight() ?? 0) > 0;
    }

    private function hasPropertiesForDisplay(SalesChannelProductEntity $product): bool
    {
        $sorted = $product->getSortedProperties();

        return $sorted !== null && $sorted->count() > 0;
    }

    /**
     * @return list<string>
     */
    public function getEnabledFieldNames(?string $salesChannelId): array
    {
        $snapshot = $this->layoutConfig->load();
        if (!\in_array($snapshot['version'] ?? null, [2, 3], true)) {
            $snapshot = $this->decodeLayoutSnapshot($this->getPluginConfig(self::CONFIG_LAYOUT_SNAPSHOT, $salesChannelId));
        }
        if (\in_array($snapshot['version'] ?? null, [1, 2, 3], true)) {
            return $this->normalizeEnabledFieldNames($snapshot['enabledFieldNames'] ?? []);
        }

        $raw = $this->getPluginConfig(self::CONFIG_ENABLED_JSON, $salesChannelId);
        if (!\is_string($raw) || $raw === '') {
            return [];
        }
        /** @var mixed $decoded */
        $decoded = json_decode($raw, true);
        if (!\is_array($decoded)) {
            return [];
        }
        $out = [];
        foreach ($decoded as $item) {
            if (\is_string($item) && trim($item) !== '') {
                $out[] = trim($item);
            }
        }

        return $out;
    }

    /**
     * @return list<string>
     */
    public function getDocumentDownloadFieldNames(?string $salesChannelId): array
    {
        $snapshot = $this->layoutConfig->load();
        if (!\in_array($snapshot['version'] ?? null, [2, 3], true)) {
            $snapshot = $this->decodeLayoutSnapshot($this->getPluginConfig(self::CONFIG_LAYOUT_SNAPSHOT, $salesChannelId));
        }
        if (($snapshot['version'] ?? null) === 3) {
            return $this->normalizeEnabledFieldNames($snapshot['documentDownloadFieldNames'] ?? []);
        }

        $raw = $this->getPluginConfig(self::CONFIG_DOCUMENT_DOWNLOAD_JSON, $salesChannelId);
        if (!\is_string($raw) || trim($raw) === '') {
            return [];
        }

        $decoded = json_decode($raw, true);

        return $this->normalizeEnabledFieldNames($decoded);
    }

    /**
     * @param list<string> $names
     *
     * @return array<string, string>
     */
    public function loadLabelsForNames(array $names, Context $context): array
    {
        if ($names === []) {
            return [];
        }
        $criteria = new Criteria();
        $criteria->addFilter(new EqualsAnyFilter('name', $names));
        $criteria->addAssociation('customFieldSet.relations');
        $criteria->setLimit(\count($names) + 5);
        $result = $this->customFieldRepository->search($criteria, $context);
        $map = [];
        foreach ($result->getEntities() as $field) {
            if (!$this->isProductCustomField($field)) {
                continue;
            }
            $n = $field->getName();
            $map[$n] = $this->labelResolver->resolveLabelFromField($field, $context);
        }

        return $map;
    }

    /**
     * Lädt fehlende Zusatzfeld-Werte aus der Produkt-Entität (ohne Sales-Channel-Filter),
     * damit Tabs auch erscheinen, wenn Felder nicht „Store API“-sichtbar sind.
     *
     * @param list<string> $enabledNames
     * @param array<string, mixed> $customFields
     */
    private function mergeEnabledCustomFieldValuesFromProduct(
        string $productId,
        array &$customFields,
        array $enabledNames,
        SalesChannelContext $salesChannelContext,
    ): void {
        if ($enabledNames === []) {
            return;
        }
        $needsMerge = false;
        foreach ($enabledNames as $name) {
            if (!\array_key_exists($name, $customFields) || $this->isEmptyTabSourceValue($customFields[$name])) {
                $needsMerge = true;
                break;
            }
        }
        if (!$needsMerge) {
            return;
        }

        $criteria = new Criteria([$productId]);
        $criteria->setTitle('sellermax-product-custom-tabs-merge');
        $criteria->addAssociation('translations');
        $criteria->setLimit(1);

        $full = $this->productRepository->search($criteria, Context::createDefaultContext())->first();
        if (!$full instanceof ProductEntity) {
            return;
        }

        $langId = $salesChannelContext->getLanguageId();
        $source = [];
        foreach ($full->getTranslations() ?? [] as $tr) {
            if ($tr->getLanguageId() !== $langId) {
                continue;
            }
            $cf = $tr->getCustomFields();
            if (\is_array($cf)) {
                $source = $cf;
                break;
            }
        }
        if ($source === []) {
            foreach ($full->getTranslations() ?? [] as $tr) {
                $cf = $tr->getCustomFields();
                if (\is_array($cf) && $cf !== []) {
                    $source = $cf;
                    break;
                }
            }
        }
        if ($source === []) {
            return;
        }

        foreach ($enabledNames as $name) {
            if (!\array_key_exists($name, $customFields) || $this->isEmptyTabSourceValue($customFields[$name])) {
                if (\array_key_exists($name, $source) && !$this->isEmptyTabSourceValue($source[$name])) {
                    $customFields[$name] = $source[$name];
                }
            }
        }
    }

    private function isEmptyTabSourceValue(mixed $value): bool
    {
        if ($value === null) {
            return true;
        }
        if (\is_string($value)) {
            return trim($value) === '';
        }
        if (\is_array($value)) {
            return $value === [];
        }

        return false;
    }

    public function isProductCustomField(object $field): bool
    {
        if (!method_exists($field, 'getCustomFieldSet')) {
            return false;
        }
        $set = $field->getCustomFieldSet();
        if ($set === null || !method_exists($set, 'getRelations')) {
            return false;
        }
        foreach ($set->getRelations() ?? [] as $rel) {
            if (method_exists($rel, 'getEntityName') && $rel->getEntityName() === 'product') {
                return true;
            }
        }

        return false;
    }

    private function stringifyCustomFieldValue(mixed $value): string
    {
        if ($value === null) {
            return '';
        }
        if (\is_string($value)) {
            return $value;
        }
        if (\is_scalar($value)) {
            return (string) $value;
        }
        if (\is_array($value)) {
            $enc = json_encode($value, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);

            return $enc;
        }

        return '';
    }
}
