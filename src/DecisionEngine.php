<?php
declare(strict_types=1);

require_once __DIR__ . '/AhpEngine.php';
require_once __DIR__ . '/AdaptiveRules.php';

final class DecisionEngine
{
    public const CRITERIA = [
        'C1' => 'Volatilidad de los requisitos',
        'C2' => 'Complejidad y criticidad de la arquitectura técnica',
        'C3' => 'Restricciones de costo y tiempo',
        'C4' => 'Capacidad y experiencia del equipo de trabajo',
    ];

    /**
     * Ejecuta el cálculo AHP interno independientemente de que la IA haya podido
     * clasificar los cuatro criterios. Los pesos provienen exclusivamente de la
     * matriz de juicios de especialistas guardada por el investigador.
     */
    public static function calculateAHP(array $ahpConfig): array
    {
        $labels = array_keys(self::CRITERIA);
        $comparisons = $ahpConfig['comparaciones'] ?? [];
        $matrix = AhpEngine::buildCriteriaMatrix($labels, $comparisons);
        $calculation = AhpEngine::priorities($matrix);
        $weights = array_combine($labels, $calculation['weights']);
        $isDemo = ($ahpConfig['estado'] ?? 'demostracion_pendiente') !== 'validada';

        return [
            'metodo_pesos' => $calculation['method'],
            'comparaciones_criterios' => $comparisons,
            'matriz' => $calculation['matrix'],
            'sumas_columnas' => $calculation['column_sums'],
            'matriz_normalizada' => $calculation['normalized_matrix'],
            'pesos' => $weights,
            'lambda_max' => $calculation['lambda_max'],
            'ci' => $calculation['ci'],
            'ri' => $calculation['ri'],
            'cr' => $calculation['cr'],
            'consistente' => $calculation['consistent'],
            'umbral' => AhpEngine::CR_THRESHOLD,
            'fuente_juicios' => $ahpConfig['fuente'] ?? 'No especificada',
            'numero_evaluadores' => (int)($ahpConfig['evaluadores'] ?? 0),
            'estado_configuracion' => $ahpConfig['estado'] ?? 'demostracion_pendiente',
            'provisional' => $isDemo,
        ];
    }

    public static function calculate(array $project, array $ahpConfig, array $documents = []): array
    {
        foreach (['empresa','proyecto','objetivo','descripcion','contexto_proyecto'] as $field) {
            if (!isset($project[$field]) || (is_string($project[$field]) && trim($project[$field]) === '')) {
                throw new InvalidArgumentException("Complete el campo obligatorio: {$field}.");
            }
        }
        $levels = $project['contexto_proyecto'];
        $evidence = $project['evidencias'] ?? [];
        $normalizedLevels = [];
        $criterionRows = [];
        foreach (self::CRITERIA as $code => $name) {
            $value = $levels[$code] ?? null;
            if (!is_numeric($value) || (int)$value < 1 || (int)$value > 5 || (string)(int)$value !== (string)$value) {
                throw new InvalidArgumentException("Seleccione un nivel entero de 1 a 5 para {$name}.");
            }
            $value = (int)$value;
            $normalizedLevels[$code] = $value;
            $criterionRows[$code] = [
                'codigo' => $code,
                'nombre' => $name,
                'nivel' => $value,
                'clasificacion' => self::levelName($value),
                'evidencia' => trim((string)($evidence[$code] ?? '')),
            ];
        }

        $ahpBlock = self::calculateAHP($ahpConfig);
        $isDemo = (bool)$ahpBlock['provisional'];
        $rules = null;
        if ($ahpBlock['consistente']) {
            $rules = AdaptiveRules::evaluate($normalizedLevels, $ahpBlock['pesos']);
        }

        $warnings = [];
        if (!$ahpBlock['consistente']) {
            $warnings[] = 'La configuración interna de ponderaciones no superó la verificación de consistencia. No se activó una prescripción; revise los juicios de especialistas.';
        }
        if ($isDemo) {
            $warnings[] = 'El sistema está en modo de demostración. La matriz AHP debe sustituirse por juicios fundamentados de especialistas antes de presentar resultados como investigación.';
        }
        if ($rules && $rules['recomendacion']['estado'] === 'conflicto_entre_reglas') {
            $warnings[] = 'Hay reglas con prescripciones distintas. El motor no fuerza una metodología única; requiere revisión especializada.';
        }
        if ($rules && $rules['recomendacion']['estado'] === 'revision_requerida') {
            $warnings[] = 'No se activó una condición predefinida para el perfil registrado. Se necesita revisión del responsable del proyecto.';
        }

        return [
            'metadatos' => [
                'empresa' => trim((string)$project['empresa']),
                'proyecto' => trim((string)$project['proyecto']),
                'objetivo' => trim((string)$project['objetivo']),
                'tipo_dato' => (string)($project['tipo_dato'] ?? 'evaluacion'),
                'descripcion' => trim((string)$project['descripcion']),
            ],
            'criterios' => $criterionRows,
            'ahp' => $ahpBlock,
            'reglas_adaptativas' => $rules,
            'documentos_adjuntos' => $documents,
            'advertencias' => $warnings,
            'estado' => !$ahpBlock['consistente'] ? 'requiere_revision_ahp'
                : ($isDemo ? 'demostracion_pendiente_de_juicios' : (in_array(($rules['recomendacion']['estado'] ?? ''), ['conflicto_entre_reglas','conflicto_entre_variantes_hibridas'], true) ? 'revision_por_conflicto' : (($rules['recomendacion']['estado'] ?? '') === 'revision_requerida' ? 'revision_requerida' : 'evaluacion_calculada'))),
            'alcance' => 'El motor calcula AHP con la matriz de juicios de especialistas y aplica las reglas R1–R4 cuando la lectura del proyecto contiene niveles suficientes. No calcula porcentajes de mezcla entre prácticas predictivas y adaptativas.',
        ];
    }

    public static function levelName(int $level): string
    {
        return [1 => 'Muy bajo', 2 => 'Bajo', 3 => 'Moderado', 4 => 'Alto', 5 => 'Crítico / Muy alto'][$level] ?? 'No definido';
    }
}
