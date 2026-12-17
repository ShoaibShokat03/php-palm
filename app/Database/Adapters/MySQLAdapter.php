<?php

namespace App\Database\Adapters;

/**
 * MySQL Database Adapter
 * Supports MySQL 5.7+ and MariaDB 10.2+
 */
class MySQLAdapter implements DatabaseAdapter
{
    public function getDriver(): string
    {
        return 'mysql';
    }

    public function quote(string $identifier): string
    {
        // Don't quote the global asterisk
        if ($identifier === '*') {
            return '*';
        }

        // MySQL uses backticks for identifiers.
        // If it contains a dot, we need to quote each part separately.
        if (strpos($identifier, '.') !== false) {
            $parts = explode('.', $identifier);
            return implode('.', array_map(function($p) {
                return $p === '*' ? '*' : '`' . str_replace('`', '``', $p) . '`';
            }, $parts));
        }

        // Double any backtick so a name can never break out of its quotes.
        return '`' . str_replace('`', '``', $identifier) . '`';
    }

    public function buildDSN(array $config): string
    {
        $dsn = sprintf(
            'mysql:host=%s;dbname=%s;charset=%s',
            $config['host'] ?? 'localhost',
            $config['database'] ?? 'test',
            $config['charset'] ?? 'utf8mb4'
        );

        // Add port if specified
        if (isset($config['port']) && $config['port'] != $this->getDefaultPort()) {
            $dsn .= ';port=' . $config['port'];
        }

        return $dsn;
    }

    public function getPlaceholder(): string
    {
        return '?';
    }

    public function getDefaultPort(): int
    {
        return 3306;
    }

    public function getSupportedFeatures(): array
    {
        return [
            'transactions',
            'foreign_keys',
            'full_text_search',
            'json_columns',
            'spatial_indexes',
            'stored_procedures',
            'triggers',
            'views',
        ];
    }
}
