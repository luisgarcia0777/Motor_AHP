<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/ai.php';
require_once __DIR__ . '/../src/ConfigRepository.php';
require_once __DIR__ . '/../src/DecisionEngine.php';
require_once __DIR__ . '/../src/OpenAiDocumentAnalyzer.php';

$movedFiles = [];
$pdo = null;

function publicResultView(array $result): array
{
    $friendly = [
        'C1' => 'Cambios y estabilidad de los requisitos',
        'C2' => 'Complejidad del sistema e integraciones técnicas',
        'C3' => 'Flexibilidad del presupuesto y del plazo',
        'C4' => 'Experiencia y capacidad del equipo',
    ];
    $profile = [];
    foreach (($result['criterios'] ?? []) as $code => $row) {
        $ai = $result['preanalisis_ia']['criterios'][$code] ?? [];
        $profile[] = [
            'aspecto' => $friendly[$code] ?? (string)$code,
            'nivel' => $row['nivel'] ?? null,
            'clasificacion' => $row['clasificacion'] ?? 'Sin evidencia suficiente',
            'confianza' => $ai['confianza'] ?? ($row['confianza_ia'] ?? 0),
            'justificacion' => $ai['justificacion'] ?? ($row['justificacion_ia'] ?? ''),
            'evidencias' => $ai['evidencias'] ?? ($row['evidencias_ia'] ?? []),
            'referencias' => $ai['referencias_fuente'] ?? ($row['referencias_fuente'] ?? []),
            'informacion_faltante' => $ai['informacion_faltante'] ?? ($row['informacion_faltante'] ?? []),
        ];
    }
    $ruleActions = [];
    foreach (($result['reglas_adaptativas']['reglas_activadas'] ?? []) as $rule) {
        $ruleActions[] = [
            'nombre' => $rule['nombre'] ?? 'Regla aplicada',
            'condicion' => $rule['condicion_usuario'] ?? '',
            'prescripcion' => $rule['prescripcion'] ?? '',
            'soporte' => $rule['soporte'] ?? '',
        ];
    }
    return [
        'metadatos' => $result['metadatos'] ?? [],
        'resumen' => $result['preanalisis_ia']['resumen'] ?? '',
        'perfil_interpretado' => $profile,
        'recomendacion' => $result['reglas_adaptativas']['recomendacion'] ?? null,
        'acciones' => $ruleActions,
        'documentos' => $result['documentos_adjuntos'] ?? [],
        'advertencias' => $result['advertencias'] ?? [],
        'estado' => $result['estado'] ?? 'preliminar',
        'nota' => 'Resultado preliminar automático. La evaluación completa y los cálculos AHP se conservan en el panel del investigador.',
    ];
}
try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); throw new RuntimeException('Use el método POST.'); }
    if (empty($_POST['project'])) throw new InvalidArgumentException('No se recibieron los datos del proyecto.');
    if (($_POST['privacy_consent'] ?? '') !== '1') throw new InvalidArgumentException('Debe autorizar el envío de la información y los documentos al servicio de IA para realizar el análisis automático.');

    $project = json_decode((string)$_POST['project'], true, 512, JSON_THROW_ON_ERROR);
    if (!is_array($project)) throw new InvalidArgumentException('Los datos del proyecto no tienen un formato válido.');
    $empresa = trim((string)($project['empresa'] ?? ''));
    $proyecto = trim((string)($project['proyecto'] ?? ''));
    if ($empresa === '' || $proyecto === '') throw new InvalidArgumentException('Indique la empresa y el nombre del proyecto.');

    $uploads = [];
    $totalBytes = 0;
    if (isset($_FILES['documents'])) {
        $files = $_FILES['documents'];
        $count = is_array($files['name'] ?? null) ? count($files['name']) : 0;
        if ($count > MAX_FILES_PER_EVALUATION) throw new InvalidArgumentException('Puede adjuntar como máximo ' . MAX_FILES_PER_EVALUATION . ' archivos.');
        $allowedExt = ['pdf','doc','docx','rtf','odt','ppt','pptx','xls','xlsx','csv','tsv','txt','png','jpg','jpeg'];
        $finfo = function_exists('finfo_open') ? finfo_open(FILEINFO_MIME_TYPE) : false;
        for ($i = 0; $i < $count; $i++) {
            $error = $files['error'][$i] ?? UPLOAD_ERR_NO_FILE;
            if ($error === UPLOAD_ERR_NO_FILE) continue;
            if ($error !== UPLOAD_ERR_OK) throw new RuntimeException('No se pudo recibir uno de los archivos. Revise upload_max_filesize y post_max_size en WAMP.');
            $tmp = (string)$files['tmp_name'][$i];
            $size = (int)$files['size'][$i];
            $original = basename((string)$files['name'][$i]);
            $ext = strtolower(pathinfo($original, PATHINFO_EXTENSION));
            if (!in_array($ext, $allowedExt, true)) throw new InvalidArgumentException("Formato no permitido: {$original}.");
            if ($size <= 0 || $size > MAX_FILE_SIZE) throw new InvalidArgumentException("El archivo {$original} supera el límite de 12 MB o está vacío.");
            $totalBytes += $size;
            if ($totalBytes > MAX_TOTAL_UPLOAD_SIZE) throw new InvalidArgumentException('El total de adjuntos supera 25 MB. Divida la documentación en más de una evaluación.');
            $mime = $finfo ? finfo_file($finfo, $tmp) : 'application/octet-stream';
            if (!is_uploaded_file($tmp)) throw new RuntimeException('El archivo recibido no superó la validación de carga.');
            $uploads[] = ['tmp'=>$tmp,'original'=>$original,'ext'=>$ext,'mime'=>$mime,'size'=>$size];
        }
        if ($finfo) finfo_close($finfo);
    }
    if (count($uploads) === 0 && strlen(trim((string)($project['descripcion'] ?? ''))) < 80) {
        throw new InvalidArgumentException('Adjunte al menos un documento o proporcione una descripción de 80 caracteres o más.');
    }

    // La IA analiza la ficha y los documentos en una única fase preliminar.
    $ai = OpenAiDocumentAnalyzer::analyze($project, $uploads);
    $analysis = $ai['analisis'];
    $detected = $analysis['proyecto_detectado'] ?? [];
    if (trim((string)($project['objetivo'] ?? '')) === '') $project['objetivo'] = (string)($detected['objetivo'] ?? '');
    if (trim((string)($project['descripcion'] ?? '')) === '') $project['descripcion'] = (string)($detected['descripcion'] ?? '');
    if (trim((string)($project['objetivo'] ?? '')) === '') $project['objetivo'] = 'No identificado claramente en la documentación; pendiente de revisión.';
    if (trim((string)($project['descripcion'] ?? '')) === '') $project['descripcion'] = (string)($analysis['resumen'] ?? 'Descripción no identificada; pendiente de revisión.');

    $levels = [];
    $evidence = [];
    $criteriaRows = [];
    $allLevelsAvailable = true;
    $names = DecisionEngine::CRITERIA;
    foreach ($names as $code => $name) {
        $row = $analysis['criterios'][$code] ?? [];
        $level = $row['nivel'] ?? null;
        if ($level !== null) $level = (int)$level;
        $levels[$code] = $level;
        if ($level === null) $allLevelsAvailable = false;
        $evidence[$code] = implode("\n", array_filter($row['evidencias'] ?? []));
        $criteriaRows[$code] = [
            'codigo' => $code,
            'nombre' => $name,
            'nivel' => $level,
            'clasificacion' => $row['clasificacion'] ?? ($level === null ? 'Sin evidencia suficiente' : DecisionEngine::levelName($level)),
            'confianza_ia' => (float)($row['confianza'] ?? 0),
            'justificacion_ia' => (string)($row['justificacion'] ?? ''),
            'evidencias_ia' => $row['evidencias'] ?? [],
            'referencias_fuente' => $row['referencias_fuente'] ?? [],
            'informacion_faltante' => $row['informacion_faltante'] ?? [],
        ];
    }
    $project['contexto_proyecto'] = $levels;
    $project['evidencias'] = $evidence;
    $config = ConfigRepository::current();
    $documentMeta = array_map(static fn($f) => ['nombre'=>$f['original'],'tamano_bytes'=>$f['size'],'mime_type'=>$f['mime']], $uploads);

    if ($allLevelsAvailable) {
        $result = DecisionEngine::calculate($project, $config, $documentMeta);
    } else {
        $result = [
            'metadatos' => ['empresa'=>$empresa,'proyecto'=>$proyecto,'objetivo'=>$project['objetivo'],'descripcion'=>$project['descripcion'],'tipo_dato'=>$project['tipo_dato'] ?? 'evaluacion'],
            'criterios' => $criteriaRows,
            'ahp' => DecisionEngine::calculateAHP($config),
            'reglas_adaptativas' => null,
            'documentos_adjuntos' => $documentMeta,
            'advertencias' => ['La IA no encontró evidencia suficiente para asignar todos los niveles. Se conserva el análisis preliminar y se solicita revisión del investigador; no se fuerza una prescripción. AHP se calcula de forma independiente con la matriz interna de especialistas, pero las reglas R1–R4 esperan a que los cuatro niveles estén disponibles.'],
            'estado' => 'preanalisis_incompleto',
            'alcance' => 'La IA clasifica preliminarmente los criterios. AHP calcula los pesos con la matriz interna de especialistas en cada evaluación; las reglas R1–R4 se ejecutan cuando los cuatro niveles cuentan con evidencia suficiente.',
        ];
    }

    $result['preanalisis_ia'] = [
        'resumen' => (string)($analysis['resumen'] ?? ''),
        'proyecto_detectado' => $detected,
        'criterios' => $criteriaRows,
        'observaciones' => $analysis['observaciones'] ?? [],
        'documentos_analizados' => $analysis['documentos_analizados'] ?? [],
        'metadatos' => $ai['metadatos_ia'],
    ];
    $result['estado'] = $allLevelsAvailable ? 'preliminar_ia_pendiente_revision' : 'preanalisis_incompleto_pendiente_revision';
    $result['advertencias'][] = 'Este resultado fue generado automáticamente por IA y AHP como evaluación preliminar. Está pendiente de revisión del investigador.';
    if (($config['estado'] ?? '') !== 'validada') $result['advertencias'][] = 'La matriz AHP todavía está en modo demostración. Los pesos no deben presentarse como juicios validados de especialistas.';
    if (isset($result['ahp']) && !($result['ahp']['consistente'] ?? false)) $result['advertencias'][] = 'La matriz de especialistas no supera CR < 0,10; AHP no habilita la ejecución de reglas hasta corregirla.';

    $pdo = db();
    $pdo->beginTransaction();
    $inputJson = json_encode(['empresa'=>$empresa,'proyecto'=>$proyecto,'objetivo'=>$project['objetivo'],'descripcion'=>$project['descripcion'],'tipo_dato'=>$project['tipo_dato'] ?? 'evaluacion'], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    $resultJson = json_encode($result, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    $stmt = $pdo->prepare('INSERT INTO evaluaciones (empresa,proyecto,tipo_dato,estado,estado_revision,entrada_json,resultado_json) VALUES (?,?,?,?,?,?,?)');
    $stmt->execute([$empresa,$proyecto,substr((string)($project['tipo_dato'] ?? 'evaluacion'),0,40),$result['estado'],'pendiente_revision',$inputJson,$resultJson]);
    $evaluationId = (int)$pdo->lastInsertId();
    $targetDir = __DIR__ . '/../storage/uploads/' . $evaluationId;
    if (!is_dir($targetDir) && !mkdir($targetDir, 0770, true) && !is_dir($targetDir)) throw new RuntimeException('No se pudo crear la carpeta privada de documentos.');
    foreach ($uploads as $file) {
        $stored = bin2hex(random_bytes(18)) . '.' . $file['ext'];
        $target = $targetDir . '/' . $stored;
        if (!move_uploaded_file($file['tmp'], $target)) throw new RuntimeException('No se pudo guardar uno de los documentos adjuntos.');
        $movedFiles[] = $target;
        $relative = 'storage/uploads/' . $evaluationId . '/' . $stored;
        $docStmt = $pdo->prepare('INSERT INTO documentos (evaluacion_id,nombre_original,nombre_guardado,ruta_relativa,mime_type,tamano_bytes) VALUES (?,?,?,?,?,?)');
        $docStmt->execute([$evaluationId,substr($file['original'],0,255),$stored,$relative,$file['mime'],$file['size']]);
    }
    $pdo->commit();

    echo json_encode(['ok'=>true,'id'=>$evaluationId,'resultado'=>publicResultView($result),'mensaje'=>'Análisis automático preliminar completado y enviado a la bandeja del investigador.'], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR);
} catch (JsonException $e) {
    if ($pdo instanceof PDO && $pdo->inTransaction()) $pdo->rollBack();
    foreach ($movedFiles as $file) if (is_file($file)) @unlink($file);
    http_response_code(400);
    echo json_encode(['ok'=>false,'error'=>'No se pudo procesar la información estructurada: ' . $e->getMessage()], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    if ($pdo instanceof PDO && $pdo->inTransaction()) $pdo->rollBack();
    foreach ($movedFiles as $file) if (is_file($file)) @unlink($file);
    http_response_code(422);
    echo json_encode(['ok'=>false,'error'=>$e->getMessage()], JSON_UNESCAPED_UNICODE);
}
