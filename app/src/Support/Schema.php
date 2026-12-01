<?php

declare(strict_types=1);

namespace App\Support;

use PDO;

final class Schema
{
    /** @var array<string, bool> */
    private static array $done = [];

    public static function ensureUsuarioOnDocumento(PDO $pdo, string $table): void
    {
        $key = $table . '.usuario_id';
        if (isset(self::$done[$key])) {
            return;
        }

        $stmt = $pdo->query("SHOW COLUMNS FROM `{$table}` LIKE 'usuario_id'");
        if ($stmt !== false && $stmt->fetch() === false) {
            $after = $table === 'venta' ? 'tot_bul' : 'total_fac';
            $pdo->exec(
                "ALTER TABLE `{$table}`
                 ADD COLUMN `usuario_id` INT NULL DEFAULT NULL AFTER `{$after}`,
                 ADD COLUMN `usuario_nombre` VARCHAR(50) NULL DEFAULT NULL AFTER `usuario_id`"
            );
        }

        self::$done[$key] = true;
    }

    public static function ensureVarcharMin(PDO $pdo, string $table, string $column, int $minLen, bool $notNull = true): void
    {
        $key = "{$table}.{$column}.{$minLen}";
        if (isset(self::$done[$key])) {
            return;
        }

        $stmt = $pdo->query("SHOW COLUMNS FROM `{$table}` LIKE '{$column}'");
        $col = $stmt !== false ? $stmt->fetch() : false;
        if (is_array($col)) {
            $type = strtolower((string) ($col['Type'] ?? ''));
            if (!preg_match('/varchar\((\d+)\)/', $type, $m) || (int) $m[1] < $minLen) {
                $nullSql = $notNull ? 'NOT NULL' : 'NULL';
                $pdo->exec(
                    "ALTER TABLE `{$table}` MODIFY COLUMN `{$column}` VARCHAR({$minLen}) {$nullSql}"
                );
            }
        }

        self::$done[$key] = true;
    }

    public static function ensureItemNomLength(PDO $pdo): void
    {
        self::ensureVarcharMin($pdo, 'item', 'nom_item', 200, true);
    }

    public static function ensureClienteNomLength(PDO $pdo): void
    {
        self::ensureVarcharMin($pdo, 'cliente', 'nom_cli', 200, true);
    }

    public static function ensureProveedorNomLength(PDO $pdo): void
    {
        self::ensureVarcharMin($pdo, 'proveedor', 'nom_pro', 200, true);
    }

    public static function ensureDocumentoNomLength(PDO $pdo): void
    {
        self::ensureVarcharMin($pdo, 'venta', 'nom_cli', 200, true);
        self::ensureVarcharMin($pdo, 'compra', 'nom_pro', 200, true);
    }
}
