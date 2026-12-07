USE preverix_db;

-- 1. ORGANIZACION REAL (Minera Las Bambas)
INSERT INTO organizaciones (id, razon_social, nombre_comercial, alias_es, alias_en, dominio_oficial) VALUES
(1, 'Minera Las Bambas S.A.', 'Minera Las Bambas', 'Las Bambas / MMG Las Bambas', 'Las Bambas Mining', 'lasbambas.com');

-- 2. EXPEDIENTE DEL CASO
INSERT INTO expedientes (id, organizacion_id, pais, oferta, objetivo, ruta, decision_profundidad, decision_modo, decision_reporte) VALUES
(1, 1, 'Perú', 'Rejillas moldeadas y pultruidas, plataformas, barandas y tuberías industriales en FRP/PRFV resistente a corrosión química y abrasión',
 'Identificar los cargos técnicos, de almacén y abastecimiento que especifican, homologan y compran componentes anticorrosivos FRP/PRFV en Minera Las Bambas para lograr la habilitación de proveedor y la primera solicitud de cotización (RFQ) por canal oficial.',
 'R01', 'Profundidad estándar', 'Modo desde cero', 'Reporte HTML imprimible');

-- 3. FUENTES (3 oficiales reales + 3 DEMO- simuladas; cumple INV-4 con fecha_dato NULL en algunas)
INSERT INTO fuentes (id, codigo_registro, tipo_fuente, url_o_documento, autor, seccion, fecha_dato, fecha_consulta, es_simulado) VALUES
(1, 'F-01', 'Portal institucional oficial', 'https://www.lasbambas.com/proveedores', 'Minera Las Bambas S.A.', 'Sección Proveedores y Homologación', '2025-11-15', '2026-12-05', 0),
(2, 'F-02', 'Reporte de Sostenibilidad Oficial', 'https://www.lasbambas.com/reporte-sostenibilidad', 'Minera Las Bambas S.A.', 'Cadena de Suministro y Gestión Ambiental', '2025-06-30', '2026-12-05', 0),
(3, 'F-03', 'Portal corporativo MMG', 'https://www.mmg.com/our-business/las-bambas/', 'MMG Limited', 'Operations & Supply Chain Overview', NULL, '2026-12-05', 0),
(4, 'DEMO-F04', 'Aviso simulado de licitación técnica', 'https://demo.lasbambas.local/licitaciones/frp-2026', 'DEMO - Área de Contratos', 'Bases Técnicas Planta Concentradora', '2026-10-20', '2026-12-05', 1),
(5, 'DEMO-F05', 'Organigrama simulado de referencia', 'https://demo.lasbambas.local/estructura/mantenimiento', 'DEMO - Gerencia de Operaciones', 'Estructura Mantenimiento e Ingeniería', NULL, '2026-12-05', 1),
(6, 'DEMO-F06', 'Nota técnica simulada de almacenes', 'https://demo.lasbambas.local/logistica/catalogacion', 'DEMO - Logística Sitio', 'Procedimiento Alta de Materiales', '2026-11-01', '2026-12-05', 1);

-- 4. CARGOS (10 cargos; 2 en inglés con traducción INV-2; 2 sin titular INV-3: C-09 y C-10)
INSERT INTO cargos (id, organizacion_id, codigo_registro, familia_funcional, nivel, titulo_original, idioma_titulo, titulo_traduccion) VALUES
(1, 1, 'C-01', 'Compras de bienes', 'Dirección', 'Gerencia de Cadena de Suministro', 'es', NULL),
(2, 1, 'C-02', 'Compras de bienes', 'Jefatura', 'Superintendencia de Contratos y Compras', 'es', NULL),
(3, 1, 'C-03', 'Compras de bienes', 'Operación y compras', 'Senior Category Buyer - Plant & Process Equipment', 'en', 'Comprador Senior de Categoría - Equipos de Planta y Procesos'),
(4, 1, 'C-04', 'Materiales y almacenes', 'Dirección', 'Gerencia de Logística y Materiales', 'es', NULL),
(5, 1, 'C-05', 'Materiales y almacenes', 'Jefatura', 'Jefatura de Control de Inventarios y Catalogación', 'es', NULL),
(6, 1, 'C-06', 'Materiales y almacenes', 'Operación y compras', 'Especialista de Catalogación Técnica de Materiales', 'es', NULL),
(7, 1, 'C-07', 'Mantenimiento e ingeniería', 'Dirección', 'Gerencia de Mantenimiento Planta Concentradora', 'es', NULL),
(8, 1, 'C-08', 'Mantenimiento e ingeniería', 'Jefatura', 'Reliability & Corrosion Engineering Superintendent', 'en', 'Superintendente de Confiabilidad e Ingeniería de Corrosión'),
(9, 1, 'C-09', 'Mantenimiento e ingeniería', 'Operación y compras', 'Ingeniero de Especificaciones Mecánicas y Estructurales', 'es', NULL),
(10, 1, 'C-10', 'Compras de bienes', 'Operación y compras', 'Analista de Homologación de Proveedores', 'es', NULL);

-- 5. PERSONAS SIMULADAS (8 personas DEMO-; INV-8 sin correo/teléfono; 2 sin cargo INV-3: P-07 y P-08)
INSERT INTO personas (id, codigo_demo, nombre_ficticio, es_simulado) VALUES
(1, 'DEMO-P01', 'DEMO-Carlos Mendoza Quispe', 1),
(2, 'DEMO-P02', 'DEMO-Valeria Huamán Torres', 1),
(3, 'DEMO-P03', 'DEMO-Rodrigo Paredes Salgado', 1),
(4, 'DEMO-P04', 'DEMO-Elena Cárdenas Chávez', 1),
(5, 'DEMO-P05', 'DEMO-Javier Ríos Villalobos', 1),
(6, 'DEMO-P06', 'DEMO-Lucía Fernández Apaza', 1),
(7, 'DEMO-P07', 'DEMO-Martín Salazar Condori', 1),
(8, 'DEMO-P08', 'DEMO-Sofía Delgado Rojas', 1);

-- 6. VINCULOS (8 vínculos; P-07 y P-08 tienen cargo_id NULL cumpliendo INV-3; C-09 y C-10 quedan sin titular)
INSERT INTO vinculos (id, organizacion_id, persona_id, cargo_id, fecha_inicio, fecha_fin) VALUES
(1, 1, 1, 1, '2024-03-01', NULL),
(2, 1, 2, 2, '2024-08-15', NULL),
(3, 1, 3, 3, '2025-01-10', NULL),
(4, 1, 4, 4, '2023-11-01', NULL),
(5, 1, 5, 5, '2025-04-01', NULL),
(6, 1, 6, 8, '2025-02-15', NULL),
(7, 1, 7, NULL, '2025-06-01', NULL),
(8, 1, 8, NULL, NULL, NULL);

-- 7. AFIRMACIONES (25 afirmaciones cubriendo los 7 estados INV-5, 3 vigencias y 1 corrección versionada INV-6)
INSERT INTO afirmaciones (id, fuente_id, sujeto_tipo, sujeto_id, atributo, valor, estado_evidencia, vigencia, version, es_historico) VALUES
(1, 1, 'organizacion', 1, 'canal_oficial_proveedores', 'Registro obligatorio en portal https://www.lasbambas.com/proveedores', 'Confirmado por el cliente', 'vigente con evidencia', 1, 0),
(2, 1, 'organizacion', 1, 'requisito_homologacion', 'Exige homologación vigente de seguridad, calidad y medio ambiente antes de emitir RFQ', 'Confirmado por el cliente', 'vigente con evidencia', 1, 0),
(3, 2, 'organizacion', 1, 'ubicacion_operacion', 'Operación minera ubicada en Challhuahuacho, Cotabambas, Apurímac, Perú', 'Confirmado por el cliente', 'vigente con evidencia', 1, 0),
(4, 3, 'organizacion', 1, 'operador_corporativo', 'Subsidiaria operada por MMG Limited con estándares globales de abastecimiento', 'Corroborado por fuentes independientes', 'vigente con evidencia', 1, 0),
(5, 1, 'cargo', 2, 'responsabilidad_compras', 'Supervisa procesos de licitación y contratos de bienes industriales en sitio', 'Confirmado por el cliente', 'vigente con evidencia', 1, 0),
(6, 4, 'cargo', 3, 'categoria_asignada', 'Gestiona compras técnicas de componentes de planta concentradora y líneas de proceso', 'Reportado por tercero', 'vigente con evidencia', 1, 0),
(7, 5, 'cargo', 8, 'rol_especificacion', 'Define estándares de materiales anticorrosivos para áreas ácidas y de flotación', 'Sugerido por PREVERIX', 'vigencia pendiente', 1, 0),
(8, 5, 'cargo', 7, 'alcance_area', 'Dirige el mantenimiento mecánico y estructural de la planta concentradora', 'Validado por el usuario', 'vigencia pendiente', 1, 0),
(9, 6, 'cargo', 5, 'funcion_catalogacion', 'Aprueba la creación de códigos de material en el maestro ERP de almacenes', 'Declarado por el profesional', 'vigente con evidencia', 1, 0),
(10, 6, 'cargo', 6, 'requisito_ficha_tecnica', 'Solicita hojas de seguridad y fichas ASTM para catalogar rejillas y tuberías FRP', 'Declarado por el profesional', 'vigente con evidencia', 1, 0),
(11, 4, 'cargo', 9, 'participacion_tecnica', 'Evalúa cumplimiento de normas ASTM D638 y resistencia química en propuestas técnicas', 'Sugerido por PREVERIX', 'vigencia pendiente', 1, 0),
(12, 1, 'cargo', 10, 'verificacion_documental', 'Revisa documentación legal y tributaria en etapa de precalificación', 'Confirmado por el cliente', 'vigente con evidencia', 1, 0),
(13, 4, 'cargo', 1, 'aprobacion_estrategica', 'Aprueba acuerdos marco plurianuales para suministros críticos de planta', 'Reportado por tercero', 'vigente con evidencia', 1, 0),
(14, 6, 'cargo', 4, 'gestion_stock', 'Define políticas de stock mínimo para repuestos estructurales y tuberías', 'Validado por el usuario', 'vigente con evidencia', 1, 0),
(15, 4, 'persona', 2, 'enfoque_gestion', 'Prioriza proveedores con capacidad de entrega puesta en mina Las Bambas', 'Declarado por el profesional', 'vigente con evidencia', 1, 0),
(16, 4, 'persona', 3, 'experiencia_categoria', 'Especialista simulado en compras de equipamiento polimérico y recubrimientos', 'Declarado por el profesional', 'vigente con evidencia', 1, 0),
(17, 5, 'persona', 6, 'criterio_tecnico', 'Evalúa vida útil frente a corrosión por ácido sulfúrico en celdas de flotación', 'Reportado por tercero', 'vigencia pendiente', 1, 0),
(18, 5, 'persona', 7, 'adscripcion_reportada', 'Reportado como consultor técnico en proyectos de planta sin cargo formal confirmado', 'Pendiente o en conflicto', 'vigencia pendiente', 1, 0),
(19, 5, 'persona', 8, 'adscripcion_reportada', 'Mencionada en directorio de contratistas sin cargo asignado en la estructura', 'Pendiente o en conflicto', 'vigencia pendiente', 1, 0),
(20, 4, 'vinculo', 2, 'vigencia_vinculo', 'Titular simulado activo en Superintendencia de Contratos y Compras', 'Validado por el usuario', 'vigente con evidencia', 1, 0),
(21, 4, 'vinculo', 3, 'vigencia_vinculo', 'Comprador senior asignado a categorías de planta concentradora', 'Validado por el usuario', 'vigente con evidencia', 1, 0),
(22, 6, 'vinculo', 5, 'vigencia_vinculo', 'Responsable simulado de control de inventarios en almacén central', 'Corroborado por fuentes independientes', 'vigente con evidencia', 1, 0),
(23, 5, 'vinculo', 6, 'vigencia_vinculo', 'Titularidad inferida en área de confiabilidad y corrosión', 'Sugerido por PREVERIX', 'vigencia pendiente', 1, 0),
-- Ejemplo de corrección versionada (INV-6): id 24 es versión 1 histórica, id 25 es versión 2 vigente
(24, 2, 'organizacion', 1, 'plazo_homologacion_estimado', 'Proceso de homologación estimado en 60 días calendario', 'Reportado por tercero', 'histórico', 1, 1),
(25, 1, 'organizacion', 1, 'plazo_homologacion_estimado', 'Proceso de homologación estimado entre 30 y 45 días hábiles tras carga completa en portal', 'Confirmado por el cliente', 'vigente con evidencia', 2, 0);

-- 8. CELDAS DE MATRIZ (3 familias x 3 niveles = 9 celdas)
INSERT INTO celdas_matriz (expediente_id, familia_funcional, nivel, aplicabilidad, prioridad, estado_investigacion, consulta_es, consulta_en) VALUES
(1, 'Compras de bienes', 'Dirección', 'Aplica indirecto', 'P2', 'Con evidencia parcial',
 'site:lasbambas.com "Cadena de Suministro" proveedores', 'site:mmg.com "Las Bambas" "Supply Chain"'),
(1, 'Compras de bienes', 'Jefatura', 'Aplica directo', 'P1', 'Con evidencia vigente',
 'site:lasbambas.com "Contratos y Compras" homologación', 'site:lasbambas.com "Contracts and Procurement"'),
(1, 'Compras de bienes', 'Operación y compras', 'Aplica directo', 'P1', 'Con evidencia vigente',
 'site:lasbambas.com "Comprador" planta concentradora', 'site:mmg.com "Category Buyer" "Las Bambas"'),
(1, 'Materiales y almacenes', 'Dirección', 'Aplica indirecto', 'P3', 'Con evidencia parcial',
 'site:lasbambas.com "Logística y Materiales"', 'site:mmg.com "Logistics" "Las Bambas"'),
(1, 'Materiales y almacenes', 'Jefatura', 'Aplica directo', 'P1', 'Con evidencia vigente',
 'site:lasbambas.com "Control de Inventarios" catalogación', 'site:lasbambas.com "Inventory Control"'),
(1, 'Materiales y almacenes', 'Operación y compras', 'Aplica directo', 'P2', 'Con evidencia parcial',
 'site:lasbambas.com "Catalogación" materiales', 'site:lasbambas.com "Material Cataloging"'),
(1, 'Mantenimiento e ingeniería', 'Dirección', 'Aplica indirecto', 'P2', 'Con evidencia parcial',
 'site:lasbambas.com "Mantenimiento Planta"', 'site:mmg.com "Plant Maintenance" "Las Bambas"'),
(1, 'Mantenimiento e ingeniería', 'Jefatura', 'Aplica directo', 'P1', 'Sin evidencia',
 'site:lasbambas.com "Confiabilidad" OR "Corrosión" planta', 'site:mmg.com "Reliability" "Las Bambas"'),
(1, 'Mantenimiento e ingeniería', 'Operación y compras', 'Aplica directo', 'P1', 'Sin evidencia',
 'site:lasbambas.com "Especificaciones" tuberías OR rejillas', 'site:lasbambas.com "Mechanical Engineering"');

-- 9. ACCIONES R01 (6 acciones hacia primera RFQ)
INSERT INTO acciones (expediente_id, hito, responsable, fecha_objetivo, canal, estado) VALUES
(1, 'Registrar ficha de empresa y certificaciones ISO en portal oficial de proveedores', 'Responsable Comercial FRP', '2026-12-10', 'https://www.lasbambas.com/proveedores', 'en gestion'),
(1, 'Preparar dossier técnico FRP/PRFV (ensayos ASTM de corrosión química y carga estructural)', 'Ingeniería de Aplicación FRP', '2026-12-12', 'Documentación técnica para homologación', 'pendiente'),
(1, 'Completar cuestionario de homologación en seguridad, salud ocupacional y medio ambiente', 'Responsable Comercial FRP', '2026-12-15', 'Portal de Homologación Las Bambas', 'pendiente'),
(1, 'Solicitar validación técnica de especificaciones con Superintendencia de Confiabilidad', 'Ingeniería de Aplicación FRP', '2026-12-18', 'Mesa de partes / canal técnico oficial', 'pendiente'),
(1, 'Gestionar pre-catalogación de códigos de rejillas y tuberías FRP en maestro de materiales', 'Responsable Comercial FRP', '2026-12-22', 'Canal oficial de Proveedores / Catalogación', 'pendiente'),
(1, 'Presentar portafolio homologado para inclusión en próxima invitación a cotizar (RFQ)', 'Responsable Comercial FRP', '2026-12-28', 'https://www.lasbambas.com/proveedores', 'pendiente');