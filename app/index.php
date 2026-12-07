<?php
require_once __DIR__ . '/db.php';
$pdo = getPDO();
$mensaje = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pais   = trim($_POST['pais'] ?? '');
    $oferta = trim($_POST['oferta'] ?? '');
    $objetivo = trim($_POST['objetivo'] ?? '');
    $ruta   = trim($_POST['ruta'] ?? '');
    $prof   = trim($_POST['decision_profundidad'] ?? '');
    $modo   = trim($_POST['decision_modo'] ?? '');
    $rep    = trim($_POST['decision_reporte'] ?? '');

    if ($pais === '' || $oferta === '' || $objetivo === '' || $ruta === '') {
        $error = 'Todos los campos del expediente (país, oferta, objetivo y ruta) son obligatorios.';
    } else {
        $stmt = $pdo->prepare("UPDATE expedientes SET pais = ?, oferta = ?, objetivo = ?, ruta = ?, decision_profundidad = ?, decision_modo = ?, decision_reporte = ? WHERE id = 1");
        $stmt->execute([$pais, $oferta, $objetivo, $ruta, $prof, $modo, $rep]);
        $mensaje = 'Expediente comercial actualizado correctamente.';
    }
}

$exp = $pdo->query("SELECT e.*, o.razon_social, o.nombre_comercial, o.alias_es, o.alias_en, o.dominio_oficial
                    FROM expedientes e JOIN organizaciones o ON e.organizacion_id = o.id WHERE e.id = 1")->fetch();

$totCargos = $pdo->query("SELECT COUNT(*) FROM cargos")->fetchColumn();
$totPersonas = $pdo->query("SELECT COUNT(*) FROM personas")->fetchColumn();
$totFuentes = $pdo->query("SELECT COUNT(*) FROM fuentes")->fetchColumn();
$totAfirm = $pdo->query("SELECT COUNT(*) FROM afirmaciones WHERE es_historico = 0")->fetchColumn();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>PREVERIX — P1 Ficha de Expediente</title>
    <link rel="stylesheet" href="estilos.css">
</head>
<body>
<header>
    <h1>PREVERIX PMV · Inteligencia Comercial B2B</h1>
    <nav>
        <a href="index.php" class="active">P1. Expediente</a>
        <a href="directorio.php">P2. Directorio y Mapa</a>
        <a href="afirmacion.php">P4. Registrar / Corregir Evidencia</a>
    </nav>
</header>

<div class="container">
    <?php if ($mensaje): ?><div class="alert-ok"><?= e($mensaje) ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert-err"><?= e($error) ?></div><?php endif; ?>

    <div class="grid-4">
        <div class="card"><strong>Cargos mapeados</strong><div style="font-size:1.6rem;color:#1b365d;"><?= (int)$totCargos ?></div></div>
        <div class="card"><strong>Personas (DEMO)</strong><div style="font-size:1.6rem;color:#1b365d;"><?= (int)$totPersonas ?></div></div>
        <div class="card"><strong>Fuentes registradas</strong><div style="font-size:1.6rem;color:#1b365d;"><?= (int)$totFuentes ?></div></div>
        <div class="card"><strong>Afirmaciones vigentes</strong><div style="font-size:1.6rem;color:#0f766e;"><?= (int)$totAfirm ?></div></div>
    </div>

    <div class="card">
        <h2>P1. Ficha del Expediente Único del Caso</h2>
        <p class="muted">
            <strong>Cliente objetivo:</strong> <?= e($exp['razon_social']) ?> (<?= e($exp['alias_es']) ?> / <?= e($exp['alias_en']) ?>) ·
            <strong>Dominio oficial:</strong> <a href="https://www.<?= e($exp['dominio_oficial']) ?>" target="_blank"><?= e($exp['dominio_oficial']) ?></a>
        </p>

        <form method="POST">
            <div class="grid-2">
                <div>
                    <label>País de operación *</label>
                    <input type="text" name="pais" value="<?= e($exp['pais']) ?>" required>
                </div>
                <div>
                    <label>Ruta objetivo *</label>
                    <select name="ruta" required>
                        <option value="R00" <?= $exp['ruta']==='R00'?'selected':'' ?>>R00 — Conocer la organización</option>
                        <option value="R01" <?= $exp['ruta']==='R01'?'selected':'' ?>>R01 — Primera solicitud de cotización (RFQ) oficial</option>
                    </select>
                </div>
            </div>

            <label>Oferta comercial (Productos / Servicios) *</label>
            <input type="text" name="oferta" value="<?= e($exp['oferta']) ?>" required>

            <label>Objetivo comercial del expediente *</label>
            <textarea name="objetivo" required><?= e($exp['objetivo']) ?></textarea>

            <h3>Decisiones de diseño del caso (D0)</h3>
            <div class="grid-2">
                <div>
                    <label>Profundidad de investigación</label>
                    <input type="text" name="decision_profundidad" value="<?= e($exp['decision_profundidad']) ?>">
                </div>
                <div>
                    <label>Modo de construcción</label>
                    <input type="text" name="decision_modo" value="<?= e($exp['decision_modo']) ?>">
                </div>
            </div>
            <label>Formato de salida</label>
            <input type="text" name="decision_reporte" value="<?= e($exp['decision_reporte']) ?>">

            <button type="submit" class="btn">Guardar cambios del expediente</button>
        </form>
    </div>
</div>
</body>
</html>