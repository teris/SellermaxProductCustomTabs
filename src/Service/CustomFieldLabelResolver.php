<?php declare(strict_types=1);

namespace SellermaxProductCustomTabs\Service;

use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;

/**
 * Liest Anzeigenamen aus custom_field.config (String oder mehrsprachiges Objekt).
 */
final class CustomFieldLabelResolver
{
    public function __construct(
        private readonly EntityRepository $languageRepository,
    ) {
    }

    public function resolveLabelFromField(object $field, Context $context): string
    {
        $name = method_exists($field, 'getName') ? (string) $field->getName() : '';
        $config = null;
        if (method_exists($field, 'getConfig')) {
            $config = $field->getConfig();
        }
        if (!\is_array($config)) {
            return $name;
        }

        $locale = $this->resolveContextLocale($context);
        $label = $this->labelFromConfigArray($config, $locale);

        return $label !== '' ? $label : $name;
    }

    public function labelFromConfigArray(array $config, string $preferredLocale): string
    {
        if (!isset($config['label'])) {
            return '';
        }
        $label = $config['label'];
        if (\is_string($label)) {
            $t = trim($label);

            return $t;
        }
        if (!\is_array($label)) {
            return '';
        }

        $candidates = array_unique(array_filter([
            $preferredLocale,
            str_replace('_', '-', $preferredLocale),
            str_replace('-', '_', $preferredLocale),
        ]));

        foreach ($candidates as $key) {
            if ($key === '') {
                continue;
            }
            if (isset($label[$key]) && \is_string($label[$key])) {
                $t = trim($label[$key]);
                if ($t !== '') {
                    return $t;
                }
            }
        }

        foreach ($label as $v) {
            if (\is_string($v)) {
                $t = trim($v);
                if ($t !== '') {
                    return $t;
                }
            }
        }

        return '';
    }

    private function resolveContextLocale(Context $context): string
    {
        $criteria = new Criteria([$context->getLanguageId()]);
        $criteria->addAssociation('locale');
        $language = $this->languageRepository->search($criteria, $context)->first();
        if ($language === null || !method_exists($language, 'getLocale')) {
            return '';
        }
        $locale = $language->getLocale();
        if ($locale === null || !method_exists($locale, 'getCode')) {
            return '';
        }

        return (string) $locale->getCode();
    }
}
