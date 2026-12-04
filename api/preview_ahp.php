<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../src/AhpEngine.php';
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
try {
    if (empty($_SESSION['investigator'])) { http_response_code(401); throw new RuntimeException('Acceso de investigador requerido.'); }
    $data = json_decode(file_get_contents('php://input'), true, 512, JSON_THROW_ON_ERROR);
    $matrix = AhpEngine::buildCriteriaMatrix(['C1','C2','C3','C4'], $data['comparaciones'] ?? []);
    $result = AhpEngine::priorities($matrix);
    echo json_encode(['ok' => true, 'resultado' => [
        'pesos' => array_combine(['C1','C2','C3','C4'], $result['weights']),
        'lambda_max' => $result['lambda_max'], 'ci' => $result['ci'], 'ri' => $result['ri'],
        'cr' => $result['cr'], 'consistente' => $result['consistent'],
        'matriz' => $result['matrix'], 'normalizada' => $result['normalized_matrix'],
        'sumas_columnas' => $result['column_sums'],
    ]], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
} catch (Throwable $e) {
    http_response_code(422);
    echo json_encode(['ok' => false, 'error' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
