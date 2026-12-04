<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../src/ConfigRepository.php';
require_once __DIR__ . '/../src/DecisionEngine.php';

$movedFiles = [];
try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        throw new RuntimeException('Use el método POST.');
    }
    if (!isset($_POST['project'])) throw new InvalidArgumentException('No se recibieron los datos del proyecto.');
    $project = json_decode((string)$_POST['project'], true, 512, JSON_THROW_ON_ERROR);
    if (!is_array($project)) throw new InvalidArgumentException('Los datos del proyecto no tienen un formato válido.');

    $config = ConfigRepository::current();
    $preResult = DecisionEngine::calculate($project, $config, []);

    $uploads = [];
    if (isset($_FILES['documents'])) {
        $files = $_FILES['documents'];
        $count = is_array($files['name']) ? count($files['name']) : 0;
        if ($count > MAX_FILES_PER_EVALUATION) throw new InvalidArgumentException('Puede adjuntar como máximo ' . MAX_FILES_PER_EVALUATION . ' archivos.');
        $allowed = [
            'pdf' => ['application/pdf'],
            'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/zip', 'application/octet-stream'],
            'doc' => ['application/msword', 'application/octet-stream'],
            'xlsx' => ['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'application/zip', 'application/octet-stream'],
            'xls' => ['application/vnd.ms-excel', 'application/octet-stream'],
            'csv' => ['text/plain', 'text/csv', 'application/csv', 'application/vnd.ms-excel', 'application/octet-stream'],
            'txt' => ['text/plain', 'application/octet-stream'],
            'pptx' => ['application/vnd.openxmlformats-officedocument.presentationml.presentation', 'application/zip', 'application/octet-stream'],
            'png' => ['image/png'],
            'jpg' => ['image/jpeg'],
            'jpeg' => ['image/jpeg'],
        ];
        $finfo = function_exists('finfo_open') ? finfo_open(FILEINFO_MIME_TYPE) : false;
        for ($i = 0; $i < $count; $i++) {
            $error = $files['error'][$i] ?? UPLOAD_ERR_NO_FILE;
            if ($error === UPLOAD_ERR_NO_FILE) continue;
            if ($error !== UPLOAD_ERR_OK) throw new RuntimeException('Uno de los archivos no pudo recibirse. Revise el tamaño permitido en PHP/WAMP.');
            $tmp = $files['tmp_name'][$i];
            $size = (int)$files['size'][$i];
            $original = basename((string)$files['name'][$i]);
            $ext = strtolower(pathinfo($original, PATHINFO_EXTENSION));
            if (!isset($allowed[$ext])) throw new InvalidArgumentException("Formato no permitido: {$original}. Use PDF, DOCX, DOC, XLSX, XLS, CSV, TXT, PPTX, PNG o JPG.");
            if ($size <= 0 || $size > MAX_FILE_SIZE) throw new InvalidArgumentException("El archivo {$original} supera el límite de 12 MB o está vacío.");
            $mime = $finfo ? finfo_file($finfo, $tmp) : 'application/octet-stream';
            if (!in_array($mime, $allowed[$ext], true)) throw new InvalidArgumentException("El contenido de {$original} no coincide con su extensión.");
            $uploads[] = ['tmp' => $tmp, 'original' => $original, 'ext' => $ext, 'mime' => $mime, 'size' => $size];
        }
        if ($finfo) finfo_close($finfo);
    }

    $pdo = db();
    $pdo->beginTransaction();
    $stmt = $pdo->prepare('INSERT INTO evaluaciones (empresa, proyecto, tipo_dato, estado, entrada_json, resultado_json) VALUES (:empresa,:proyecto,:tipo,:estado,:entrada,:resultado)');
    $emptyResult = json_encode($preResult, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    $inputJson = json_encode($project, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    $stmt->execute([
        ':empresa' => substr(trim((string)$project['empresa']), 0, 180),
        ':proyecto' => substr(trim((string)$project['proyecto']), 0, 255),
        ':tipo' => substr((string)($project['tipo_dato'] ?? 'evaluacion'), 0, 40),
        ':estado' => $preResult['estado'],
        ':entrada' => $inputJson,
        ':resultado' => $emptyResult,
    ]);
    $evaluationId = (int)$pdo->lastInsertId();
    $targetDir = __DIR__ . '/../storage/uploads/' . $evaluationId;
    if (!is_dir($targetDir) && !mkdir($targetDir, 0770, true) && !is_dir($targetDir)) throw new RuntimeException('No se pudo crear la carpeta de documentos. Revise permisos de storage/uploads.');

    foreach ($uploads as $file) {
        $stored = bin2hex(random_bytes(18)) . '.' . $file['ext'];
        $target = $targetDir . '/' . $stored;
        if (!move_uploaded_file($file['tmp'], $target)) throw new RuntimeException('No se pudo guardar uno de los documentos adjuntos.');
        $movedFiles[] = $target;
        $relative = 'storage/uploads/' . $evaluationId . '/' . $stored;
        $docStmt = $pdo->prepare('INSERT INTO documentos (evaluacion_id,nombre_original,nombre_guardado,ruta_relativa,mime_type,tamano_bytes) VALUES (?,?,?,?,?,?)');
        $docStmt->execute([$evaluationId, substr($file['original'], 0, 255), $stored, $relative, $file['mime'], $file['size']]);
        $preResult['documentos_adjuntos'][] = ['nombre' => $file['original'], 'tamano_bytes' => $file['size'], 'mime_type' => $file['mime'], 'guardado' => true];
    }
    $update = $pdo->prepare('UPDATE evaluaciones SET resultado_json = :resultado WHERE id = :id');
    $update->execute([':resultado' => json_encode($preResult, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), ':id' => $evaluationId]);
    $pdo->commit();

    echo json_encode(['ok' => true, 'id' => $evaluationId, 'resultado' => $preResult, 'mensaje' => 'Evaluación procesada y guardada.'], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR);
} catch (JsonException $e) {
    if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) $pdo->rollBack();
    foreach ($movedFiles as $file) if (is_file($file)) @unlink($file);
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'JSON inválido: ' . $e->getMessage()], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) $pdo->rollBack();
    foreach ($movedFiles as $file) if (is_file($file)) @unlink($file);
    http_response_code(422);
    echo json_encode(['ok' => false, 'error' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
