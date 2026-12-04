<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

final class ConfigRepository
{
    public static function current(): array
    {
        try {
            $row = db()->query('SELECT * FROM configuracion_ahp WHERE activo = 1 ORDER BY id DESC LIMIT 1')->fetch();
            if (!$row) return self::defaultConfig();
            return [
                'comparaciones' => json_decode($row['comparaciones_json'], true, 512, JSON_THROW_ON_ERROR),
                'fuente' => $row['fuente_juicios'],
                'evaluadores' => (int)$row['numero_evaluadores'],
                'estado' => $row['estado'],
                'cr' => (float)$row['cr'],
                'ci' => (float)$row['ci'],
                'pesos' => json_decode($row['pesos_json'], true, 512, JSON_THROW_ON_ERROR),
                'creado_en' => $row['creado_en'],
            ];
        } catch (Throwable $e) {
            return self::defaultConfig();
        }
    }

    public static function defaultConfig(): array
    {
        return require __DIR__ . '/../config/default_ahp.php';
    }
}
