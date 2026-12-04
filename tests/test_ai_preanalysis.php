<?php
declare(strict_types=1);
require_once __DIR__ . '/../src/OpenAiDocumentAnalyzer.php';

function test(bool $ok, string $message): void { if (!$ok) throw new RuntimeException('FALLO: ' . $message); }

// La respuesta puede llegar con output_text directo o dentro de output[].content[].
$direct = OpenAiDocumentAnalyzer::extractOutputText(['output_text' => '{"ok":true}']);
test($direct === '{"ok":true}', 'Debe leer output_text directo.');
$nested = OpenAiDocumentAnalyzer::extractOutputText(['output' => [[
    'type' => 'message',
    'content' => [['type' => 'output_text', 'text' => '{"criterio":"C1"}']],
]]]);
test($nested === '{"criterio":"C1"}', 'Debe leer texto estructurado dentro de output.');

// El servicio no debe exponer ni requerir una clave para comprobar el parser.
test(method_exists(OpenAiDocumentAnalyzer::class, 'analyze'), 'Debe existir el método de análisis automático.');
test(method_exists(OpenAiDocumentAnalyzer::class, 'isConfigured'), 'Debe existir el chequeo de configuración.');

echo "OK: 3 pruebas de preanálisis IA superadas (parser y estructura).\n";
echo "NOTA: la llamada real a la API requiere clave, cURL e Internet en WAMP.\n";
