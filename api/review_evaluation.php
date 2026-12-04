<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../src/ConfigRepository.php';
require_once __DIR__ . '/../src/DecisionEngine.php';
try {
    if (empty($_SESSION['investigator'])) { http_response_code(401); throw new RuntimeException('Inicie sesión como investigador.'); }
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') throw new RuntimeException('Método no permitido.');
    $data = json_decode((string)file_get_contents('php://input'), true, 512, JSON_THROW_ON_ERROR);
    $id = filter_var($data['id'] ?? null, FILTER_VALIDATE_INT);
    if (!$id) throw new InvalidArgumentException('Identificador de evaluación inválido.');
    $action = (string)($data['action'] ?? 'guardar');
    if (!in_array($action, ['guardar','aprobar'], true)) throw new InvalidArgumentException('Acción de revisión no válida.');
    $levelsInput = $data['niveles'] ?? [];
    if (!is_array($levelsInput)) throw new InvalidArgumentException('Los niveles de revisión no son válidos.');

    $pdo = db();
    $stmt = $pdo->prepare('SELECT * FROM evaluaciones WHERE id = ?');
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    if (!$row) throw new RuntimeException('No se encontró la evaluación.');
    $input = json_decode($row['entrada_json'], true, 512, JSON_THROW_ON_ERROR);
    $oldResult = json_decode($row['resultado_json'], true, 512, JSON_THROW_ON_ERROR);
    $levels = [];
    $evidence = [];
    $aiCriteria = $oldResult['preanalisis_ia']['criterios'] ?? [];
    foreach (['C1','C2','C3','C4'] as $code) {
        $value = $levelsInput[$code] ?? null;
        if ($value === '' || $value === null) $value = null;
        if ($value !== null) {
            if (!is_numeric($value) || (int)$value < 1 || (int)$value > 5 || (string)(int)$value !== (string)$value) {
                throw new InvalidArgumentException("El nivel revisado de {$code} debe ser un entero entre 1 y 5.");
            }
            $value = (int)$value;
        }
        $levels[$code] = $value;
        $evidence[$code] = implode("\n", $aiCriteria[$code]['evidencias'] ?? []);
    }
    $allLevels = !in_array(null, $levels, true);
    if ($action === 'aprobar' && !$allLevels) throw new InvalidArgumentException('No se puede aprobar: complete los cuatro niveles de los criterios.');

    $config = ConfigRepository::current();
    $recalculated = null;
    if ($allLevels) {
        $project = [
            'empresa' => $row['empresa'], 'proyecto' => $row['proyecto'],
            'objetivo' => $input['objetivo'] ?? 'Objetivo no especificado',
            'descripcion' => $input['descripcion'] ?? 'Descripción pendiente',
            'tipo_dato' => $input['tipo_dato'] ?? 'evaluacion',
            'contexto_proyecto' => $levels,
            'evidencias' => $evidence,
        ];
        $recalculated = DecisionEngine::calculate($project, $config, $oldResult['documentos_adjuntos'] ?? []);
        $recalculated['preanalisis_ia'] = $oldResult['preanalisis_ia'] ?? null;
        foreach ($recalculated['criterios'] as $code => &$criterion) {
            $criterion['nivel_ia_original'] = $aiCriteria[$code]['nivel'] ?? null;
            $criterion['confianza_ia_original'] = $aiCriteria[$code]['confianza'] ?? null;
            $criterion['evidencias_ia'] = $aiCriteria[$code]['evidencias'] ?? [];
            $criterion['referencias_fuente'] = $aiCriteria[$code]['referencias_fuente'] ?? [];
            $criterion['justificacion_ia'] = $aiCriteria[$code]['justificacion'] ?? '';
            $criterion['ajustado_por_investigador'] = (($aiCriteria[$code]['nivel'] ?? null) !== $levels[$code]);
        }
        unset($criterion);
    } else {
        $recalculated = $oldResult;
        $recalculated['estado'] = 'revision_parcial';
        $recalculated['advertencias'][] = 'El investigador guardó una revisión parcial; faltan niveles para recalcular AHP y reglas.';
        foreach ($recalculated['criterios'] as $code => &$criterion) {
            $criterion['nivel_ia_original'] = $aiCriteria[$code]['nivel'] ?? null;
            $criterion['nivel_revisado'] = $levels[$code];
        }
        unset($criterion);
    }

    $reviewStatus = $action === 'aprobar' ? 'aprobada' : 'revisada';
    if ($action === 'aprobar') {
        if (($config['estado'] ?? '') !== 'validada' || (float)($config['cr'] ?? 1) >= 0.10) {
            throw new RuntimeException('No se puede aprobar: primero valide la matriz AHP de especialistas con CR < 0,10.');
        }
        $recState = $recalculated['reglas_adaptativas']['recomendacion']['estado'] ?? '';
        if ($recState !== 'recomendacion_por_reglas') {
            throw new RuntimeException('El motor no produjo una prescripción única (puede existir conflicto o faltar una regla). Guarde la revisión, pero no la marque como aprobada.');
        }
        $recalculated['estado'] = 'aprobada_por_investigador';
    } else {
        $reviewStatus = 'revisada';
    }

    $revision = [
        'estado' => $reviewStatus,
        'accion' => $action,
        'niveles_ia' => array_map(static fn($c) => $aiCriteria[$c]['nivel'] ?? null, ['C1','C2','C3','C4']),
        'niveles_revisados' => $levels,
        'nota_investigador' => trim((string)($data['nota'] ?? '')),
        'revisado_en' => date(DATE_ATOM),
    ];
    $recalculated['revision_investigador'] = $revision;
    $reviewJson = json_encode($revision, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    $resultJson = json_encode($recalculated, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    $update = $pdo->prepare('UPDATE evaluaciones SET estado = ?, estado_revision = ?, resultado_json = ?, revision_json = ?, revisado_en = NOW() WHERE id = ?');
    $update->execute([$recalculated['estado'] ?? 'revision_parcial', $reviewStatus, $resultJson, $reviewJson, $id]);

    echo json_encode(['ok'=>true,'estado_revision'=>$reviewStatus,'resultado'=>$recalculated,'mensaje'=>$action === 'aprobar' ? 'Evaluación aprobada por el investigador.' : 'Revisión guardada.'], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
} catch (Throwable $e) {
    http_response_code(422);
    echo json_encode(['ok'=>false,'error'=>$e->getMessage()], JSON_UNESCAPED_UNICODE);
}
