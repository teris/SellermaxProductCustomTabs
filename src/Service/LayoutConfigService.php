<?php declare(strict_types=1);

namespace SellermaxProductCustomTabs\Service;

use Doctrine\DBAL\Connection;

final class LayoutConfigService
{
    private const CONFIG_KEY = 'global';

    /** @var array<string, mixed>|null */
    private ?array $cached = null;

    public function __construct(private readonly Connection $connection)
    {
    }

    /** @return array<string, mixed> */
    public function load(): array
    {
        if ($this->cached !== null) {
            return $this->cached;
        }

        try {
            $raw = $this->connection->fetchOne(
                'SELECT configuration FROM sellermax_product_custom_tabs_config WHERE config_key = :configKey',
                ['configKey' => self::CONFIG_KEY]
            );
        } catch (\Throwable) {
            return $this->cached = [];
        }

        if (!\is_string($raw) || $raw === '') {
            return $this->cached = [];
        }

        $decoded = json_decode($raw, true);

        return $this->cached = \is_array($decoded) ? $decoded : [];
    }

    /** @param array<string, mixed> $configuration */
    public function save(array $configuration): void
    {
        $json = json_encode($configuration, JSON_THROW_ON_ERROR);
        $this->connection->executeStatement(
            <<<'SQL'
                INSERT INTO sellermax_product_custom_tabs_config (config_key, configuration, created_at, updated_at)
                VALUES (:configKey, :configuration, NOW(3), NULL)
                ON DUPLICATE KEY UPDATE configuration = VALUES(configuration), updated_at = NOW(3)
                SQL,
            ['configKey' => self::CONFIG_KEY, 'configuration' => $json]
        );
        $this->cached = $configuration;
    }
}
