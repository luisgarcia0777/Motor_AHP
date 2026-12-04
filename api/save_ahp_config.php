<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../src/AhpEngine.php';
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
try {
    if (empty($_SESSION['investigator'])) { http_response_code(401); throw new RuntimeException('Inicie sesión como investigador.'); }
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') throw new RuntimeException('Método no permitido.');
    $data = json_decode(file_get_contents('php://input'), true, 512, JSON_THROW_ON_ERROR);
    $comparisons = $data['comparaciones'] ?? null;
    if (!is_array($comparisons)) throw new InvalidArgumentException('Faltan las seis comparaciones.');
    $source = trim((string)($data['fuente'] ?? ''));
    $evaluators = (int)($data['evaluadores'] ?? 0);
    if ($source === '') throw new InvalidArgumentException('Indique de dónde provienen los juicios AHP.');
    if ($evaluators < 1) throw new InvalidArgumentException('Indique al menos un evaluador.');
    $labels = ['C1','C2','C3','C4'];
    $matrix = AhpEngine::buildCriteriaMatrix($labels, $comparisons);
    $result = AhpEngine::priorities($matrix);
    if (!$result['consistent']) {
        http_response_code(422);
        echo json_encode(['ok' => false, 'error' => 'La matriz no cumple CR < 0,10. Revise las comparaciones antes de guardar.', 'diagnostico' => ['lambda_max' => $result['lambda_max'], 'ci' => $result['ci'], 'ri' => $result['ri'], 'cr' => $result['cr'], 'consistente' => $result['consistent'], 'pesos' => array_combine($labels, $result['weights'])]], JSON_UNESCAPED_UNICODE);
        exit;
    }
    $pdo = db();
    $pdo->beginTransaction();
    $pdo->exec('UPDATE configuracion_ahp SET activo = 0 WHERE activo = 1');
    $stmt = $pdo->prepare('INSERT INTO configuracion_ahp (comparaciones_json,pesos_json,fuente_juicios,numero_evaluadores,ci,cr,estado,activo) VALUES (?,?,?,?,?,?,?,1)');
    $stmt->execute([
        json_encode($comparisons, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
        json_encode(array_combine($labels, $result['weights']), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
        substr($source, 0, 500), $evaluators, $result['ci'], $result['cr'], 'validada'
    ]);
    $id = (int)$pdo->lastInsertId();
    $pdo->commit();
    echo json_encode(['ok' => true, 'id' => $id, 'diagnostico' => ['lambda_max' => $result['lambda_max'], 'ci' => $result['ci'], 'ri' => $result['ri'], 'cr' => $result['cr'], 'consistente' => $result['consistent'], 'pesos' => array_combine($labels, $result['weights'])]], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
} catch (Throwable $e) {
    if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) $pdo->rollBack();
    if (http_response_code() < 400) http_response_code(422);
    echo json_encode(['ok' => false, 'error' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
