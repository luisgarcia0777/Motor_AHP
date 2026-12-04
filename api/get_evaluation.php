<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../config/database.php';
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
try {
    if (empty($_SESSION['investigator'])) { http_response_code(401); throw new RuntimeException('Acceso de investigador requerido.'); }
    $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
    if (!$id) throw new InvalidArgumentException('Identificador inválido.');
    $stmt = db()->prepare('SELECT * FROM evaluaciones WHERE id = ?');
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    if (!$row) throw new RuntimeException('Evaluación no encontrada.');
    $docs = db()->prepare('SELECT id,nombre_original,tamano_bytes,mime_type FROM documentos WHERE evaluacion_id = ? ORDER BY id');
    $docs->execute([$id]);
    echo json_encode(['ok'=>true,'evaluacion'=>[
        'id'=>(int)$row['id'],'empresa'=>$row['empresa'],'proyecto'=>$row['proyecto'],
        'estado'=>$row['estado'],'estado_revision'=>$row['estado_revision'] ?? 'pendiente_revision',
        'entrada'=>json_decode($row['entrada_json'],true,512,JSON_THROW_ON_ERROR),
        'resultado'=>json_decode($row['resultado_json'],true,512,JSON_THROW_ON_ERROR),
        'revision'=>isset($row['revision_json']) && $row['revision_json'] ? json_decode($row['revision_json'],true) : null,
        'documentos'=>$docs->fetchAll(),
    ]], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
} catch (Throwable $e) {
    http_response_code(400);
    echo json_encode(['ok'=>false,'error'=>$e->getMessage()], JSON_UNESCAPED_UNICODE);
}
