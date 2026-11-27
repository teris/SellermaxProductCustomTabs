<?php declare(strict_types=1);

namespace SellermaxProductCustomTabs;

use Shopware\Core\Framework\Plugin;

class SellermaxProductCustomTabs extends Plugin
{
    public function getAdministrationEntryPath(): ?string
    {
        return 'Resources/app/administration/src/main.js';
    }
}
