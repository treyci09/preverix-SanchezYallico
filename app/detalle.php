<?php
require_once __DIR__ . '/db.php';
$pdo = getPDO();

$tipo = $_GET['tipo'] ?? 'cargo';
$id   = (int)($_GET['id'] ?? 1);

if (!in_array($tipo, ['organizacion', 'cargo', 'persona', 'vinculo'], true)) {
    $tipo = 'cargo';
}

$entidad = null;
if ($tipo === 'cargo') {
    $stmt = $pdo->prepare("SELECT * FROM cargos WHERE id = ?");
    $stmt->execute([$id]);
    $entidad = $stmt->fetch();
} elseif ($tipo === 'persona') {
    $stmt = $pdo->prepare("SELECT * FROM personas WHERE id = ?");
    $stmt->execute([$id]);
    $entidad = $stmt->fetch();
}

$afStmt = $pdo->prepare("SELECT a.*, f.codigo_registro AS fuente_cod, f.tipo_fuente, f.url_o_documento, f.autor, f.fecha_dato, f.fecha_consulta, f.es_simulado AS fuente_simulada
                         FROM afirmaciones a
                         JOIN fuentes f ON a.fuente_id = f.id
                         WHERE a.sujeto_tipo = ? AND a.sujeto_id = ?
                         ORDER BY a.atributo ASC, a.version DESC");
$afStmt->execute([$tipo, $id]);
$afirmaciones = $afStmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>PREVERIX — P3 Detalle con Evidencia</title>
    <link rel="stylesheet" href="estilos.css">
</head>
<body>
<header>
    <h1>PREVERIX PMV · Inteligencia Comercial B2B</h1>
    <nav>
        <a href="index.php">P1. Expediente</a>
        <a href="directorio.php">P2. Directorio y Mapa</a>
        <a href="afirmacion.php">P4. Registrar / Corregir Evidencia</a>
    </nav>
</header>

<div class="container">
    <div class="card">
        <a href="directorio.php" class="muted">← Volver al directorio</a>
        <?php if ($tipo === 'cargo' && $entidad): ?>
            <h2>Detalle del Cargo: <?= e($entidad['codigo_registro']) ?> · <?= e($entidad['titulo_original']) ?></h2>
            <p>
                <strong>Familia:</strong> <?= e($entidad['familia_funcional']) ?> |
                <strong>Nivel:</strong> <?= e($entidad['nivel']) ?> |
                <strong>Idioma título:</strong> <?= e($entidad['idioma_titulo']) ?>
                <?php if ($entidad['titulo_traduccion']): ?>
                    | <strong>Traducción:</strong> <?= e($entidad['titulo_traduccion']) ?>
                <?php endif; ?>
            </p>
        <?php elseif ($tipo === 'persona' && $entidad): ?>
            <h2>Detalle de Persona: <?= e($entidad['codigo_demo']) ?> · <?= e($entidad['nombre_ficticio']) ?> <span class="badge badge-demo">Simulado</span></h2>
            <p class="muted">Nota de privacidad (INV-8 / Ley N.° 29733): Registro simulado sin datos de correo electrónico ni teléfono personal.</p>
        <?php else: ?>
            <h2>Registro no encontrado</h2>
        <?php endif; ?>

        <h3>Afirmaciones, Trazabilidad de Fuente e Historial Versionado (INV-1, INV-4, INV-5, INV-6)</h3>
        <table>
            <thead>
                <tr>
                    <th>Atributo</th>
                    <th>Valor</th>
                    <th>Estado y Vigencia</th>
                    <th>Versión</th>
                    <th>Fuente Documental y Fechas (INV-4)</th>
                    <th>Acción</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($afirmaciones as $a): ?>
                <tr style="<?= $a['es_historico'] ? 'background:#f9fafb;opacity:0.78;' : '' ?>">
                    <td><strong><?= e($a['atributo']) ?></strong></td>
                    <td><?= e($a['valor']) ?></td>
                    <td>
                        <?= badgeEstado($a['estado_evidencia']) ?><br>
                        <div style="margin-top:4px;"><?= badgeVigencia($a['vigencia']) ?></div>
                    </td>
                    <td>
                        <strong>v<?= (int)$a['version'] ?></strong>
                        <?= $a['es_historico'] ? '<span class="badge badge-hist">Histórico</span>' : '<span class="badge badge-ok">Activa</span>' ?>
                    </td>
                    <td>
                        <strong><?= e($a['fuente_cod']) ?></strong> (<?= e($a['tipo_fuente']) ?>)
                        <?php if ($a['fuente_simulada']): ?><span class="badge badge-demo">Simulado</span><?php endif; ?><br>
                        <a href="<?= e($a['url_o_documento']) ?>" target="_blank"><?= e($a['url_o_documento']) ?></a><br>
                        <span class="muted">
                            Fecha del dato: <strong><?= $a['fecha_dato'] ? e($a['fecha_dato']) : 'No especificada (NULL)' ?></strong> |
                            Fecha consulta: <strong><?= e($a['fecha_consulta']) ?></strong>
                        </span>
                    </td>
                    <td>
                        <?php if (!$a['es_historico']): ?>
                            <a href="afirmacion.php?corregir_id=<?= (int)$a['id'] ?>" class="btn btn-sec">Corregir (Nueva versión)</a>
                        <?php else: ?>
                            <span class="muted">Inmutable (INV-6)</span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
</body>
</html>