<?php
declare(strict_types=1);
require_once __DIR__ . '/../src/DecisionEngine.php';
require_once __DIR__ . '/../config/default_ahp.php';

function assertTrue(bool $condition, string $message): void {
    if (!$condition) throw new RuntimeException('FALLO: ' . $message);
}
function baseProject(array $levels): array {
    return [
        'empresa' => 'Empresa de prueba', 'proyecto' => 'Sistema de prueba',
        'objetivo' => 'Probar el motor', 'descripcion' => 'Caso de prueba automatizado.',
        'tipo_dato' => 'simulacion', 'contexto_proyecto' => $levels,
        'evidencias' => ['C1'=>'test','C2'=>'test','C3'=>'test','C4'=>'test'],
    ];
}
$config = require __DIR__ . '/../config/default_ahp.php';

// Prueba adicional: el cálculo de pesos AHP es independiente de la clasificación documental C1-C4.
$ahpOnly = DecisionEngine::calculateAHP($config);
assertTrue(isset($ahpOnly['pesos']['C1'], $ahpOnly['cr']), 'AHP debe poder calcular pesos sin niveles de proyecto.');
assertTrue(abs(array_sum($ahpOnly['pesos']) - 1.0) < 1e-8, 'Los pesos AHP deben sumar 1.');

// Prueba 1: AHP igualitario y conflicto explícito entre las variantes híbridas R3 y R4.
$result = DecisionEngine::calculate(baseProject(['C1'=>4,'C2'=>4,'C3'=>4,'C4'=>2]), $config);
assertTrue(abs($result['ahp']['cr']) < 1e-8, 'CR de matriz de igualdad debe ser cero.');
assertTrue(count($result['reglas_adaptativas']['reglas_activadas']) === 2, 'Deben activarse R3 y R4.');
assertTrue($result['reglas_adaptativas']['recomendacion']['alternativa'] === 'hibrida', 'R3+R4 deben identificar la familia híbrida.');
assertTrue($result['reglas_adaptativas']['recomendacion']['estado'] === 'conflicto_entre_variantes_hibridas', 'R3 y R4 no deben fusionarse en una variante inventada.');

// Prueba 2: R1 para volatilidad alta y baja complejidad.
$result = DecisionEngine::calculate(baseProject(['C1'=>5,'C2'=>1,'C3'=>3,'C4'=>4]), $config);
assertTrue(in_array('R1', array_column($result['reglas_adaptativas']['reglas_activadas'], 'codigo'), true), 'Debe activarse R1.');
assertTrue($result['reglas_adaptativas']['recomendacion']['alternativa'] === 'adaptativa', 'R1 debe recomendar adaptativa.');

// Prueba 3: R2 para requisitos estables y presupuesto/plazo cerrados.
$result = DecisionEngine::calculate(baseProject(['C1'=>1,'C2'=>3,'C3'=>5,'C4'=>4]), $config);
assertTrue(in_array('R2', array_column($result['reglas_adaptativas']['reglas_activadas'], 'codigo'), true), 'Debe activarse R2.');
assertTrue($result['reglas_adaptativas']['recomendacion']['alternativa'] === 'predictiva', 'R2 debe recomendar predictiva.');

// Prueba 4: regla no definida en ese perfil -> no forzar recomendación.
$result = DecisionEngine::calculate(baseProject(['C1'=>3,'C2'=>3,'C3'=>3,'C4'=>4]), $config);
assertTrue($result['reglas_adaptativas']['numero_reglas_activadas'] === 0, 'No debe activarse regla con criterios moderados.');
assertTrue($result['reglas_adaptativas']['recomendacion']['alternativa'] === null, 'No se debe forzar alternativa cuando ninguna regla se activa.');

// Prueba 5: matriz contradictoria, el CR debe superar el umbral.
$bad = $config;
$bad['comparaciones'] = ['C1_C2'=>9,'C1_C3'=>1/9,'C1_C4'=>1,'C2_C3'=>9,'C2_C4'=>1,'C3_C4'=>1];
try {
    $badResult = DecisionEngine::calculate(baseProject(['C1'=>4,'C2'=>4,'C3'=>4,'C4'=>2]), $bad);
    assertTrue($badResult['ahp']['cr'] >= 0.10, 'La matriz contradictoria debe superar CR 0,10.');
    assertTrue($badResult['reglas_adaptativas'] === null, 'No se deben activar reglas si AHP no es consistente.');
} catch (Throwable $e) {
    throw $e;
}

echo "OK: 6 pruebas superadas.\n";
echo "- AHP por normalización de columnas y promedio de filas.\n";
echo "- R1, R2, R3 y R4 y combinación de reglas.\n";
echo "- Sin regla activa no se fuerza una recomendación.\n";
echo "- Matriz inconsistente bloquea las reglas.
- Cálculo AHP independiente de la extracción de niveles C1-C4.\n";
