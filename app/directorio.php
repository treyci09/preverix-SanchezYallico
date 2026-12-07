<?php
require_once __DIR__ . '/db.php';
$pdo = getPDO();

$fFamilia = $_GET['familia'] ?? '';
$fNivel   = $_GET['nivel'] ?? '';
$fEstado  = $_GET['estado'] ?? '';
$fVigencia = $_GET['vigencia'] ?? '';

$sqlCargos = "SELECT c.*,
    (SELECT COUNT(*) FROM afirmaciones a WHERE a.sujeto_tipo = 'cargo' AND a.sujeto_id = c.id AND a.es_historico = 0) AS total_afirm
    FROM cargos c WHERE 1=1";
$params = [];

if ($fFamilia !== '') {
    $sqlCargos .= " AND c.familia_funcional = ?";
    $params[] = $fFamilia;
}
if ($fNivel !== '') {
    $sqlCargos .= " AND c.nivel = ?";
    $params[] = $fNivel;
}
if ($fEstado !== '') {
    $sqlCargos .= " AND EXISTS (SELECT 1 FROM afirmaciones a WHERE a.sujeto_tipo='cargo' AND a.sujeto_id=c.id AND a.es_historico=0 AND a.estado_evidencia=?)";
    $params[] = $fEstado;
}
if ($fVigencia !== '') {
    $sqlCargos .= " AND EXISTS (SELECT 1 FROM afirmaciones a WHERE a.sujeto_tipo='cargo' AND a.sujeto_id=c.id AND a.es_historico=0 AND a.vigencia=?)";
    $params[] = $fVigencia;
}
$sqlCargos .= " ORDER BY c.codigo_registro ASC";
$stmt = $pdo->prepare($sqlCargos);
$stmt->execute($params);
$cargos = $stmt->fetchAll();

// Obtener titulares vinculados por cargo
$vinculosStmt = $pdo->query("SELECT v.cargo_id, p.id AS persona_id, p.codigo_demo, p.nombre_ficticio, p.es_simulado
                             FROM vinculos v JOIN personas p ON v.persona_id = p.id");
$titularesPorCargo = [];
foreach ($vinculosStmt->fetchAll() as $v) {
    if ($v['cargo_id'] !== null) {
        $titularesPorCargo[$v['cargo_id']][] = $v;
    }
}

// Personas sin cargo conocido (INV-3)
$personasSinCargo = $pdo->query("SELECT p.* FROM personas p
    LEFT JOIN vinculos v ON p.id = v.persona_id
    WHERE v.cargo_id IS NULL ORDER BY p.codigo_demo")->fetchAll();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>PREVERIX — P2 Directorio y Mapa</title>
    <link rel="stylesheet" href="estilos.css">
</head>
<body>
<header>
    <h1>PREVERIX PMV · Inteligencia Comercial B2B</h1>
    <nav>
        <a href="index.php">P1. Expediente</a>
        <a href="directorio.php" class="active">P2. Directorio y Mapa</a>
        <a href="afirmacion.php">P4. Registrar / Corregir Evidencia</a>
    </nav>
</header>

<div class="container">
    <div class="card">
        <h2>P2. Directorio de Cargos y Personas (Minera Las Bambas)</h2>
        <form method="GET" class="grid-4">
            <div>
                <label>Familia funcional</label>
                <select name="familia">
                    <option value="">Todas las familias</option>
                    <?php foreach (['Compras de bienes', 'Materiales y almacenes', 'Mantenimiento e ingeniería'] as $fam): ?>
                        <option value="<?= e($fam) ?>" <?= $fFamilia===$fam?'selected':'' ?>><?= e($fam) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label>Nivel jerárquico</label>
                <select name="nivel">
                    <option value="">Todos los niveles</option>
                    <?php foreach (['Dirección', 'Jefatura', 'Operación y compras'] as $niv): ?>
                        <option value="<?= e($niv) ?>" <?= $fNivel===$niv?'selected':'' ?>><?= e($niv) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label>Estado de evidencia</label>
                <select name="estado">
                    <option value="">Todos los estados</option>
                    <?php foreach ([
                        'Confirmado por el cliente',
                        'Declarado por el profesional',
                        'Corroborado por fuentes independientes',
                        'Reportado por tercero',
                        'Sugerido por PREVERIX',
                        'Pendiente o en conflicto',
                        'Validado por el usuario'
                    ] as $est): ?>
                        <option value="<?= e($est) ?>" <?= $fEstado===$est?'selected':'' ?>><?= e($est) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label>Vigencia</label>
                <select name="vigencia">
                    <option value="">Todas las vigencias</option>
                    <?php foreach (['vigente con evidencia', 'vigencia pendiente', 'histórico'] as $vig): ?>
                        <option value="<?= e($vig) ?>" <?= $fVigencia===$vig?'selected':'' ?>><?= e($vig) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <button type="submit" class="btn">Filtrar directorio</button>
                <a href="directorio.php" class="btn btn-sec">Limpiar</a>
            </div>
        </form>

        <table>
            <thead>
                <tr>
                    <th>Código</th>
                    <th>Familia y Nivel</th>
                    <th>Título Original / Traducción (INV-2)</th>
                    <th>Titular Vinculado (INV-3 / INV-8)</th>
                    <th>Evidencias</th>
                    <th>Detalle</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($cargos as $c): ?>
                <?php
                    $afStmt = $pdo->prepare("SELECT estado_evidencia, vigencia FROM afirmaciones WHERE sujeto_tipo='cargo' AND sujeto_id=? AND es_historico=0 LIMIT 1");
                    $afStmt->execute([$c['id']]);
                    $afPrincipal = $afStmt->fetch();
                ?>
                <tr>
                    <td><strong><?= e($c['codigo_registro']) ?></strong></td>
                    <td><?= e($c['familia_funcional']) ?><br><span class="muted"><?= e($c['nivel']) ?></span></td>
                    <td>
                        <strong><?= e($c['titulo_original']) ?></strong> <span class="badge badge-default"><?= e($c['idioma_titulo']) ?></span>
                        <?php if ($c['titulo_traduccion']): ?>
                            <div class="muted">Traducción: <?= e($c['titulo_traduccion']) ?></div>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if (!empty($titularesPorCargo[$c['id']])): ?>
                            <?php foreach ($titularesPorCargo[$c['id']] as $tit): ?>
                                <div>
                                    <a href="detalle.php?tipo=persona&id=<?= (int)$tit['persona_id'] ?>"><?= e($tit['nombre_ficticio']) ?></a>
                                    <?php if ($tit['es_simulado']): ?><span class="badge badge-demo">Simulado</span><?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <span class="muted">Sin titular asignado (INV-3)</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if ($afPrincipal): ?>
                            <?= badgeEstado($afPrincipal['estado_evidencia']) ?><br>
                            <div style="margin-top:4px;"><?= badgeVigencia($afPrincipal['vigencia']) ?></div>
                        <?php else: ?>
                            <span class="muted">Sin afirmaciones</span>
                        <?php endif; ?>
                    </td>
                    <td><a href="detalle.php?tipo=cargo&id=<?= (int)$c['id'] ?>" class="btn">Ver evidencia</a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <div class="card">
        <h3>Personas Registradas sin Cargo Formal Asignado (Cumplimiento INV-3 e INV-8)</h3>
        <table>
            <thead>
                <tr>
                    <th>Código DEMO</th>
                    <th>Nombre ficticio</th>
                    <th>Condición</th>
                    <th>Detalle</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($personasSinCargo as $p): ?>
                <tr>
                    <td><strong><?= e($p['codigo_demo']) ?></strong></td>
                    <td><?= e($p['nombre_ficticio']) ?> <span class="badge badge-demo">Simulado</span></td>
                    <td>Sin cargo asignado en estructura oficial (no se inventa puesto)</td>
                    <td><a href="detalle.php?tipo=persona&id=<?= (int)$p['id'] ?>" class="btn">Ver evidencia</a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
</body>
</html>