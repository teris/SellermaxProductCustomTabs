<?php declare(strict_types=1);

namespace SellermaxProductCustomTabs\Subscriber;

use SellermaxProductCustomTabs\Service\ProductCustomTabsBuilder;
use Shopware\Core\Content\Cms\CmsPageEntity;
use Shopware\Core\Content\Cms\Events\CmsPageLoadedEvent;
use Shopware\Core\Content\Product\SalesChannel\SalesChannelProductEntity;
use Shopware\Storefront\Page\Product\ProductPage;
use Shopware\Storefront\Page\Product\ProductPageLoadedEvent;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

final class ProductCustomTabsSubscriber implements EventSubscriberInterface
{
    public function __construct(
        private readonly ProductCustomTabsBuilder $builder,
    ) {
    }

    public static function getSubscribedEvents(): array
    {
        return [
            ProductPageLoadedEvent::class => 'onProductPageLoaded',
            // Spät ausführen, damit CMS-Slots bereits Produktdaten tragen (falls vorher leer).
            CmsPageLoadedEvent::class => ['onCmsPageLoaded', -100],
        ];
    }

    public function onProductPageLoaded(ProductPageLoadedEvent $event): void
    {
        $page = $event->getPage();
        $context = $event->getSalesChannelContext();

        $product = $page->getProduct();
        if ($product instanceof SalesChannelProductEntity) {
            $this->builder->enrichProduct($product, $context);
        }

        // CMS-Element „Beschreibung & Bewertungen“ nutzt oft eine eigene Produkt-Instanz in element.data —
        // diese hier ebenfalls anreichern, sonst fehlen Extensions im Twig-Kontext.
        if ($page instanceof ProductPage) {
            $cmsPage = $page->getCmsPage();
            if ($cmsPage instanceof CmsPageEntity) {
                foreach ($this->extractProductsFromCmsPage($cmsPage) as $cmsProduct) {
                    $this->builder->enrichProduct($cmsProduct, $context);
                }
            }
        }
    }

    public function onCmsPageLoaded(CmsPageLoadedEvent $event): void
    {
        $context = $event->getSalesChannelContext();
        foreach ($event->getResult() ?? [] as $page) {
            if (!$page instanceof CmsPageEntity) {
                continue;
            }
            foreach ($this->extractProductsFromCmsPage($page) as $product) {
                $this->builder->enrichProduct($product, $context);
            }
        }
    }

    /**
     * @return \Generator<int, SalesChannelProductEntity>
     */
    private function extractProductsFromCmsPage(CmsPageEntity $page): \Generator
    {
        $sections = $page->getSections();
        if ($sections === null) {
            return;
        }
        foreach ($sections as $section) {
            $blocks = $section->getBlocks();
            if ($blocks === null) {
                continue;
            }
            foreach ($blocks as $block) {
                $slots = $block->getSlots();
                if ($slots === null) {
                    continue;
                }
                foreach ($slots as $slot) {
                    if ($slot->getType() !== 'product-description-reviews') {
                        continue;
                    }
                    $data = $slot->getData();
                    if (!\is_object($data) || !method_exists($data, 'get')) {
                        continue;
                    }
                    foreach (['product', 'singleProduct'] as $key) {
                        $product = $data->get($key);
                        if ($product instanceof SalesChannelProductEntity) {
                            yield $product;
                        }
                    }
                }
            }
        }
    }
}
