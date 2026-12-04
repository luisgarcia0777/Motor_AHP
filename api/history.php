<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../config/database.php';
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
try {
    if (empty($_SESSION['investigator'])) { http_response_code(401); throw new RuntimeException('Acceso de investigador requerido.'); }
    $stmt = db()->query('SELECT id,empresa,proyecto,estado,estado_revision,creado_en,revisado_en FROM evaluaciones ORDER BY id DESC LIMIT 150');
    echo json_encode(['ok'=>true,'items'=>$stmt->fetchAll()], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
} catch (Throwable $e) {
    http_response_code(401);
    echo json_encode(['ok'=>false,'error'=>$e->getMessage()], JSON_UNESCAPED_UNICODE);
}
