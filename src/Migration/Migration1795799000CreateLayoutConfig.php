<?php declare(strict_types=1);

namespace SellermaxProductCustomTabs\Migration;

use Doctrine\DBAL\Connection;
use Shopware\Core\Framework\Migration\MigrationStep;

final class Migration1795799000CreateLayoutConfig extends MigrationStep
{
    public function getCreationTimestamp(): int
    {
        return 1795799000;
    }

    public function update(Connection $connection): void
    {
        $connection->executeStatement(<<<'SQL'
            CREATE TABLE IF NOT EXISTS `sellermax_product_custom_tabs_config` (
                `config_key` VARCHAR(64) NOT NULL,
                `configuration` JSON NOT NULL,
                `created_at` DATETIME(3) NOT NULL,
                `updated_at` DATETIME(3) NULL,
                PRIMARY KEY (`config_key`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
            SQL);
    }

    public function updateDestructive(Connection $connection): void
    {
    }
}
