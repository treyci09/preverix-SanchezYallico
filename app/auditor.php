<?php
// app/auditor.php — Auditor determinista de vacíos (100% código sin IA, Día 5)

const FRASE_CIERRE_AUDITOR = 'Sin vacíos detectados en las fuentes registradas; esto no prueba que no existan otros cargos';

function evaluarEstadoCelda(string $aplicabilidad, array $afirmaciones): string {
    if ($aplicabilidad === 'No aplica') {
        return 'No aplica';
    }

    $vigentes = array_values(array_filter($afirmaciones, static function ($a) {
        return ($a['vigencia'] ?? '') !== 'histórico';
    }));

    if (count($vigentes) === 0) {
        return 'Sin evidencia';
    }

    foreach ($vigentes as $a) {
        $est = $a['estado_evidencia'] ?? '';
        $vig = $a['vigencia'] ?? '';
        if (
            in_array($est, ['Confirmado por el cliente', 'Corroborado por fuentes independientes'], true)
            && $vig === 'vigente con evidencia'
        ) {
            return 'Con evidencia del cliente';
        }
    }

    $soloSugeridas = true;
    foreach ($vigentes as $a) {
        $est = $a['estado_evidencia'] ?? '';
        if (!in_array($est, ['Sugerido por PREVERIX', 'Pendiente o en conflicto'], true)) {
            $soloSugeridas = false;
            break;
        }
    }
    if ($soloSugeridas) {
        return 'Solo sugerida';
    }

    return 'Evidencia parcial';
}

function construirVacioCelda(array $celda, string $estado): ?array {
    if (in_array($estado, ['No aplica', 'Con evidencia del cliente'], true)) {
        return null;
    }

    $nombreCelda = $celda['familia_funcional'] . ' — ' . $celda['nivel'];
    $consultaEs  = trim($celda['consulta_es'] ?? '');
    $consultaEn  = trim($celda['consulta_en'] ?? '');

    $motivos = [
        'Sin evidencia'     => 'Ninguna afirmación vigente apunta a un cargo registrado en esta familia y nivel.',
        'Solo sugerida'     => 'Todas las afirmaciones registradas están en estado «Sugerido por PREVERIX» o «Pendiente o en conflicto».',
        'Evidencia parcial' => 'Existen afirmaciones de tercero o declaradas por profesional, pero ninguna confirmada por el cliente vigente.',
    ];

    $accionBase = [
        'Sin evidencia'     => 'Buscar en fuentes oficiales del cliente y portal de proveedores cargos de ' . $nombreCelda . '.',
        'Solo sugerida'     => 'Verificar en documentos oficiales del cliente la existencia y vigencia del cargo sugerido en ' . $nombreCelda . '.',
        'Evidencia parcial' => 'Corroborar con documento oficial del cliente el cargo o vínculo reportado en ' . $nombreCelda . '.',
    ];

    $tarea = $accionBase[$estado];
    if ($consultaEs !== '') {
        $tarea .= ' Consulta prevista (ES): "' . $consultaEs . '".';
    }
    if ($consultaEn !== '') {
        $tarea .= ' Consulta prevista (EN): "' . $consultaEn . '".';
    }

    return [
        'celda'            => $nombreCelda,
        'familia_funcional'=> $celda['familia_funcional'],
        'nivel'            => $celda['nivel'],
        'estado'           => $estado,
        'motivo'           => $motivos[$estado],
        'tarea_correctiva' => $tarea,
    ];
}

function generarResumenAuditoria(array $celdasEvaluadas): array {
    $vacios = [];
    foreach ($celdasEvaluadas as $c) {
        if (!empty($c['vacio'])) {
            $vacios[] = $c['vacio'];
        }
    }

    $mensajeCierre = (count($vacios) === 0)
        ? FRASE_CIERRE_AUDITOR
        : 'Se detectaron ' . count($vacios) . ' vacío(s) en la matriz de investigación que requieren verificación.';

    return [
        'total_celdas'   => count($celdasEvaluadas),
        'total_vacios'   => count($vacios),
        'mensaje_cierre' => $mensajeCierre,
        'celdas'         => $celdasEvaluadas,
        'vacios'         => $vacios,
    ];
}

function auditarExpediente(PDO $pdo, int $expedienteId = 1): array {
    $stmtExp = $pdo->prepare('SELECT id, organizacion_id FROM expedientes WHERE id = ?');
    $stmtExp->execute([$expedienteId]);
    $exp = $stmtExp->fetch(PDO::FETCH_ASSOC);
    if (!$exp) {
        throw new RuntimeException("Expediente #{$expedienteId} no encontrado.");
    }
    $orgId = (int)$exp['organizacion_id'];

    $stmtCeldas = $pdo->prepare('SELECT * FROM celdas_matriz WHERE expediente_id = ? ORDER BY id ASC');
    $stmtCeldas->execute([$expedienteId]);
    $celdas = $stmtCeldas->fetchAll(PDO::FETCH_ASSOC);

    $stmtCargos = $pdo->prepare('SELECT * FROM cargos WHERE organizacion_id = ?');
    $stmtCargos->execute([$orgId]);
    $cargos = $stmtCargos->fetchAll(PDO::FETCH_ASSOC);

    $stmtAfirm = $pdo->query("SELECT * FROM afirmaciones WHERE sujeto_tipo = 'cargo' AND es_historico = 0");
    $afirmacionesCargo = $stmtAfirm->fetchAll(PDO::FETCH_ASSOC);

    $afirmPorCargo = [];
    foreach ($afirmacionesCargo as $a) {
        $afirmPorCargo[(int)$a['sujeto_id']][] = $a;
    }

    $evaluadas = [];
    foreach ($celdas as $celda) {
        $cargosCelda = array_values(array_filter($cargos, static function ($cg) use ($celda) {
            return $cg['familia_funcional'] === $celda['familia_funcional']
                && $cg['nivel'] === $celda['nivel'];
        }));

        $afirmCelda = [];
        foreach ($cargosCelda as $cg) {
            $cid = (int)$cg['id'];
            if (!empty($afirmPorCargo[$cid])) {
                foreach ($afirmPorCargo[$cid] as $af) {
                    $afirmCelda[] = $af;
                }
            }
        }

        $estado = evaluarEstadoCelda($celda['aplicabilidad'], $afirmCelda);
        $vacio  = construirVacioCelda($celda, $estado);

        $evaluadas[] = [
            'id'                => (int)$celda['id'],
            'familia_funcional' => $celda['familia_funcional'],
            'nivel'             => $celda['nivel'],
            'aplicabilidad'     => $celda['aplicabilidad'],
            'prioridad'         => $celda['prioridad'],
            'total_cargos'      => count($cargosCelda),
            'total_afirmaciones'=> count($afirmCelda),
            'estado_auditor'    => $estado,
            'cargos'            => $cargosCelda,
            'vacio'             => $vacio,
        ];
    }

    $resultado = generarResumenAuditoria($evaluadas);
    $resultado['expediente_id'] = $expedienteId;
    return $resultado;
}