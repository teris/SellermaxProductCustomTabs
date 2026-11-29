<?php declare(strict_types=1);

namespace SellermaxProductCustomTabs\Controller;

use SellermaxProductCustomTabs\Service\ProductCustomTabsBuilder;
use SellermaxProductCustomTabs\Service\LayoutConfigService;
use SellermaxProductCustomTabs\Struct\ProductCustomTabsStruct;
use Shopware\Core\Defaults;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\EqualsFilter;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Sorting\FieldSorting;
use Shopware\Core\System\SystemConfig\SystemConfigService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route(defaults: ['_routeScope' => ['api']])]
class ProductCustomTabsAdminController extends AbstractController
{
    private const CONFIG_ENABLED_JSON = 'SellermaxProductCustomTabs.config.enabledFieldNamesJson';

    private const CONFIG_HIDE_EMPTY = 'SellermaxProductCustomTabs.config.hideEmptyTabs';

    private const CONFIG_TAB_MEASUREMENTS = 'SellermaxProductCustomTabs.config.tabMeasurementsEnabled';

    private const CONFIG_TAB_PROPERTIES = 'SellermaxProductCustomTabs.config.tabPropertiesEnabled';

    private const CONFIG_REVIEWS_LAYOUT = 'SellermaxProductCustomTabs.config.reviewsLayout';

    private const CONFIG_MP_ORDER = 'SellermaxProductCustomTabs.config.measurementsPropertiesOrder';

    private const CONFIG_DISPLAY_MODE = 'SellermaxProductCustomTabs.config.displayMode';

    private const CONFIG_ANCHOR_LAYOUT = 'SellermaxProductCustomTabs.config.anchorLayout';

    private const CONFIG_ANCHOR_LAYOUT_LEGACY = 'SellermaxProductCustomTabs.config.anchorLayoutJson';

    private const CONFIG_LAYOUT_SNAPSHOT = 'SellermaxProductCustomTabs.config.layoutSnapshotJson';

    private const CONFIG_DOCUMENT_DOWNLOAD_JSON = 'SellermaxProductCustomTabs.config.documentDownloadFieldNamesJson';

    public function __construct(
        private readonly EntityRepository $customFieldRepository,
        private readonly SystemConfigService $systemConfig,
        private readonly ProductCustomTabsBuilder $tabsBuilder,
        private readonly LayoutConfigService $layoutConfig,
        private readonly EntityRepository $salesChannelRepository,
    ) {
    }

    #[Route(
        path: '/api/_action/sellermax-product-custom-tabs/product-fields',
        name: 'api.action.sellermax-product-custom-tabs.product-fields',
        methods: ['GET']
    )]
    public function listProductFields(Context $context): JsonResponse
    {
        $criteria = new Criteria();
        $criteria->addAssociation('customFieldSet.relations');
        $criteria->addSorting(new FieldSorting('name', FieldSorting::ASCENDING));
        $criteria->setLimit(500);

        $result = $this->customFieldRepository->search($criteria, $context);
        $enabled = $this->tabsBuilder->getEnabledFieldNames(null);
        $enabledSet = array_fill_keys($enabled, true);

        $fields = [];
        foreach ($result->getEntities() as $field) {
            if (!$this->tabsBuilder->isProductCustomField($field)) {
                continue;
            }
            $name = $field->getName();
            $fields[] = [
                'name' => $name,
                'label' => $this->tabsBuilder->resolveCustomFieldLabel($field, $context),
                'active' => isset($enabledSet[$name]),
            ];
        }

        return new JsonResponse([
            'fields' => $fields,
            'enabledFieldNames' => $enabled,
            'reviewsEnabled' => $this->areStorefrontReviewsEnabled($context),
            'documentDownloadFieldNames' => $this->tabsBuilder->getDocumentDownloadFieldNames(null),
            'hideEmptyTabs' => (bool) $this->systemConfig->get(self::CONFIG_HIDE_EMPTY, null),
            'tabMeasurementsEnabled' => (bool) $this->systemConfig->get(self::CONFIG_TAB_MEASUREMENTS, null),
            'tabPropertiesEnabled' => (bool) $this->systemConfig->get(self::CONFIG_TAB_PROPERTIES, null),
            'reviewsLayout' => $this->normalizeReviewsLayout($this->systemConfig->get(self::CONFIG_REVIEWS_LAYOUT, null)),
            'measurementsPropertiesOrder' => $this->normalizeMpOrder($this->systemConfig->get(self::CONFIG_MP_ORDER, null)),
            'displayMode' => $this->resolveDisplayMode(),
            'anchorLayout' => $this->loadAnchorLayout(),
        ], Response::HTTP_OK);
    }

    #[Route(
        path: '/api/_action/sellermax-product-custom-tabs/config',
        name: 'api.action.sellermax-product-custom-tabs.config',
        methods: ['POST']
    )]
    public function saveConfig(Request $request, Context $context): JsonResponse
    {
        $payload = json_decode($request->getContent(), true);
        if (!\is_array($payload)) {
            return new JsonResponse(['success' => false, 'message' => 'Ungültiger JSON-Body.'], Response::HTTP_BAD_REQUEST);
        }

        $names = $payload['enabledFieldNames'] ?? null;
        if (!\is_array($names)) {
            return new JsonResponse(['success' => false, 'message' => 'enabledFieldNames (Array) erforderlich.'], Response::HTTP_BAD_REQUEST);
        }

        $allowed = $this->allowedProductFieldNames($context);
        $clean = [];
        foreach ($names as $n) {
            if (!\is_string($n)) {
                continue;
            }
            $n = trim($n);
            if ($n === '' || !\in_array($n, $allowed, true)) {
                continue;
            }
            $clean[] = $n;
        }

        $this->systemConfig->set(self::CONFIG_ENABLED_JSON, json_encode($clean, JSON_THROW_ON_ERROR), null);

        $documentDownloadNames = [];
        $requestedDocumentDownloadNames = $payload['documentDownloadFieldNames'] ?? [];
        if (\is_array($requestedDocumentDownloadNames)) {
            foreach ($requestedDocumentDownloadNames as $name) {
                if (\is_string($name) && \in_array($name, $clean, true) && !\in_array($name, $documentDownloadNames, true)) {
                    $documentDownloadNames[] = $name;
                }
            }
        }
        $this->systemConfig->set(
            self::CONFIG_DOCUMENT_DOWNLOAD_JSON,
            json_encode($documentDownloadNames, JSON_THROW_ON_ERROR),
            null
        );

        if (\array_key_exists('hideEmptyTabs', $payload)) {
            $this->systemConfig->set(self::CONFIG_HIDE_EMPTY, filter_var($payload['hideEmptyTabs'], FILTER_VALIDATE_BOOLEAN), null);
        }

        if (\array_key_exists('tabMeasurementsEnabled', $payload)) {
            $this->systemConfig->set(self::CONFIG_TAB_MEASUREMENTS, filter_var($payload['tabMeasurementsEnabled'], FILTER_VALIDATE_BOOLEAN), null);
        }

        if (\array_key_exists('tabPropertiesEnabled', $payload)) {
            $this->systemConfig->set(self::CONFIG_TAB_PROPERTIES, filter_var($payload['tabPropertiesEnabled'], FILTER_VALIDATE_BOOLEAN), null);
        }

        if (\array_key_exists('reviewsLayout', $payload)) {
            $this->systemConfig->set(self::CONFIG_REVIEWS_LAYOUT, $this->normalizeReviewsLayout($payload['reviewsLayout']), null);
        }

        if (\array_key_exists('measurementsPropertiesOrder', $payload)) {
            $this->systemConfig->set(self::CONFIG_MP_ORDER, $this->normalizeMpOrder($payload['measurementsPropertiesOrder']), null);
        }

        if (\array_key_exists('displayMode', $payload)) {
            $displayMode = $this->normalizeDisplayMode($payload['displayMode']);
            $this->systemConfig->set(self::CONFIG_DISPLAY_MODE, $displayMode, null);
        } else {
            $displayMode = $this->resolveDisplayMode();
        }

        if (\array_key_exists('anchorLayout', $payload)) {
            $allowedLayoutKeys = ['description', 'reviews', 'system:measurements', 'system:properties'];
            foreach ($clean as $name) {
                $allowedLayoutKeys[] = 'custom:' . $name;
            }
            $anchorLayout = $displayMode === ProductCustomTabsStruct::DISPLAY_MODE_ANCHORS
                ? $this->sanitizeAnchorLayout($payload['anchorLayout'], $allowedLayoutKeys)
                : [];
            // Ab 1.4.0 nativ speichern. Der alte JSON-Key bleibt für Downgrades und
            // bereits installierte Versionen synchron erhalten.
            $this->systemConfig->set(self::CONFIG_ANCHOR_LAYOUT, $anchorLayout, null);
            $this->systemConfig->set(self::CONFIG_ANCHOR_LAYOUT_LEGACY, json_encode($anchorLayout, JSON_THROW_ON_ERROR), null);
        }

        $effectiveAnchorLayout = $anchorLayout ?? $this->loadAnchorLayout();
        $layoutSnapshot = [
            'version' => 3,
            'displayMode' => $displayMode,
            'anchorLayout' => $effectiveAnchorLayout,
            'enabledFieldNames' => $clean,
            'documentDownloadFieldNames' => $documentDownloadNames,
        ];
        $this->systemConfig->set(
            self::CONFIG_LAYOUT_SNAPSHOT,
            json_encode($layoutSnapshot, JSON_THROW_ON_ERROR),
            null
        );
        $this->layoutConfig->save($layoutSnapshot);

        return new JsonResponse([
            'success' => true,
            'enabledFieldNames' => $clean,
            'documentDownloadFieldNames' => $documentDownloadNames,
            'displayMode' => $displayMode,
            'anchorLayout' => $effectiveAnchorLayout,
            'savedLayoutRows' => \count($effectiveAnchorLayout),
        ], Response::HTTP_OK);
    }

    private function areStorefrontReviewsEnabled(Context $context): bool
    {
        $criteria = new Criteria();
        $criteria->addFilter(new EqualsFilter('typeId', Defaults::SALES_CHANNEL_TYPE_STOREFRONT));
        $criteria->addFilter(new EqualsFilter('active', true));
        $ids = $this->salesChannelRepository->searchIds($criteria, $context)->getIds();

        foreach ($ids as $id) {
            if ($this->systemConfig->get('core.listing.showReview', $id)) {
                return true;
            }
        }

        return $ids === [] && (bool) $this->systemConfig->get('core.listing.showReview');
    }

    /**
     * @return list<string>
     */
    private function allowedProductFieldNames(Context $context): array
    {
        $criteria = new Criteria();
        $criteria->addAssociation('customFieldSet.relations');
        $criteria->setLimit(500);
        $result = $this->customFieldRepository->search($criteria, $context);
        $out = [];
        foreach ($result->getEntities() as $field) {
            if ($this->tabsBuilder->isProductCustomField($field)) {
                $out[] = $field->getName();
            }
        }

        return $out;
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

    private function normalizeMpOrder(mixed $raw): string
    {
        if ($raw === ProductCustomTabsStruct::MEASUREMENTS_PROPERTIES_ORDER_PROPERTIES_FIRST) {
            return ProductCustomTabsStruct::MEASUREMENTS_PROPERTIES_ORDER_PROPERTIES_FIRST;
        }

        return ProductCustomTabsStruct::MEASUREMENTS_PROPERTIES_ORDER_MEASUREMENTS_FIRST;
    }

    private function normalizeDisplayMode(mixed $raw): string
    {
        if ($raw === ProductCustomTabsStruct::DISPLAY_MODE_ANCHORS) {
            return ProductCustomTabsStruct::DISPLAY_MODE_ANCHORS;
        }

        return ProductCustomTabsStruct::DISPLAY_MODE_TABS;
    }

    private function resolveDisplayMode(): string
    {
        $configured = $this->normalizeDisplayMode($this->systemConfig->get(self::CONFIG_DISPLAY_MODE, null));
        if ($configured === ProductCustomTabsStruct::DISPLAY_MODE_ANCHORS) {
            return ProductCustomTabsStruct::DISPLAY_MODE_ANCHORS;
        }

        $layout = $this->loadAnchorLayout();
        if ($layout !== []) {
            return ProductCustomTabsStruct::DISPLAY_MODE_ANCHORS;
        }

        return ProductCustomTabsStruct::DISPLAY_MODE_TABS;
    }

    /**
     * @return list<array{columns: list<string|null>}>
     */
    private function decodeAnchorLayout(mixed $raw): array
    {
        if (\is_array($raw)) {
            return $raw;
        }
        if (\is_string($raw) && trim($raw) !== '') {
            $decoded = json_decode($raw, true);

            return \is_array($decoded) ? $decoded : [];
        }

        return [];
    }

    /**
     * @return list<array{columns: list<string|null>}>
     */
    private function loadAnchorLayout(): array
    {
        $snapshot = $this->layoutConfig->load();
        if (!\in_array($snapshot['version'] ?? null, [2, 3], true)) {
            $snapshot = $this->decodeLayoutSnapshot($this->systemConfig->get(self::CONFIG_LAYOUT_SNAPSHOT, null));
        }
        if (\in_array($snapshot['version'] ?? null, [1, 2, 3], true)) {
            return $this->decodeAnchorLayout($snapshot['anchorLayout'] ?? []);
        }

        $layout = $this->decodeAnchorLayout($this->systemConfig->get(self::CONFIG_ANCHOR_LAYOUT, null));
        if ($layout !== []) {
            return $layout;
        }

        return $this->decodeAnchorLayout($this->systemConfig->get(self::CONFIG_ANCHOR_LAYOUT_LEGACY, null));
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

    /**
     * @param list<string> $allowedKeys
     *
     * @return list<array{columns: list<string|null>}>
     */
    private function sanitizeAnchorLayout(mixed $raw, array $allowedKeys): array
    {
        if (!\is_array($raw)) {
            return [];
        }

        $rows = [];
        $used = [];
        foreach (array_slice($raw, 0, 20) as $row) {
            if (!\is_array($row) || !isset($row['columns']) || !\is_array($row['columns'])) {
                continue;
            }
            $columns = [];
            foreach (array_slice($row['columns'], 0, 3) as $key) {
                if (!\is_string($key) || !\in_array($key, $allowedKeys, true) || isset($used[$key])) {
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
}
