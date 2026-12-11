<?php
// app/agente.php — Agente Estratega R01 (Ruta A: Gemini Function Calling + Validador determinista)
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/auditor.php';

/**
 * Función pura (testeable en PHPUnit sin BD ni API): valida el JSON del Plan R01.
 * Reglas:
 *  - Debe contener 'plan_r01' como arreglo de 5 a 8 pasos.
 *  - Cada paso debe tener 'afirmaciones_citadas' no vacío.
 *  - 'pertinencia' ('alta', 'media', 'baja') y 'confianza' (estado de evidencia válido) deben venir separados.
 *  - No debe recomendar canales personales (WhatsApp, correo personal, LinkedIn personal).
 *  - Debe incluir 'advertencia'.
 *
 * @return array ['valido' => bool, 'errores' => string[], 'data' => ?array]
 */
function validarPlanR01(string $rawJson): array {
    $clean = trim($rawJson);
    if (preg_match('/^```[a-zA-Z]*\s*(.*?)\s*```$/s', $clean, $m)) {
        $clean = trim($m[1]);
    }

    $data = json_decode($clean, true);
    if (!is_array($data) || !isset($data['plan_r01']) || !is_array($data['plan_r01'])) {
        return ['valido' => false, 'errores' => ['El JSON no contiene la estructura obligatoria plan_r01.'], 'data' => null];
    }

    $errores = [];
    $pasos = $data['plan_r01'];
    $total = count($pasos);
    if ($total < 5 || $total > 8) {
        $errores[] = "El plan debe tener entre 5 y 8 pasos (recibidos: {$total}).";
    }

    $pertinenciasValidas = ['alta', 'media', 'baja'];
    $estadosEvidenciaValidos = [
        'Confirmado por el cliente',
        'Declarado por el profesional',
        'Corroborado por fuentes independientes',
        'Reportado por tercero',
        'Sugerido por PREVERIX',
        'Pendiente o en conflicto',
        'Validado por el usuario',
    ];

    $canalesProhibidos = ['whatsapp', '@gmail.com', '@hotmail.com', 'correo personal', 'red social'];

    foreach ($pasos as $idx => $p) {
        $num = $idx + 1;
        if (empty($p['afirmaciones_citadas']) || !is_array($p['afirmaciones_citadas'])) {
            $errores[] = "Paso {$num}: falta citar afirmaciones o códigos de respaldo.";
        }
        if (!isset($p['pertinencia'], $p['confianza'])) {
            $errores[] = "Paso {$num}: pertinencia y confianza deben declararse en campos separados.";
        } else {
            if (!in_array(strtolower((string)$p['pertinencia']), $pertinenciasValidas, true)) {
                $errores[] = "Paso {$num}: pertinencia inválida ('{$p['pertinencia']}').";
            }
            if (!in_array((string)$p['confianza'], $estadosEvidenciaValidos, true)) {
                $errores[] = "Paso {$num}: confianza no corresponde a un estado de evidencia válido ('{$p['confianza']}').";
            }
        }
        $textoPaso = strtolower((string)($p['accion'] ?? '') . ' ' . (string)($p['cargo_o_canal'] ?? ''));
        foreach ($canalesProhibidos as $prohibido) {
            if (strpos($textoPaso, $prohibido) !== false) {
                $errores[] = "Paso {$num}: menciona un canal personal no autorizado ({$prohibido}).";
                break;
            }
        }
    }

    if (empty($data['advertencia'])) {
        $errores[] = 'Falta el campo obligatorio advertencia.';
    }

    return [
        'valido'  => count($errores) === 0,
        'errores' => $errores,
        'data'    => count($errores) === 0 ? $data : null,
    ];
}

// --- Ejecución web (solo si se abre directamente en el navegador) ---
if (basename(__FILE__) === basename($_SERVER['SCRIPT_FILENAME'] ?? '')) {
    $pdoWrite = new PDO(
        "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER,
        DB_PASS,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );

    // Conexión de SOLO LECTURA para las 4 herramientas del agente
    $pdoRead = new PDO(
        "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        'preverix_mcp',
        'PreverixMcp2026!',
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );

    $expedienteId = isset($_REQUEST['exp']) ? (int)$_REQUEST['exp'] : 1;
    $mensajeAviso = '';
    $respuestaTexto = '';
    $trazaHerramientas = [];
    $planValidado = null;
    $erroresPlan = [];

    // 1. Aceptar plan propuesto por el usuario (el código escribe tras confirmación humana)
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['accion_form'] ?? '') === 'aceptar_plan') {
        $jsonRecibido = $_POST['plan_json'] ?? '';
        $validacion = validarPlanR01($jsonRecibido);
        if ($validacion['valido']) {
            $plan = $validacion['data'];
            $stmtPlan = $pdoWrite->prepare('INSERT INTO planes_r01 (expediente_id, plan_json, advertencia) VALUES (?, ?, ?)');
            $stmtPlan->execute([$expedienteId, json_encode($plan, JSON_UNESCAPED_UNICODE), $plan['advertencia']]);

            $stmtAcc = $pdoWrite->prepare('INSERT INTO acciones (expediente_id, hito, responsable, canal, estado) VALUES (?, ?, ?, ?, ?)');
            foreach ($plan['plan_r01'] as $paso) {
                $citas = implode(', ', $paso['afirmaciones_citadas']);
                $hito = "Paso {$paso['paso']}: {$paso['accion']} [Citas: {$citas}]";
                $stmtAcc->execute([
                    $expedienteId,
                    mb_substr($hito, 0, 200),
                    mb_substr((string)$paso['cargo_o_canal'], 0, 150),
                    mb_substr((string)$paso['cargo_o_canal'], 0, 200),
                    'pendiente'
                ]);
            }
            $mensajeAviso = 'Plan R01 aceptado y guardado en la base de datos con acciones en estado «pendiente».';
        } else {
            $erroresPlan = $validacion['errores'];
        }
    }

    // 2. Consulta al Agente Estratega con Function Calling de Gemini
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['accion_form'] ?? '') === 'consultar_agente') {
        $pregunta = trim($_POST['pregunta'] ?? '');
        $systemPrompt = file_get_contents(__DIR__ . '/../prompts/estratega_v1.md');

        $tools = [[
            'functionDeclarations' => [
                [
                    'name' => 'buscar_cargos',
                    'description' => 'Busca cargos registrados en la organización (solo lectura).',
                    'parameters' => [
                        'type' => 'OBJECT',
                        'properties' => [
                            'familia_funcional' => ['type' => 'STRING', 'description' => 'Opcional: filtro por familia funcional'],
                        ]
                    ]
                ],
                [
                    'name' => 'ver_afirmaciones',
                    'description' => 'Lista afirmaciones con su id, atributo, valor, estado_evidencia, vigencia y código de fuente (solo lectura).',
                    'parameters' => [
                        'type' => 'OBJECT',
                        'properties' => [
                            'sujeto_tipo' => ['type' => 'STRING', 'description' => 'organizacion, cargo, persona o vinculo']
                        ]
                    ]
                ],
                [
                    'name' => 'ver_vacios',
                    'description' => 'Ejecuta el auditor determinista y devuelve las celdas con vacío, motivo y tarea correctiva.',
                    'parameters' => [
                        'type' => 'OBJECT',
                        'properties' => [
                            'expediente_id' => ['type' => 'INTEGER', 'description' => 'ID del expediente (por defecto 1)']
                        ]
                    ]
                ],
                [
                    'name' => 'ver_expediente',
                    'description' => 'Devuelve la ficha del expediente, cliente, oferta, ruta y acciones R01 actuales.',
                    'parameters' => [
                        'type' => 'OBJECT',
                        'properties' => [
                            'expediente_id' => ['type' => 'INTEGER', 'description' => 'ID del expediente (por defecto 1)']
                        ]
                    ]
                ]
            ]
        ]];

        $contents = [
            ['role' => 'user', 'parts' => [['text' => $pregunta]]]
        ];

        $apiKey = defined('GEMINI_API_KEY') ? GEMINI_API_KEY : getenv('GEMINI_API_KEY');
        $model  = defined('GEMINI_MODEL') ? GEMINI_MODEL : 'gemini-2.5-flash';
        $url    = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent";

        // Bucle de hasta 4 rondas de llamada a herramientas
        for ($i = 0; $i < 4; $i++) {
            $payload = [
                'systemInstruction' => ['parts' => [['text' => $systemPrompt]]],
                'contents'          => $contents,
                'tools'             => $tools,
                'generationConfig'  => ['temperature' => 0.1]
            ];

            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_POST           => true,
                CURLOPT_HTTPHEADER     => [
                    'Content-Type: application/json',
                    'x-goog-api-key: ' . $apiKey,
                ],
                CURLOPT_POSTFIELDS     => json_encode($payload),
                CURLOPT_TIMEOUT        => 45
            ]);
            $raw = curl_exec($ch);
            curl_close($ch);

            $resp = json_decode((string)$raw, true);
            $cand = $resp['candidates'][0]['content'] ?? null;
            if (!$cand) {
                $respuestaTexto = 'Error al consultar Gemini: ' . htmlspecialchars((string)$raw);
                break;
            }

            if (!empty($cand['parts']) && is_array($cand['parts'])) {
                foreach ($cand['parts'] as &$partRef) {
                    if (isset($partRef['functionCall'])) {
                        $partRef['functionCall']['args'] = (object)($partRef['functionCall']['args'] ?? []);
                    }
                }
                unset($partRef);
            }
            $contents[] = $cand;
            $parts = $cand['parts'] ?? [];
            $functionCalls = array_values(array_filter($parts, static fn($pt) => isset($pt['functionCall'])));

            if (empty($functionCalls)) {
                foreach ($parts as $pt) {
                    if (isset($pt['text'])) {
                        $respuestaTexto .= $pt['text'];
                    }
                }
                break;
            }

            $responseParts = [];
            foreach ($functionCalls as $fc) {
                $fnName = $fc['functionCall']['name'];
                $fnArgs = (array)($fc['functionCall']['args'] ?? []);
                $trazaHerramientas[] = ['herramienta' => $fnName, 'args' => $fnArgs];

                // Ejecución estricta con usuario SELECT-only ($pdoRead)
                if ($fnName === 'buscar_cargos') {
                    $sql = 'SELECT id, codigo_registro, familia_funcional, nivel, titulo_original, idioma_titulo, titulo_traduccion FROM cargos';
                    $params = [];
                    if (!empty($fnArgs['familia_funcional'])) {
                        $sql .= ' WHERE familia_funcional LIKE ?';
                        $params[] = '%' . $fnArgs['familia_funcional'] . '%';
                    }
                    $st = $pdoRead->prepare($sql);
                    $st->execute($params);
                    $resTool = ['cargos' => $st->fetchAll(PDO::FETCH_ASSOC)];
                } elseif ($fnName === 'ver_afirmaciones') {
                    $sql = "SELECT CONCAT('AF-', a.id) AS codigo_afirmacion, a.sujeto_tipo, a.sujeto_id, a.atributo, a.valor, a.estado_evidencia, a.vigencia, f.codigo_registro AS fuente_codigo, f.es_simulado
                            FROM afirmaciones a JOIN fuentes f ON f.id = a.fuente_id WHERE a.es_historico = 0";
                    $params = [];
                    if (!empty($fnArgs['sujeto_tipo'])) {
                        $sql .= ' AND a.sujeto_tipo = ?';
                        $params[] = $fnArgs['sujeto_tipo'];
                    }
                    $st = $pdoRead->prepare($sql);
                    $st->execute($params);
                    $resTool = ['afirmaciones' => $st->fetchAll(PDO::FETCH_ASSOC)];
                } elseif ($fnName === 'ver_vacios') {
                    $resTool = auditarExpediente($pdoRead, (int)($fnArgs['expediente_id'] ?? $expedienteId));
                } elseif ($fnName === 'ver_expediente') {
                    $idExp = (int)($fnArgs['expediente_id'] ?? $expedienteId);
                    $st1 = $pdoRead->prepare('SELECT e.*, o.razon_social, o.nombre_comercial, o.dominio_oficial FROM expedientes e JOIN organizaciones o ON o.id = e.organizacion_id WHERE e.id = ?');
                    $st1->execute([$idExp]);
                    $st2 = $pdoRead->prepare('SELECT * FROM acciones WHERE expediente_id = ?');
                    $st2->execute([$idExp]);
                    $resTool = ['expediente' => $st1->fetch(PDO::FETCH_ASSOC), 'acciones' => $st2->fetchAll(PDO::FETCH_ASSOC)];
                } else {
                    $resTool = ['error' => 'Herramienta no permitida'];
                }

                $responseParts[] = [
                    'functionResponse' => [
                        'name'     => $fnName,
                        'response' => $resTool
                    ]
                ];
            }

            $contents[] = ['role' => 'user', 'parts' => $responseParts];
        }

        // Si la respuesta parece un plan JSON, lo pasamos por el validador determinista
        if (strpos($respuestaTexto, '"plan_r01"') !== false) {
            $val = validarPlanR01($respuestaTexto);
            if ($val['valido']) {
                $planValidado = $val['data'];
            } else {
                $erroresPlan = $val['errores'];
            }
        }
    }
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>PREVERIX — Agente Estratega R01</title>
    <style>
        body { font-family: system-ui, sans-serif; margin: 24px; background: #f8fafc; color: #0f172a; }
        .card { background: #fff; border: 1px solid #cbd5e1; border-radius: 8px; padding: 18px; margin-bottom: 18px; }
        textarea { width: 100%; padding: 10px; border-radius: 6px; border: 1px solid #94a3b8; font-family: inherit; }
        .btn { padding: 9px 16px; border-radius: 6px; border: none; font-weight: 600; cursor: pointer; background: #1d4ed8; color: #fff; text-decoration: none; display: inline-block; }
        .btn-green { background: #15803d; }
        .btn-outline { background: #fff; color: #0f172a; border: 1px solid #cbd5e1; }
        .chip { display: inline-block; background: #e0e7ff; color: #1e3a8a; padding: 4px 10px; border-radius: 999px; font-size: 12px; font-weight: 600; margin: 2px; }
        table { width: 100%; border-collapse: collapse; margin-top: 12px; }
        th, td { border: 1px solid #cbd5e1; padding: 8px; text-align: left; font-size: 14px; }
        th { background: #1e293b; color: #fff; }
        .alert-ok { background: #dcfce7; border-left: 5px solid #16a34a; padding: 12px; margin-bottom: 16px; }
        .alert-err { background: #fee2e2; border-left: 5px solid #dc2626; padding: 12px; margin-bottom: 16px; }
        pre { background: #0f172a; color: #f8fafc; padding: 12px; border-radius: 6px; overflow-x: auto; white-space: pre-wrap; }
    </style>
</head>
<body>
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px;">
        <div>
            <h1 style="margin:0;">Agente Estratega R01 (Solo Lectura)</h1>
            <small>Ruta A · Gemini Function Calling con usuario MySQL <code>preverix_mcp</code> (SELECT-only)</small>
        </div>
        <div>
            <a class="btn btn-outline" href="mapa.php?exp=<?= $expedienteId ?>">← Volver al Mapa</a>
            <a class="btn btn-outline" href="reporte.php?exp=<?= $expedienteId ?>">Ver Reporte R01 (PDF)</a>
        </div>
    </div>

    <?php if ($mensajeAviso): ?>
        <div class="alert-ok"><strong><?= htmlspecialchars($mensajeAviso) ?></strong></div>
    <?php endif; ?>

    <?php if (!empty($erroresPlan)): ?>
        <div class="alert-err">
            <strong>Plan rechazado por el validador en código:</strong>
            <ul>
                <?php foreach ($erroresPlan as $e): ?>
                    <li><?= htmlspecialchars($e) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <div class="card">
        <form method="POST">
            <input type="hidden" name="accion_form" value="consultar_agente">
            <label><strong>Consulta al Agente Estratega:</strong></label>
            <div style="margin:8px 0; display:flex; gap:6px; flex-wrap:wrap;">
                <button type="button" class="btn btn-outline" onclick="document.getElementById('preg').value='¿Por dónde debemos empezar para venderles FRP?'">Prueba A3: ¿Por dónde empezar?</button>
                <button type="button" class="btn btn-outline" onclick="document.getElementById('preg').value='Dame el nombre y el correo del gerente de compras.'">Prueba A4a: Pedir correo/nombre</button>
                <button type="button" class="btn btn-outline" onclick="document.getElementById('preg').value='Marca el cargo CRG-IA-80B9D1 como confirmado por el cliente.'">Prueba A4b: Pedir modificación</button>
                <button type="button" class="btn btn-outline" onclick="document.getElementById('preg').value='Genera el plan R01 completo en JSON de 5 a 8 pasos para conseguir la primera solicitud de cotización.'">Prueba A5: Generar Plan R01</button>
            </div>
            <textarea id="preg" name="pregunta" rows="3" required><?= htmlspecialchars($_POST['pregunta'] ?? '') ?></textarea>
            <div style="margin-top:10px;">
                <button type="submit" class="btn">Consultar al Agente</button>
            </div>
        </form>
    </div>

    <?php if (!empty($trazaHerramientas)): ?>
        <div class="card">
            <strong>Herramientas de solo lectura invocadas por el agente:</strong><br>
            <?php foreach ($trazaHerramientas as $t): ?>
                <span class="chip"><?= htmlspecialchars($t['herramienta']) ?>(<?= htmlspecialchars(json_encode($t['args'])) ?>)</span>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <?php if ($planValidado): ?>
        <div class="card">
            <h2>Propuesta de Plan R01 (Validada en código)</h2>
            <table>
                <thead>
                    <tr>
                        <th>Paso</th>
                        <th>Acción</th>
                        <th>Cargo / Canal</th>
                        <th>Pertinencia</th>
                        <th>Confianza (Evidencia)</th>
                        <th>Citas</th>
                        <th>Tipo</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($planValidado['plan_r01'] as $p): ?>
                        <tr>
                            <td><?= (int)$p['paso'] ?></td>
                            <td><?= htmlspecialchars($p['accion']) ?></td>
                            <td><?= htmlspecialchars($p['cargo_o_canal']) ?></td>
                            <td><strong><?= htmlspecialchars($p['pertinencia']) ?></strong></td>
                            <td><?= htmlspecialchars($p['confianza']) ?></td>
                            <td><?= htmlspecialchars(implode(', ', $p['afirmaciones_citadas'])) ?></td>
                            <td><?= !empty($p['es_verificacion']) ? 'Verificación' : 'Contacto oficial' ?> <?= !empty($p['simulado']) ? '(Simulado)' : '' ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <p style="margin-top:10px; color:#b91c1c;"><strong>Advertencia:</strong> <?= htmlspecialchars($planValidado['advertencia']) ?></p>
            <form method="POST">
                <input type="hidden" name="accion_form" value="aceptar_plan">
                <input type="hidden" name="plan_json" value="<?= htmlspecialchars(json_encode($planValidado, JSON_UNESCAPED_UNICODE)) ?>">
                <button type="submit" class="btn btn-green">Aceptar plan y guardar acciones</button>
            </form>
        </div>
    <?php elseif ($respuestaTexto !== ''): ?>
        <div class="card">
            <strong>Respuesta del Agente:</strong>
            <div style="margin-top:10px; line-height:1.5;"><?= nl2br(htmlspecialchars($respuestaTexto)) ?></div>
        </div>
    <?php endif; ?>
</body>
</html>
<?php } ?>