<?php
declare(strict_types=1);

/**
 * Matriz temporal de demostración. Todos los criterios tienen igual importancia.
 * No son juicios de expertos ni resultados de investigación. Debe reemplazarse
 * desde el panel del investigador después de recoger las comparaciones reales.
 */
return [
    'comparaciones' => [
        'C1_C2' => 1, 'C1_C3' => 1, 'C1_C4' => 1,
        'C2_C3' => 1, 'C2_C4' => 1, 'C3_C4' => 1,
    ],
    'fuente' => 'Matriz de demostración: juicios de expertos pendientes',
    'evaluadores' => 0,
    'estado' => 'demostracion_pendiente',
    'cr' => 0.0,
    'ci' => 0.0,
    'pesos' => ['C1' => 0.25, 'C2' => 0.25, 'C3' => 0.25, 'C4' => 0.25],
    'creado_en' => null,
];
