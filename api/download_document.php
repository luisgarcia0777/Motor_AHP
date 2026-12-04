<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/database.php';
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
try {
    if (empty($_SESSION['investigator'])) { http_response_code(403); exit('Acceso restringido.'); }
    $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
    if (!$id) throw new RuntimeException('Documento no encontrado.');
    $stmt = db()->prepare('SELECT nombre_original,ruta_relativa,mime_type FROM documentos WHERE id = ?');
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    if (!$row) throw new RuntimeException('Documento no encontrado.');
    $base = realpath(__DIR__ . '/../storage/uploads');
    $path = realpath(__DIR__ . '/../' . $row['ruta_relativa']);
    if (!$base || !$path || !str_starts_with($path, $base . DIRECTORY_SEPARATOR) || !is_file($path)) throw new RuntimeException('Ruta de documento inválida.');
    header('X-Content-Type-Options: nosniff');
    header('Content-Type: application/octet-stream');
    header('Content-Disposition: attachment; filename="' . rawurlencode($row['nombre_original']) . '"');
    header('Content-Length: ' . filesize($path));
    readfile($path);
} catch (Throwable $e) {
    http_response_code(404);
    echo 'No se pudo descargar el documento.';
}
