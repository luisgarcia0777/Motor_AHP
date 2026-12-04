<?php
declare(strict_types=1);

/**
 * Motor AHP según el procedimiento descrito en el proyecto raíz:
 * 1) matriz recíproca de comparación por pares;
 * 2) normalización por columnas;
 * 3) promedio de cada fila para obtener los pesos;
 * 4) cálculo de lambda máximo, CI y CR.
 */
final class AhpEngine
{
    public const CR_THRESHOLD = 0.10;
    public const RI_TABLE = [1 => 0.00, 2 => 0.00, 3 => 0.58, 4 => 0.90, 5 => 1.12, 6 => 1.24, 7 => 1.32, 8 => 1.41, 9 => 1.45, 10 => 1.49];

    public static function allowedValues(): array
    {
        $values = [1.0];
        for ($i = 2; $i <= 9; $i++) {
            $values[] = (float)$i;
            $values[] = 1.0 / $i;
        }
        sort($values, SORT_NUMERIC);
        return $values;
    }

    public static function validateSaaty(mixed $value, string $label): float
    {
        if (!is_numeric($value)) throw new InvalidArgumentException("Falta una valoración numérica en {$label}.");
        $number = (float)$value;
        if (!is_finite($number) || $number <= 0) throw new InvalidArgumentException("La valoración {$label} debe ser positiva.");
        foreach (self::allowedValues() as $allowed) {
            if (abs($number - $allowed) < 1e-8) return $number;
        }
        throw new InvalidArgumentException("Valor no permitido en {$label}. Use 1, 2…9 o sus recíprocos 1/2…1/9.");
    }

    /** Recibe únicamente las seis comparaciones independientes C1_C2...C3_C4. */
    public static function buildCriteriaMatrix(array $labels, array $comparisons): array
    {
        $n = count($labels);
        $matrix = array_fill(0, $n, array_fill(0, $n, 1.0));
        $expected = [];
        for ($i = 0; $i < $n; $i++) {
            for ($j = $i + 1; $j < $n; $j++) {
                $key = $labels[$i] . '_' . $labels[$j];
                $expected[] = $key;
                if (!array_key_exists($key, $comparisons)) throw new InvalidArgumentException("Falta la comparación {$key}.");
                $value = self::validateSaaty($comparisons[$key], $key);
                $matrix[$i][$j] = $value;
                $matrix[$j][$i] = 1.0 / $value;
            }
        }
        $extra = array_diff(array_keys($comparisons), $expected);
        if ($extra) throw new InvalidArgumentException('Comparaciones no reconocidas: ' . implode(', ', $extra));
        return $matrix;
    }

    public static function priorities(array $matrix): array
    {
        $n = count($matrix);
        if ($n < 2) throw new InvalidArgumentException('La matriz AHP debe contener al menos dos elementos.');
        foreach ($matrix as $i => $row) {
            if (!is_array($row) || count($row) !== $n) throw new InvalidArgumentException('La matriz AHP debe ser cuadrada.');
            foreach ($row as $j => $value) {
                if (!is_numeric($value) || !is_finite((float)$value) || (float)$value <= 0) throw new InvalidArgumentException('La matriz contiene valores no válidos.');
                if ($i === $j && abs((float)$value - 1.0) > 1e-8) throw new InvalidArgumentException('La diagonal de la matriz debe ser 1.');
                if (abs(((float)$value * (float)$matrix[$j][$i]) - 1.0) > 1e-6) throw new InvalidArgumentException('La matriz no cumple reciprocidad.');
            }
        }

        // Paso 1: sumar cada columna.
        $columnSums = array_fill(0, $n, 0.0);
        for ($j = 0; $j < $n; $j++) {
            for ($i = 0; $i < $n; $i++) $columnSums[$j] += (float)$matrix[$i][$j];
            if ($columnSums[$j] <= 0) throw new RuntimeException('Una columna tiene suma cero.');
        }

        // Paso 2: dividir cada elemento entre la suma de su columna.
        $normalized = array_fill(0, $n, array_fill(0, $n, 0.0));
        for ($i = 0; $i < $n; $i++) {
            for ($j = 0; $j < $n; $j++) $normalized[$i][$j] = (float)$matrix[$i][$j] / $columnSums[$j];
        }

        // Paso 3: promedio de cada fila = vector de pesos.
        $weights = [];
        for ($i = 0; $i < $n; $i++) $weights[$i] = array_sum($normalized[$i]) / $n;
        $weightSum = array_sum($weights);
        if ($weightSum <= 0) throw new RuntimeException('No se pudo normalizar el vector de pesos.');
        foreach ($weights as &$weight) $weight /= $weightSum;
        unset($weight);

        // Paso 4: lambda máximo aproximado como suma de (suma de columna × peso de columna).
        $lambdaMax = 0.0;
        for ($j = 0; $j < $n; $j++) $lambdaMax += $columnSums[$j] * $weights[$j];
        $ci = max(0.0, ($lambdaMax - $n) / ($n - 1));
        $ri = self::RI_TABLE[$n] ?? null;
        if ($ri === null) throw new InvalidArgumentException("No hay RI configurado para una matriz de orden {$n}.");
        $cr = ($ri <= 0.0) ? 0.0 : $ci / $ri;

        return [
            'matrix' => $matrix,
            'column_sums' => $columnSums,
            'normalized_matrix' => $normalized,
            'weights' => $weights,
            'lambda_max' => $lambdaMax,
            'ci' => $ci,
            'ri' => $ri,
            'cr' => $cr,
            'consistent' => $cr < self::CR_THRESHOLD,
            'method' => 'Normalización por columnas y promedio de filas',
        ];
    }
}
