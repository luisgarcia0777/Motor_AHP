<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../config/app.php';
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') throw new RuntimeException('Método no permitido.');
    $payload = json_decode(file_get_contents('php://input'), true, 512, JSON_THROW_ON_ERROR);
    $password = (string)($payload['password'] ?? '');
    if (!hash_equals(INVESTIGATOR_PASSWORD, $password)) {
        http_response_code(401);
        echo json_encode(['ok' => false, 'error' => 'Clave incorrecta.']);
        exit;
    }
    session_regenerate_id(true);
    $_SESSION['investigator'] = true;
    echo json_encode(['ok' => true]);
} catch (Throwable $e) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
