<?php
declare(strict_types=1);

/** Reglas R1–R4 transcritas del apartado 7.4.1 del documento raíz. */
final class AdaptiveRules
{
    public static function band(int $level): string
    {
        // Operacionalización necesaria para ejecutar la escala ordinal 1–5:
        // 1–2 = bajo, 3 = moderado, 4–5 = alto. Debe confirmarse con el docente.
        if ($level <= 2) return 'bajo';
        if ($level === 3) return 'moderado';
        return 'alto';
    }

    public static function evaluate(array $levels, array $weights): array
    {
        foreach (['C1','C2','C3','C4'] as $code) {
            if (!isset($levels[$code]) || !is_int($levels[$code]) || $levels[$code] < 1 || $levels[$code] > 5) {
                throw new InvalidArgumentException("El nivel {$code} debe ser un entero de 1 a 5.");
            }
        }
        $b = [];
        foreach ($levels as $code => $value) $b[$code] = self::band($value);

        $rules = [];
        // R1: alta volatilidad + baja complejidad técnica.
        if ($b['C1'] === 'alto' && $b['C2'] === 'bajo') {
            $rules[] = [
                'codigo' => 'R1', 'nombre' => 'Ciclo ágil puro (Scrum/Kanban)',
                'condicion' => 'C1 alto (4–5) y C2 bajo (1–2)',
                'condicion_usuario' => 'Se prevén cambios frecuentes en los requisitos y la complejidad técnica es baja.',
                'criterios' => ['C1','C2'], 'alternativa' => 'adaptativa', 'tipo_hibrido' => null,
                'prescripcion' => 'Iteraciones de 1 a 2 semanas, entregas incrementales y participación frecuente del cliente.',
                'soporte' => 'Priorización continua del Product Backlog mediante historias de usuario.',
            ];
        }

        // R2: requisitos estables + presupuesto y plazo cerrados.
        if ($b['C1'] === 'bajo' && $b['C3'] === 'alto') {
            $rules[] = [
                'codigo' => 'R2', 'nombre' => 'Ciclo predictivo formal',
                'condicion' => 'C1 bajo (1–2) y C3 alto (4–5)',
                'condicion_usuario' => 'Los requisitos son estables y el presupuesto o el plazo tienen poca flexibilidad.',
                'criterios' => ['C1','C3'], 'alternativa' => 'predictiva', 'tipo_hibrido' => null,
                'prescripcion' => 'Definición completa del alcance y compuertas secuenciales de aprobación.',
                'soporte' => 'Matrices de trazabilidad documental y aprobación formal de entregables por hitos.',
            ];
        }

        // R3: alta volatilidad + alta criticidad arquitectónica.
        if ($b['C1'] === 'alto' && $b['C2'] === 'alto') {
            $rules[] = [
                'codigo' => 'R3', 'nombre' => 'Ciclo híbrido tipo A: arquitectura primero + sprints',
                'condicion' => 'C1 alto (4–5) y C2 alto (4–5)',
                'condicion_usuario' => 'Se prevén cambios frecuentes y la arquitectura técnica es compleja o crítica.',
                'criterios' => ['C1','C2'], 'alternativa' => 'hibrida', 'tipo_hibrido' => 'A',
                'prescripcion' => 'Fase previa de arquitectura (Sprint 0 o PreSprint) para definir la arquitectura base y los componentes principales, seguida de ciclos ágiles.',
                'soporte' => 'Diseño de arquitectura de referencia antes del desarrollo de historias de usuario.',
            ];
        }

        // R4: baja experiencia/capacidad del equipo.
        if ($b['C4'] === 'bajo') {
            $rules[] = [
                'codigo' => 'R4', 'nombre' => 'Ciclo híbrido tipo B: Scrum con supervisión formal',
                'condicion' => 'C4 bajo (1–2): poca experiencia/capacidad del equipo',
                'condicion_usuario' => 'El equipo tiene poca experiencia o capacidad para desarrollar el sistema.',
                'criterios' => ['C4'], 'alternativa' => 'hibrida', 'tipo_hibrido' => 'B',
                'prescripcion' => 'Iteraciones cortas complementadas con revisiones técnicas obligatorias de calidad y plantillas de diseño guiadas.',
                'soporte' => 'Sesiones de refinamiento asistido y revisión formal de código (Pair Programming o auditorías por sprint).',
            ];
        }

        $interpretation = self::combineRules($rules);
        foreach ($rules as &$rule) {
            $rule['pesos_ahp_relacionados'] = [];
            foreach ($rule['criterios'] as $criterion) $rule['pesos_ahp_relacionados'][$criterion] = $weights[$criterion] ?? null;
        }
        unset($rule);

        return [
            'reglas_activadas' => $rules,
            'numero_reglas_activadas' => count($rules),
            'bandas_aplicadas' => $b,
            'umbrales_operativos' => ['bajo' => '1–2', 'moderado' => '3', 'alto' => '4–5'],
            'recomendacion' => $interpretation,
            'nota' => 'Los umbrales numéricos 1–2, 3 y 4–5 son la operacionalización del prototipo para interpretar las condiciones cualitativas de la Tabla 5; deben confirmarse con el docente. Los pesos AHP se muestran junto a las reglas, pero el documento raíz no define una fórmula para alterar las condiciones IF–THEN mediante dichos pesos.',
        ];
    }

    private static function combineRules(array $rules): array
    {
        if (!$rules) return [
            'estado' => 'revision_requerida', 'alternativa' => null, 'tipo' => null,
            'titulo' => 'No se activó una regla específica',
            'detalle' => 'Las condiciones registradas no coinciden con R1, R2, R3 o R4. La decisión debe revisarse con el responsable del proyecto; no se fuerza una recomendación.',
        ];

        $codes = array_column($rules, 'codigo');
        $alternatives = array_unique(array_column($rules, 'alternativa'));
        if (count($alternatives) > 1) {
            return [
                'estado' => 'conflicto_entre_reglas', 'alternativa' => null, 'tipo' => null,
                'titulo' => 'Revisión especializada requerida',
                'detalle' => 'Se activaron reglas con prescripciones diferentes (' . implode(', ', $codes) . '). El prototipo muestra todas las prescripciones, pero no selecciona una por encima de otra porque el documento raíz no define una prioridad de precedencia entre reglas.',
            ];
        }
        $alternative = $alternatives[0];
        $hybridTypes = array_values(array_filter(array_unique(array_column($rules, 'tipo_hibrido'))));
        if ($alternative === 'hibrida' && count($hybridTypes) > 1) {
            return [
                'estado' => 'conflicto_entre_variantes_hibridas', 'alternativa' => 'hibrida', 'tipo' => null,
                'titulo' => 'Se activaron las variantes híbridas A y B',
                'detalle' => 'Las reglas activadas proponen dos variantes híbridas distintas (' . implode(', ', $codes) . '). El documento raíz no define cómo combinarlas, por lo que el prototipo muestra ambas prescripciones y solicita revisión especializada.',
            ];
        }
        $type = $hybridTypes[0] ?? null;
        $title = $alternative === 'predictiva' ? 'Recomendación: enfoque predictivo formal'
            : ($alternative === 'adaptativa' ? 'Recomendación: enfoque adaptativo (Scrum/Kanban)'
            : 'Recomendación: enfoque híbrido' . ($type ? ' tipo ' . $type : ''));
        $detail = 'La recomendación se basa en las condiciones registradas para el proyecto. Revise las prescripciones y sus prácticas de soporte antes de aprobar la planificación.';
        return ['estado' => 'recomendacion_por_reglas', 'alternativa' => $alternative, 'tipo' => $type, 'titulo' => $title, 'detalle' => $detail];
    }
}
