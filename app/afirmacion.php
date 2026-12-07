<?php
require_once __DIR__ . '/db.php';
$pdo = getPDO();

$mensaje = '';
$error = '';
$corregirId = isset($_GET['corregir_id']) ? (int)$_GET['corregir_id'] : 0;
$previa = null;

if ($corregirId > 0) {
    $stmt = $pdo->prepare("SELECT * FROM afirmaciones WHERE id = ?");
    $stmt->execute([$corregirId]);
    $previa = $stmt->fetch();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $modo       = $_POST['modo'] ?? 'crear';
    $fuenteId   = (int)($_POST['fuente_id'] ?? 0);
    $sujetoTipo = $_POST['sujeto_tipo'] ?? '';
    $sujetoId   = (int)($_POST['sujeto_id'] ?? 0);
    $atributo   = trim($_POST['atributo'] ?? '');
    $valor      = trim($_POST['valor'] ?? '');
    $estadoEv   = $_POST['estado_evidencia'] ?? '';
    $vigencia   = $_POST['vigencia'] ?? '';

    // Validación INV-1: fuente_id obligatorio y existente
    $chkFuente = $pdo->prepare("SELECT id, fecha_dato FROM fuentes WHERE id = ?");
    $chkFuente->execute([$fuenteId]);
    $fuenteRow = $chkFuente->fetch();

    if (!$fuenteRow) {
        $error = 'Invariante INV-1 bloqueado: Debe seleccionar una fuente documental válida antes de guardar la afirmación.';
    } elseif ($atributo === '' || $valor === '' || $sujetoId <= 0) {
        $error = 'Complete todos los campos obligatorios (sujeto, atributo y valor).';
    } else {
        // Regla INV-4 / INV-5: si la fuente no tiene fecha_dato, vigencia no puede ser vigente con evidencia sin revisión
        if ($fuenteRow['fecha_dato'] === null && $vigencia === 'vigente con evidencia') {
            $vigencia = 'vigencia pendiente';
        }

        if ($modo === 'corregir' && isset($_POST['anterior_id'])) {
            $antId = (int)$_POST['anterior_id'];
            $stmtAnt = $pdo->prepare("SELECT * FROM afirmaciones WHERE id = ?");
            $stmtAnt->execute([$antId]);
            $ant = $stmtAnt->fetch();

            if ($ant) {
                $pdo->beginTransaction();
                // INV-6: No sobrescribir valor; marcar versión anterior como histórico e insertar versión + 1
                $upd = $pdo->prepare("UPDATE afirmaciones SET es_historico = 1, vigencia = 'histórico' WHERE id = ?");
                $upd->execute([$ant['id']]);

                $ins = $pdo->prepare("INSERT INTO afirmaciones (fuente_id, sujeto_tipo, sujeto_id, atributo, valor, estado_evidencia, vigencia, version, es_historico)
                                      VALUES (?, ?, ?, ?, ?, ?, ?, ?, 0)");
                $ins->execute([
                    $fuenteId,
                    $ant['sujeto_tipo'],
                    $ant['sujeto_id'],
                    $ant['atributo'],
                    $valor,
                    $estadoEv,
                    $vigencia,
                    (int)$ant['version'] + 1
                ]);
                $pdo->commit();
                $mensaje = 'Corrección guardada como versión v' . ((int)$ant['version'] + 1) . '. La versión anterior quedó preservada como histórica (INV-6).';
            }
        } else {
            $ins = $pdo->prepare("INSERT INTO afirmaciones (fuente_id, sujeto_tipo, sujeto_id, atributo, valor, estado_evidencia, vigencia, version, es_historico)
                                  VALUES (?, ?, ?, ?, ?, ?, ?, 1, 0)");
            $ins->execute([$fuenteId, $sujetoTipo, $sujetoId, $atributo, $valor, $estadoEv, $vigencia]);
            $mensaje = 'Nueva afirmación registrada con respaldo documental verificable (INV-1).';
        }
    }
}

$fuentes = $pdo->query("SELECT id, codigo_registro, tipo_fuente, autor, fecha_dato, es_simulado FROM fuentes ORDER BY id")->fetchAll();
$cargos  = $pdo->query("SELECT id, codigo_registro, titulo_original FROM cargos ORDER BY id")->fetchAll();
$personas = $pdo->query("SELECT id, codigo_demo, nombre_ficticio FROM personas ORDER BY id")->fetchAll();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>PREVERIX — P4 Registrar o Corregir Afirmación</title>
    <link rel="stylesheet" href="estilos.css">
</head>
<body>
<header>
    <h1>PREVERIX PMV · Inteligencia Comercial B2B</h1>
    <nav>
        <a href="index.php">P1. Expediente</a>
        <a href="directorio.php">P2. Directorio y Mapa</a>
        <a href="afirmacion.php" class="active">P4. Registrar / Corregir Evidencia</a>
    </nav>
</header>

<div class="container">
    <?php if ($mensaje): ?><div class="alert-ok"><?= e($mensaje) ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert-err"><?= e($error) ?></div><?php endif; ?>

    <div class="card">
        <h2><?= $previa ? 'P4. Corregir Afirmación Existente (Genera Versión v' . ((int)$previa['version'] + 1) . ' sin Sobrescribir)' : 'P4. Registrar Nueva Afirmación con Fuente Obligatoria (INV-1)' ?></h2>

        <form method="POST">
            <input type="hidden" name="modo" value="<?= $previa ? 'corregir' : 'crear' ?>">
            <?php if ($previa): ?>
                <input type="hidden" name="anterior_id" value="<?= (int)$previa['id'] ?>">
                <input type="hidden" name="sujeto_tipo" value="<?= e($previa['sujeto_tipo']) ?>">
                <input type="hidden" name="sujeto_id" value="<?= (int)$previa['sujeto_id'] ?>">
                <div class="alert-err" style="background:#f3f4f6;border-color:#d1d5db;color:#1f2937;">
                    <strong>Valor anterior (v<?= (int)$previa['version'] ?>):</strong> <?= e($previa['valor']) ?><br>
                    <span class="muted">Al guardar, este registro pasará automáticamente a estado «histórico» sin perder su contenido (INV-6).</span>
                </div>
            <?php endif; ?>

            <label>Fuente documental de respaldo (Obligatoria — INV-1) *</label>
            <select name="fuente_id" required>
                <option value="">-- Seleccione una fuente verificada --</option>
                <?php foreach ($fuentes as $f): ?>
                    <option value="<?= (int)$f['id'] ?>" <?= ($previa && (int)$previa['fuente_id']===(int)$f['id'])?'selected':'' ?>>
                        <?= e($f['codigo_registro']) ?> · <?= e($f['tipo_fuente']) ?> (<?= e($f['autor']) ?>) <?= $f['es_simulado'] ? '[SIMULADO]' : '' ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <?php if (!$previa): ?>
            <div class="grid-2">
                <div>
                    <label>Tipo de sujeto *</label>
                    <select name="sujeto_tipo" required>
                        <option value="cargo">Cargo</option>
                        <option value="persona">Persona (DEMO)</option>
                        <option value="organizacion">Organización (Minera Las Bambas)</option>
                    </select>
                </div>
                <div>
                    <label>ID del sujeto (1 = Org, o el ID de Cargo/Persona) *</label>
                    <select name="sujeto_id" required>
                        <option value="1">ID 1 — Organización: Minera Las Bambas S.A.</option>
                        <?php foreach ($cargos as $c): ?>
                            <option value="<?= (int)$c['id'] ?>">Cargo ID <?= (int)$c['id'] ?> — <?= e($c['codigo_registro']) ?>: <?= e($c['titulo_original']) ?></option>
                        <?php endforeach; ?>
                        <?php foreach ($personas as $p): ?>
                            <option value="<?= (int)$p['id'] ?>">Persona ID <?= (int)$p['id'] ?> — <?= e($p['codigo_demo']) ?>: <?= e($p['nombre_ficticio']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <?php endif; ?>

            <label>Atributo *</label>
            <input type="text" name="atributo" value="<?= $previa ? e($previa['atributo']) : '' ?>" <?= $previa ? 'readonly' : '' ?> placeholder="Ej: canal_homologacion, rol_especificacion" required>

            <label>Valor de la afirmación *</label>
            <textarea name="valor" required><?= $previa ? e($previa['valor']) : '' ?></textarea>

            <div class="grid-2">
                <div>
                    <label>Estado de evidencia (INV-5) *</label>
                    <select name="estado_evidencia" required>
                        <?php foreach ([
                            'Confirmado por el cliente',
                            'Declarado por el profesional',
                            'Corroborado por fuentes independientes',
                            'Reportado por tercero',
                            'Sugerido por PREVERIX',
                            'Pendiente o en conflicto',
                            'Validado por el usuario'
                        ] as $est): ?>
                            <option value="<?= e($est) ?>" <?= ($previa && $previa['estado_evidencia']===$est)?'selected':'' ?>><?= e($est) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label>Vigencia *</label>
                    <select name="vigencia" required>
                        <option value="vigente con evidencia">vigente con evidencia</option>
                        <option value="vigencia pendiente">vigencia pendiente</option>
                    </select>
                </div>
            </div>

            <button type="submit" class="btn"><?= $previa ? 'Guardar como nueva versión' : 'Guardar afirmación' ?></button>
        </form>
    </div>
</div>
</body>
</html>