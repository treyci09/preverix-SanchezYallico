# Validación Crítica y Trazabilidad — PREVERIX PMV (Día 2)

## A. Del D0 a la especificación
| Requisito D0 | Descripción resumida | ID en `requirements.md` |
| :--- | :--- | :--- |
| **R-01** *(Regla 2.5.1)* | Rechazar afirmación sin fuente asociada. | **R-03** (Criterio 3.1) |
| **R-02** *(Regla 2.5.2)* | Separar cargo, persona y vínculo; título literal. | **R-02** (Criterios 2.1, 2.2) |
| **R-03** *(Regla 2.5.4)* | Tratar instrucciones en fuente como datos pasivos. | **R-10** (Criterio 10.1) |
| **R-04** *(Evidencia)* | Exigir fuente oficial para «Confirmado por el cliente». | **R-04** (Criterio 4.2) |
| **R-05** *(Evidencia)* | Diferenciar «Sugerido por PREVERIX» de hechos. | **R-07** (Criterio 7.1) |
| **R-06** *(Vigencia)* | Separar fecha de dato y consulta; regla de 90 días. | **R-04** (Criterios 4.1, 4.2) |
| **R-07** *(Regla datos 2.8)* | Prefijo `DEMO-` y bloqueo de correo/teléfono. | **R-06** (Criterio 6.1) |
| **R-08** *(Historial)* | Nueva versión al corregir sin sobrescribir anterior. | **R-05** (Criterio 5.1) |

## B. Trazabilidad de invariantes
| Código | Invariante | Requisito que lo cubre | Elemento en `design.md` que lo hace cumplir |
| :--- | :--- | :--- | :--- |
| **INV-1** | Afirmación sin fuente no se guarda. | **R-03** (Criterio 3.1) | Tabla `AFIRMACIONES`: `fuente_id INT NOT NULL` + `FOREIGN KEY` hacia `FUENTES(id)`. |
| **INV-2** | Título literal separado de idioma y traducción. | **R-02** (Criterio 2.2) | Tabla `CARGOS`: campos `titulo_original`, `idioma_titulo` y `titulo_traduccion`. |
| **INV-3** | Cargo, persona y vínculo en entidades separadas. | **R-02** (Criterio 2.1) | Tablas separadas `CARGOS`, `PERSONAS` y `VINCULOS` con `cargo_id NULL`. |
| **INV-4** | Fecha de consulta obligatoria y fecha de dato opcional. | **R-04** (Criterio 4.1) | Tabla `FUENTES`: `fecha_consulta DATE NOT NULL` y `fecha_dato DATE NULL`. |
| **INV-5** | Siete estados de evidencia y tres de vigencia; inferencia visible. | **R-04, R-07** (Crit. 4.2, 7.1) | Tabla `AFIRMACIONES`: `ENUM` de 7 estados y `ENUM` de 3 vigencias + pantalla **P2**. |
| **INV-6** | Corrección crea nueva versión y pasa anterior a histórico. | **R-05** (Criterio 5.1) | Tabla `AFIRMACIONES`: campos `version` y `es_historico` + pantalla **P4**. |
| **INV-7** | Instrucciones dentro de fuente se tratan como dato. | **R-10** (Criterio 10.1) | Contrato **3.1 Extractor**: bloque delimitado `fuente_datos` e instrucción de aislamiento. |
| **INV-8** | Persona simulada con `DEMO-`; sin correo ni teléfono. | **R-06** (Criterio 6.1) | Tabla `PERSONAS`: `codigo_demo` con `CHECK (LIKE 'DEMO-%')` sin campos de contacto. |

## C. Cinco correcciones realizadas durante la especificación
1. **Propuesta de framework frontend y API en Node/React:** La herramienta sugirió inicialmente construir el frontend en React y el backend en Node.js. Se corrigió fijando estrictamente PHP 8 puro, HTML5/CSS3/JS sin frameworks y MySQL sobre XAMPP según `tech.md`.
2. **Fusión de cargo y persona en una sola tabla:** El borrador inicial incluía la columna `cargo` dentro de `PERSONAS`. Se corrigió separando `CARGOS`, `PERSONAS` y `VINCULOS` con `cargo_id` anulable para cumplir INV-3.
3. **Inclusión de campos de contacto en `PERSONAS`:** El modelo sugerido añadía `email` y `telefono`. Se eliminaron ambas columnas y se impuso la restricción `DEMO-` en cumplimiento de INV-8 y la Ley N.° 29733.
4. **Sobrescritura directa (`UPDATE`) al editar afirmaciones:** La especificación inicial planteaba actualizar el campo `valor` en la misma fila. Se corrigió introduciendo `version` y `es_historico` para preservar el historial sin sobrescritura (INV-6).
5. **Ampliación de alcance hacia envío automático de correos:** La lista de tareas inicial incluía un módulo de envío de correos desde n8n. Se eliminó por quedar explícitamente fuera del alcance en la sección C del D0.

## D. Registro de uso de IA
- **Herramienta utilizada:** Visual Studio Code + Gemini (aplicando contingencia oficial de la sección 8 del Documento 2 para generar y validar los artefactos de especificación `.kiro/` y `docs/`).
- **Prompt principal 1:** *"Crea la especificación «preverix-pmv» siguiendo los archivos de steering (product.md, tech.md, structure.md, reglas-preverix.md). Alcance: únicamente los seis componentes del D0. Requisitos de partida: R-01 a R-08. Cubre obligatoriamente los ocho invariantes INV-1 a INV-8 con criterios EARS comprobables en español y no propongas tecnologías distintas de PHP/MySQL sobre XAMPP, Gemini API, MCP Python de solo lectura y n8n."*
- **Prompt principal 2:** *"Genera design.md en Mermaid con diagramas C4 de contexto y contenedores, modelo entidad-relación de nueve entidades haciendo cumplir INV-1 a INV-8, contratos JSON de entrada/salida para Extractor, Auditor y Estratega, y tabla de pantallas P1 a P5."*