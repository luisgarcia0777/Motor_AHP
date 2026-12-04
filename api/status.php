<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/ai.php';
require_once __DIR__ . '/../src/ConfigRepository.php';
require_once __DIR__ . '/../src/OpenAiDocumentAnalyzer.php';
try {
    $dbOk = false;
    try { $pdo = db(); $pdo->query('SELECT COUNT(*) FROM evaluaciones'); $pdo->query('SELECT COUNT(*) FROM configuracion_ahp'); $pdo->query('SELECT COUNT(*) FROM documentos'); $dbOk = true; } catch (Throwable $e) { $dbOk = false; }
    $config = ConfigRepository::current();
    echo json_encode(['ok'=>true,'database'=>$dbOk,'ai'=>['configured'=>OpenAiDocumentAnalyzer::isConfigured(),'model'=>OpenAiDocumentAnalyzer::model(),'curl'=>function_exists('curl_init')], 'ahp'=>[
        'estado'=>$config['estado'] ?? 'demostracion_pendiente','cr'=>$config['cr'] ?? 0,
        'fuente'=>$config['fuente'] ?? '', 'evaluadores'=>$config['evaluadores'] ?? 0,
    ]], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500); echo json_encode(['ok'=>false,'error'=>'No se pudo leer el estado del sistema.'], JSON_UNESCAPED_UNICODE);
}
