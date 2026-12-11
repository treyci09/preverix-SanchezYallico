<?php

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/auditor.php';

$pdo = new PDO(
    "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME . ";charset=utf8mb4",
    DB_USER,
    DB_PASS,
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
);

$expedienteId = isset($_GET['exp']) ? (int)$_GET['exp'] : 1;
$simularTodoCubierto = isset($_GET['simular_cubierto']) && $_GET['simular_cubierto'] === '1';

$auditoria = auditarExpediente($pdo, $expedienteId);

// Modo demostración A2: simula que todas las celdas aplicables tienen evidencia del cliente
if ($simularTodoCubierto) {
    $celdasSim = [];
    foreach ($auditoria['celdas'] as $c) {
        if ($c['estado_auditor'] !== 'No aplica') {
            $c['estado_auditor'] = 'Con evidencia del cliente';
            $c['vacio'] = null;
        }
        $celdasSim[] = $c;
    }
    $auditoria = generarResumenAuditoria($celdasSim);
    $auditoria['expediente_id'] = $expedienteId;
}

$familias = ['Compras de bienes', 'Materiales y almacenes', 'Mantenimiento e ingeniería'];
$niveles  = ['Dirección', 'Jefatura', 'Operación y compras'];

$grid = [];
foreach ($auditoria['celdas'] as $c) {
    $grid[$c['familia_funcional']][$c['nivel']] = $c;
}

$colores = [
    'No aplica'                 => '#e2e8f0',
    'Sin evidencia'             => '#fee2e2',
    'Solo sugerida'             => '#fef3c7',
    'Evidencia parcial'         => '#dbeafe',
    'Con evidencia del cliente' => '#dcfce7',
];

$bordes = [
    'No aplica'                 => '#94a3b8',
    'Sin evidencia'             => '#ef4444',
    'Solo sugerida'             => '#f59e0b',
    'Evidencia parcial'         => '#3b82f6',
    'Con evidencia del cliente' => '#22c55e',
];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>PREVERIX — Mapa Familia × Nivel y Auditor de Vacíos</title>
    <style>
        body { font-family: system-ui, -apple-system, sans-serif; margin: 24px; background: #f8fafc; color: #0f172a; }
        .topbar { display: flex; justify-content: space-between; align-items: center; margin-bottom: 18px; flex-wrap: wrap; gap: 10px; }
        .btn { padding: 8px 14px; border-radius: 6px; text-decoration: none; font-weight: 600; font-size: 14px; border: 1px solid #cbd5e1; background: #fff; color: #0f172a; }
        .btn-primary { background: #1d4ed8; color: #fff; border-color: #1d4ed8; }
        .banner-cierre { padding: 14px 18px; border-radius: 8px; margin-bottom: 20px; font-weight: 600; border-left: 5px solid #1d4ed8; background: #eff6ff; }
        .banner-ok { border-left-color: #16a34a; background: #dcfce7; color: #14532d; }
        table.matriz { width: 100%; border-collapse: collapse; background: #fff; margin-bottom: 24px; box-shadow: 0 1px 3px rgba(0,0,0,.08); }
        table.matriz th, table.matriz td { border: 1px solid #cbd5e1; padding: 12px; vertical-align: top; width: 25%; }
        table.matriz th { background: #1e293b; color: #fff; text-align: left; }
        .celda-box { border-radius: 8px; padding: 10px; border-left: 5px solid #64748b; }
        .badge { display: inline-block; padding: 2px 8px; border-radius: 999px; font-size: 12px; font-weight: 700; background: rgba(255,255,255,.85); }
        .sim-tag { display: inline-block; background: #f1f5f9; border: 1px solid #94a3b8; color: #334155; font-size: 11px; padding: 1px 6px; border-radius: 4px; margin-left: 4px; }
        details { margin-top: 8px; font-size: 13px; }
        summary { cursor: pointer; font-weight: 600; color: #1e40af; }
        .vacio-card { background: #fff; border: 1px solid #e2e8f0; border-left: 5px solid #ef4444; border-radius: 8px; padding: 12px 16px; margin-bottom: 12px; }
    </style>
</head>
<body>
    <div class="topbar">
        <div>
            <h1 style="margin:0;">Mapa de Cobertura Familia × Nivel</h1>
            <small>Auditor determinista sin IA · Expediente #<?= htmlspecialchars((string)$expedienteId) ?></small>
        </div>
        <div style="display:flex; gap:8px; flex-wrap:wrap;">
            <a class="btn" href="mapa.php?exp=<?= $expedienteId ?>">Auditoría real</a>
            <a class="btn" href="mapa.php?exp=<?= $expedienteId ?>&simular_cubierto=1">Simular todo cubierto (Prueba A2)</a>
            <a class="btn btn-primary" href="agente.php?exp=<?= $expedienteId ?>">Ir al Agente Estratega R01 →</a>
            <a class="btn" href="reporte.php?exp=<?= $expedienteId ?>">Reporte R01 (PDF)</a>
        </div>
    </div>

    <div class="banner-cierre <?= $auditoria['total_vacios'] === 0 ? 'banner-ok' : '' ?>">
        <?= htmlspecialchars($auditoria['mensaje_cierre']) ?>
    </div>

    <table class="matriz">
        <thead>
            <tr>
                <th>Familia funcional \ Nivel</th>
                <?php foreach ($niveles as $niv): ?>
                    <th><?= htmlspecialchars($niv) ?></th>
                <?php endforeach; ?>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($familias as $fam): ?>
                <tr>
                    <th style="background:#334155;"><?= htmlspecialchars($fam) ?></th>
                    <?php foreach ($niveles as $niv):
                        $c = $grid[$fam][$niv] ?? null;
                        $est = $c ? $c['estado_auditor'] : 'Sin evidencia';
                        $bg  = $colores[$est] ?? '#f1f5f9';
                        $bd  = $bordes[$est] ?? '#64748b';
                    ?>
                        <td>
                            <div class="celda-box" style="background: <?= $bg ?>; border-left-color: <?= $bd ?>;">
                                <div style="display:flex; justify-content:space-between; align-items:center;">
                                    <span class="badge"><?= htmlspecialchars($est) ?></span>
                                    <small><strong><?= htmlspecialchars($c['prioridad'] ?? 'P1') ?></strong></small>
                                </div>
                                <p style="margin:8px 0 4px; font-size:13px;">
                                    Cargos: <strong><?= (int)($c['total_cargos'] ?? 0) ?></strong> ·
                                    Afirmaciones: <strong><?= (int)($c['total_afirmaciones'] ?? 0) ?></strong>
                                </p>
                                <?php if (!empty($c['cargos'])): ?>
                                    <details>
                                        <summary>Ver cargos (<?= count($c['cargos']) ?>)</summary>
                                        <ul style="padding-left:16px; margin:6px 0;">
                                            <?php foreach ($c['cargos'] as $cg): ?>
                                                <li>
                                                    <strong><?= htmlspecialchars($cg['codigo_registro']) ?></strong>:
                                                    <?= htmlspecialchars($cg['titulo_original']) ?>
                                                    <?php if (!empty($cg['titulo_traduccion'])): ?>
                                                        (<em><?= htmlspecialchars($cg['titulo_traduccion']) ?></em>)
                                                    <?php endif; ?>
                                                    <span class="sim-tag">Simulado</span>
                                                </li>
                                            <?php endforeach; ?>
                                        </ul>
                                    </details>
                                <?php endif; ?>
                            </div>
                        </td>
                    <?php endforeach; ?>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <h2>Vacíos detectados y tareas correctivas (<?= (int)$auditoria['total_vacios'] ?>)</h2>
    <?php if (empty($auditoria['vacios'])): ?>
        <p>No hay vacíos pendientes en este momento.</p>
    <?php else: ?>
        <?php foreach ($auditoria['vacios'] as $v): ?>
            <div class="vacio-card">
                <strong><?= htmlspecialchars($v['celda']) ?></strong> — <em><?= htmlspecialchars($v['estado']) ?></em>
                <p style="margin:6px 0;"><?= htmlspecialchars($v['motivo']) ?></p>
                <p style="margin:0; font-size:13px; color:#1e3a8a;"><strong>Tarea correctiva:</strong> <?= htmlspecialchars($v['tarea_correctiva']) ?></p>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</body>
</html>