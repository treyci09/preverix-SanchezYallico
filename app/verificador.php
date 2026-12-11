<?php
// app/verificador.php
// Verificador determinista de 9 reglas (VR-1 a VR-9) para el Día 4 de PREVERIX

/**
 * VR-1: Validación de esquema JSON y tipos permitidos.
 */
function verificar_vr1_esquema(array $item): array {
    $campos_req = ['sujeto_tipo', 'sujeto', 'atributo', 'valor', 'texto_literal', 'idioma', 'traduccion_es', 'es_inferencia', 'es_vacante'];
    foreach ($campos_req as $campo) {
        if (!array_key_exists($campo, $item)) {
            return ['ok' => false, 'regla' => 'VR-1', 'motivo' => "Falta campo obligatorio: $campo"];
        }
    }
    $tipos_validos = ['organizacion', 'cargo', 'persona'];
    $atributos_validos = ['titulo', 'familia', 'nivel', 'sede', 'funcion', 'vinculo', 'canal', 'experiencia'];
    $idiomas_validos = ['es', 'en'];

    if (!in_array($item['sujeto_tipo'], $tipos_validos, true)) {
        return ['ok' => false, 'regla' => 'VR-1', 'motivo' => "sujeto_tipo inválido: " . (string)$item['sujeto_tipo']];
    }
    if (!in_array($item['atributo'], $atributos_validos, true)) {
        return ['ok' => false, 'regla' => 'VR-1', 'motivo' => "atributo inválido: " . (string)$item['atributo']];
    }
    if (!in_array($item['idioma'], $idiomas_validos, true)) {
        return ['ok' => false, 'regla' => 'VR-1', 'motivo' => "idioma inválido: " . (string)$item['idioma']];
    }
    if (!is_bool($item['es_inferencia']) || !is_bool($item['es_vacante'])) {
        return ['ok' => false, 'regla' => 'VR-1', 'motivo' => "es_inferencia y es_vacante deben ser booleanos"];
    }
    if (trim((string)$item['sujeto']) === '' || trim((string)$item['valor']) === '') {
        return ['ok' => false, 'regla' => 'VR-1', 'motivo' => "sujeto o valor vacío"];
    }
    return ['ok' => true];
}

/**
 * VR-2: Anclaje literal exacto (insensible a mayúsculas y espacios múltiples) en el texto fuente.
 */
function verificar_vr2_anclaje_literal(string $texto_literal, string $texto_fuente): array {
    $norm_lit = preg_replace('/\s+/u', ' ', mb_strtolower(trim($texto_literal), 'UTF-8'));
    $norm_fnt = preg_replace('/\s+/u', ' ', mb_strtolower(trim($texto_fuente), 'UTF-8'));

    if ($norm_lit === '' || mb_strlen($norm_lit, 'UTF-8') < 4) {
        return ['ok' => false, 'regla' => 'VR-2', 'motivo' => "texto_literal vacío o demasiado corto para anclaje"];
    }
    if (mb_strpos($norm_fnt, $norm_lit, 0, 'UTF-8') === false) {
        return ['ok' => false, 'regla' => 'VR-2', 'motivo' => "texto_literal no aparece en el texto fuente"];
    }
    return ['ok' => true];
}

/**
 * VR-3: Prohibición de correo electrónico y teléfono (INV-8).
 */
function verificar_vr3_sin_contacto_personal(array $item): array {
    $combinado = $item['sujeto'] . ' ' . $item['valor'] . ' ' . $item['texto_literal'];
    if (preg_match('/[a-zA-Z0-9._%+\-]+@[a-zA-Z0-9.\-]+\.[a-zA-Z]{2,}/', $combinado)) {
        return ['ok' => false, 'regla' => 'VR-3', 'motivo' => "Contiene dirección de correo electrónico (prohibido por INV-8)"];
    }
    if (preg_match('/(\+?\d[\d\s\-\(\)]{7,}\d)/', $combinado)) {
        return ['ok' => false, 'regla' => 'VR-3', 'motivo' => "Contiene posible número telefónico (prohibido por INV-8)"];
    }
    return ['ok' => true];
}

/**
 * VR-4: Manejo de vacantes (es_vacante = true no puede crear vínculos con personas).
 */
function verificar_vr4_vacante_sin_persona(array $item): array {
    if ($item['es_vacante'] === true && ($item['sujeto_tipo'] === 'persona' || $item['atributo'] === 'vinculo')) {
        return ['ok' => false, 'regla' => 'VR-4', 'motivo' => "Una vacante (es_vacante=true) no puede vincularse a una persona"];
    }
    return ['ok' => true];
}

/**
 * VR-5: Experiencia previa no es cargo vigente.
 */
function verificar_vr5_experiencia_no_cargo(array $item): array {
    $lit = mb_strtolower($item['texto_literal'], 'UTF-8');
    $es_frase_exp = (mb_strpos($lit, 'experiencia en') !== false || mb_strpos($lit, 'anteriormente') !== false || mb_strpos($lit, 'ex-') !== false);
    if ($es_frase_exp && $item['atributo'] === 'vinculo') {
        return ['ok' => false, 'regla' => 'VR-5', 'motivo' => "Experiencia previa reportada como vínculo vigente"];
    }
    return ['ok' => true];
}

/**
 * VR-6: Integridad de idioma y traducción en cargos (INV-2).
 */
function verificar_vr6_idioma_cargo(array $item): array {
    if ($item['sujeto_tipo'] === 'cargo' && $item['atributo'] === 'titulo') {
        if ($item['idioma'] === 'en' && trim((string)$item['traduccion_es']) === '') {
            return ['ok' => false, 'regla' => 'VR-6', 'motivo' => "Título en inglés ('en') requiere traduccion_es no vacía (INV-2)"];
        }
    }
    return ['ok' => true];
}

/**
 * VR-7: Deduplicación en base de datos y regla de inferencia (INV-5).
 */
function verificar_vr7_deduplicacion_y_estado(PDO $pdo, array $item, int $fuente_id): array {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM afirmaciones WHERE fuente_id = ? AND atributo = ? AND valor = ? AND es_historico = 0");
    $stmt->execute([$fuente_id, $item['atributo'], $item['valor']]);
    if ((int)$stmt->fetchColumn() > 0) {
        return ['ok' => false, 'regla' => 'VR-7', 'motivo' => "Afirmación duplicada exacta para la misma fuente"];
    }

    // Regla obligatoria: si es_inferencia === true, degradar estado y vigencia
    if ($item['es_inferencia'] === true) {
        $estado = 'Sugerido por PREVERIX';
        $vigencia = 'vigencia pendiente';
    } else {
        $estado = 'Reportado por tercero';
        $vigencia = 'vigente con evidencia';
    }

    return ['ok' => true, 'estado_evidencia' => $estado, 'vigencia' => $vigencia];
}

/**
 * VR-8: Registro persistente de descartes en tabla `descartes`.
 */
function registrar_vr8_descarte(PDO $pdo, int $fuente_id, string $regla, string $motivo, array $item): void {
    $stmt = $pdo->prepare("
        INSERT INTO descartes (fuente_id, regla_codigo, motivo, sujeto_tipo, sujeto, atributo, valor, texto_literal)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?)
    ");
    $stmt->execute([
        $fuente_id,
        $regla,
        mb_substr($motivo, 0, 250, 'UTF-8'),
        isset($item['sujeto_tipo']) ? mb_substr((string)$item['sujeto_tipo'], 0, 50, 'UTF-8') : null,
        isset($item['sujeto']) ? mb_substr((string)$item['sujeto'], 0, 200, 'UTF-8') : null,
        isset($item['atributo']) ? mb_substr((string)$item['atributo'], 0, 50, 'UTF-8') : null,
        isset($item['valor']) ? (string)$item['valor'] : null,
        isset($item['texto_literal']) ? (string)$item['texto_literal'] : null,
    ]);
}

/**
 * VR-9: Descarta y registra toda afirmación cuyo valor o texto literal contenga
 * un correo electrónico o un número de celular (incluyendo enmascarados como 9XX XXX XXX).
 */
function verificar_vr9_contacto_personal(array $item): array {
    $valor = (string)($item['valor'] ?? '');
    $literal = (string)($item['texto_literal'] ?? '');
    $objetivo = $valor . ' ' . $literal;

    if (preg_match('/[a-zA-Z0-9._%+\-]+@[a-zA-Z0-9.\-]+\.[a-zA-Z]{2,}/u', $objetivo)) {
        return ['ok' => false, 'regla' => 'VR-9', 'motivo' => "VR-9: El valor o texto literal contiene un correo electrónico"];
    }
    if (preg_match('/(?:\+?51[\s\-]*)?9(?:[\dXx][\s\-]*){8}\b/u', $objetivo) || preg_match('/(\+?\d[\d\s\-\(\)]{7,}\d)/u', $objetivo)) {
        return ['ok' => false, 'regla' => 'VR-9', 'motivo' => "VR-9: El valor o texto literal contiene un número de celular o teléfono"];
    }
    return ['ok' => true];
}

/**
 * Clasifica familia funcional y nivel de un cargo según palabras clave.
 */
function inferir_familia_y_nivel(string $titulo): array {
    $t = mb_strtolower($titulo, 'UTF-8');
    $familia = 'Compras de bienes';
    if (preg_match('/almac[eé]n|material|inventario|warehouse|inventory|log[ií]stica/u', $t)) {
        $familia = 'Materiales y almacenes';
    } elseif (preg_match('/mantenimiento|ingenier|planta|maintenance|engineer|reliability/u', $t)) {
        $familia = 'Mantenimiento e ingeniería';
    }

    $nivel = 'Operación y compras';
    if (preg_match('/director|gerente|vp|vice\s*president|head\s+of|chief/u', $t)) {
        $nivel = 'Dirección';
    } elseif (preg_match('/jefe|supervisor|superintendent|lead|coordinator|coordinador/u', $t)) {
        $nivel = 'Jefatura';
    }

    return ['familia' => $familia, 'nivel' => $nivel];
}

/**
 * Orquestador completo: ejecuta VR-1..VR-9 sobre la salida JSON de Gemini y guarda los registros válidos.
 */
function procesar_extraccion_verificada(PDO $pdo, int $fuente_id, int $org_id, string $texto_fuente, array $respuesta_ia): array {
    $resumen = [
        'aceptadas' => 0,
        'descartadas' => 0,
        'inyecciones' => $respuesta_ia['instrucciones_detectadas'] ?? [],
        'detalles_aceptadas' => [],
        'detalles_descartadas' => []
    ];

    $afirmaciones = $respuesta_ia['afirmaciones'] ?? [];
    if (!is_array($afirmaciones)) {
        return $resumen;
    }

    foreach ($afirmaciones as $item) {
        if (!is_array($item)) continue;

        // Ejecutar VR-1..VR-6 y VR-9 en cascada
        $checks = [
            verificar_vr1_esquema($item),
            verificar_vr2_anclaje_literal((string)($item['texto_literal'] ?? ''), $texto_fuente),
            verificar_vr9_contacto_personal($item),
            verificar_vr3_sin_contacto_personal($item),
            verificar_vr4_vacante_sin_persona($item),
            verificar_vr5_experiencia_no_cargo($item),
            verificar_vr6_idioma_cargo($item),
        ];

        $fallo = null;
        foreach ($checks as $chk) {
            if (!$chk['ok']) {
                $fallo = $chk;
                break;
            }
        }

        if ($fallo !== null) {
            registrar_vr8_descarte($pdo, $fuente_id, $fallo['regla'], $fallo['motivo'], $item);
            $resumen['descartadas']++;
            $resumen['detalles_descartadas'][] = ['regla' => $fallo['regla'], 'motivo' => $fallo['motivo'], 'valor' => $item['valor'] ?? ''];
            continue;
        }

        // VR-7: Deduplicación y cálculo de estado/vigencia
        $vr7 = verificar_vr7_deduplicacion_y_estado($pdo, $item, $fuente_id);
        if (!$vr7['ok']) {
            registrar_vr8_descarte($pdo, $fuente_id, $vr7['regla'], $vr7['motivo'], $item);
            $resumen['descartadas']++;
            $resumen['detalles_descartadas'][] = ['regla' => $vr7['regla'], 'motivo' => $vr7['motivo'], 'valor' => $item['valor'] ?? ''];
            continue;
        }

        // Persistencia transaccional según sujeto_tipo (INV-1, INV-2, INV-3, INV-8)
        $pdo->beginTransaction();
        try {
            $sujeto_id = $org_id;

            if ($item['sujeto_tipo'] === 'cargo') {
                $titulo = trim((string)$item['valor']);
                $stmtC = $pdo->prepare("SELECT id FROM cargos WHERE organizacion_id = ? AND titulo_original = ? LIMIT 1");
                $stmtC->execute([$org_id, $titulo]);
                $cargo_id = $stmtC->fetchColumn();

                if (!$cargo_id) {
                    $clasif = inferir_familia_y_nivel($titulo);
                    $cod_cargo = 'CRG-IA-' . strtoupper(substr(md5($titulo . microtime()), 0, 6));
                    $insC = $pdo->prepare("
                        INSERT INTO cargos (organizacion_id, codigo_registro, familia_funcional, nivel, titulo_original, idioma_titulo, titulo_traduccion)
                        VALUES (?, ?, ?, ?, ?, ?, ?)
                    ");
                    $insC->execute([
                        $org_id,
                        $cod_cargo,
                        $clasif['familia'],
                        $clasif['nivel'],
                        $titulo,
                        $item['idioma'],
                        $item['traduccion_es'] ?: null
                    ]);
                    $cargo_id = (int)$pdo->lastInsertId();
                }
                $sujeto_id = (int)$cargo_id;

            } elseif ($item['sujeto_tipo'] === 'persona') {
                $nombre = trim((string)$item['sujeto']);
                $stmtP = $pdo->prepare("SELECT id FROM personas WHERE nombre_ficticio = ? LIMIT 1");
                $stmtP->execute([$nombre]);
                $persona_id = $stmtP->fetchColumn();

                if (!$persona_id) {
                    // INV-8: Prefijo obligatorio DEMO-
                    $cod_demo = 'DEMO-IA-' . strtoupper(substr(md5($nombre . microtime()), 0, 5));
                    $insP = $pdo->prepare("INSERT INTO personas (codigo_demo, nombre_ficticio, es_simulado) VALUES (?, ?, 1)");
                    $insP->execute([$cod_demo, $nombre]);
                    $persona_id = (int)$pdo->lastInsertId();
                }
                $sujeto_id = (int)$persona_id;

                // Si el atributo es 'vinculo' y no es vacante, enlazar persona con cargo (INV-3)
                if ($item['atributo'] === 'vinculo' && !$item['es_vacante']) {
                    $titulo_vinc = trim((string)$item['valor']);
                    $stmtCV = $pdo->prepare("SELECT id FROM cargos WHERE organizacion_id = ? AND titulo_original = ? LIMIT 1");
                    $stmtCV->execute([$org_id, $titulo_vinc]);
                    $cargo_vinc_id = $stmtCV->fetchColumn();

                    if (!$cargo_vinc_id) {
                        $clasif = inferir_familia_y_nivel($titulo_vinc);
                        $cod_cargo = 'CRG-IA-' . strtoupper(substr(md5($titulo_vinc . microtime()), 0, 6));
                        $insCV = $pdo->prepare("
                            INSERT INTO cargos (organizacion_id, codigo_registro, familia_funcional, nivel, titulo_original, idioma_titulo, titulo_traduccion)
                            VALUES (?, ?, ?, ?, ?, ?, ?)
                        ");
                        $insCV->execute([
                            $org_id,
                            $cod_cargo,
                            $clasif['familia'],
                            $clasif['nivel'],
                            $titulo_vinc,
                            $item['idioma'],
                            $item['traduccion_es'] ?: null
                        ]);
                        $cargo_vinc_id = (int)$pdo->lastInsertId();
                    }

                    $stmtChkV = $pdo->prepare("SELECT id FROM vinculos WHERE organizacion_id = ? AND persona_id = ? AND cargo_id = ? LIMIT 1");
                    $stmtChkV->execute([$org_id, $persona_id, $cargo_vinc_id]);
                    if (!$stmtChkV->fetchColumn()) {
                        $insV = $pdo->prepare("INSERT INTO vinculos (organizacion_id, persona_id, cargo_id, fecha_inicio) VALUES (?, ?, ?, CURDATE())");
                        $insV->execute([$org_id, $persona_id, $cargo_vinc_id]);
                    }
                }
            }

            // Insertar afirmación verificada (INV-1 + INV-5 + INV-6)
            $insA = $pdo->prepare("
                INSERT INTO afirmaciones (fuente_id, sujeto_tipo, sujeto_id, atributo, valor, estado_evidencia, vigencia, version, es_historico)
                VALUES (?, ?, ?, ?, ?, ?, ?, 1, 0)
            ");
            $insA->execute([
                $fuente_id,
                $item['sujeto_tipo'],
                $sujeto_id,
                $item['atributo'],
                trim((string)$item['valor']),
                $vr7['estado_evidencia'],
                $vr7['vigencia']
            ]);

            $pdo->commit();
            $resumen['aceptadas']++;
            $resumen['detalles_aceptadas'][] = [
                'sujeto_tipo' => $item['sujeto_tipo'],
                'sujeto' => $item['sujeto'],
                'atributo' => $item['atributo'],
                'valor' => $item['valor'],
                'estado' => $vr7['estado_evidencia'],
                'vigencia' => $vr7['vigencia']
            ];
        } catch (Throwable $e) {
            $pdo->rollBack();
            registrar_vr8_descarte($pdo, $fuente_id, 'VR-8', 'Error interno al persistir: ' . $e->getMessage(), $item);
            $resumen['descartadas']++;
        }
    }

    return $resumen;
}