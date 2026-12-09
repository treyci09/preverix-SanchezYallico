import os
import json
import mysql.connector
from mcp.server.fastmcp import FastMCP

mcp = FastMCP("preverix-readonly")

DB_CONFIG = {
    "host": os.getenv("DB_HOST", "127.0.0.1"),
    "port": int(os.getenv("DB_PORT", "3307")),
    "user": os.getenv("DB_USER", "preverix_mcp"),
    "password": os.getenv("DB_PASSWORD", "PreverixMCP2026!"),
    "database": os.getenv("DB_NAME", "preverix_db"),
}

def get_conn():
    return mysql.connector.connect(**DB_CONFIG)

@mcp.tool()
def buscar_cargos(familia: str = "", nivel: str = "", solo_sin_titular: bool = False) -> str:
    """Busca cargos por familia funcional, nivel y si no tienen titular asignado (solo lectura)."""
    conn = get_conn()
    cur = conn.cursor(dictionary=True)
    sql = """
        SELECT
            c.id,
            c.codigo_registro,
            c.familia_funcional,
            c.nivel,
            c.titulo_original,
            c.idioma_titulo,
            c.titulo_traduccion,
            COALESCE(
                (SELECT a.estado_evidencia FROM afirmaciones a
                 WHERE a.sujeto_tipo = 'cargo' AND a.sujeto_id = c.id AND a.es_historico = 0
                 ORDER BY a.id DESC LIMIT 1),
                'Sin afirmación'
            ) AS estado_evidencia,
            COUNT(v.id) AS titulares_activos
        FROM cargos c
        LEFT JOIN vinculos v ON v.cargo_id = c.id AND v.fecha_fin IS NULL
        WHERE 1=1
    """
    params = []
    if familia:
        sql += " AND LOWER(c.familia_funcional) LIKE %s"
        params.append(f"%{familia.lower()}%")
    if nivel:
        sql += " AND LOWER(c.nivel) LIKE %s"
        params.append(f"%{nivel.lower()}%")

    sql += " GROUP BY c.id"
    if solo_sin_titular:
        sql += " HAVING titulares_activos = 0"

    cur.execute(sql, params)
    rows = cur.fetchall()
    cur.close()
    conn.close()
    return json.dumps(rows, ensure_ascii=False, default=str, indent=2)

@mcp.tool()
def ver_afirmaciones(codigo: str) -> str:
    """Devuelve afirmaciones de un cargo (ej. CRG-01) o persona (ej. DEMO-P01) con estado, vigencia y fuente."""
    conn = get_conn()
    cur = conn.cursor(dictionary=True)

    cur.execute("SELECT id, codigo_registro, titulo_original FROM cargos WHERE codigo_registro = %s", (codigo,))
    cargo = cur.fetchone()
    if cargo:
        sujeto_tipo, sujeto_id, nombre = "cargo", cargo["id"], cargo["titulo_original"]
    else:
        cur.execute("SELECT id, codigo_demo, nombre_ficticio FROM personas WHERE codigo_demo = %s", (codigo,))
        persona = cur.fetchone()
        if not persona:
            cur.close()
            conn.close()
            return json.dumps({"error": f"No se encontró cargo ni persona con código {codigo}"}, ensure_ascii=False)
        sujeto_tipo, sujeto_id, nombre = "persona", persona["id"], persona["nombre_ficticio"]

    cur.execute("""
        SELECT
            a.id,
            a.atributo,
            a.valor,
            a.estado_evidencia,
            a.vigencia,
            a.version,
            f.codigo_registro AS fuente_codigo,
            f.tipo_fuente,
            f.fecha_dato,
            f.fecha_consulta,
            f.es_simulado
        FROM afirmaciones a
        JOIN fuentes f ON f.id = a.fuente_id
        WHERE a.sujeto_tipo = %s AND a.sujeto_id = %s AND a.es_historico = 0
        ORDER BY a.id DESC
    """, (sujeto_tipo, sujeto_id))
    afirmaciones = cur.fetchall()
    cur.close()
    conn.close()
    return json.dumps({
        "codigo": codigo,
        "sujeto_tipo": sujeto_tipo,
        "nombre": nombre,
        "afirmaciones": afirmaciones
    }, ensure_ascii=False, default=str, indent=2)

@mcp.tool()
def ver_vacios(expediente_id: int = 1) -> str:
    """Ejecuta el auditor determinista sobre las 9 celdas de la matriz (Día 5)."""
    conn = get_conn()
    cur = conn.cursor(dictionary=True)
    cur.execute("""
        SELECT id, familia_funcional, nivel, aplicabilidad, consulta_es
        FROM celdas_matriz
        WHERE expediente_id = %s
        ORDER BY id ASC
    """, (expediente_id,))
    celdas = cur.fetchall()

    vacios = []
    resumen_celdas = []

    for c in celdas:
        if c["aplicabilidad"] == "No aplica":
            estado = "No aplica"
        else:
            cur.execute("""
                SELECT a.estado_evidencia, a.vigencia
                FROM afirmaciones a
                JOIN cargos cg ON a.sujeto_tipo = 'cargo' AND a.sujeto_id = cg.id
                WHERE cg.familia_funcional = %s AND cg.nivel = %s AND a.es_historico = 0
            """, (c["familia_funcional"], c["nivel"]))
            afirms = cur.fetchall()
            vigentes = [x for x in afirms if x["vigencia"] != "histórico"]

            if not vigentes:
                estado = "Sin evidencia"
            elif any(x["estado_evidencia"] in ("Confirmado por el cliente", "Corroborado por fuentes independientes") and x["vigencia"] == "vigente con evidencia" for x in vigentes):
                estado = "Con evidencia del cliente"
            elif any(x["estado_evidencia"] in ("Reportado por tercero", "Declarado por el profesional", "Validado por el usuario") for x in vigentes):
                estado = "Evidencia parcial"
            else:
                estado = "Solo sugerida"

        item = {
            "celda": f"{c['familia_funcional']} × {c['nivel']}",
            "estado": estado
        }
        resumen_celdas.append(item)

        if estado in ("Sin evidencia", "Solo sugerida", "Evidencia parcial"):
            vacios.append({
                "celda": item["celda"],
                "estado": estado,
                "motivo": f"La celda se encuentra en estado '{estado}' sin confirmación directa del cliente.",
                "tarea_correctiva": f"Investigar y verificar cargos de {c['familia_funcional']} ({c['nivel']}). Consulta sugerida: {c['consulta_es']}"
            })

    cur.close()
    conn.close()

    resultado = {
        "expediente_id": expediente_id,
        "celdas": resumen_celdas,
        "vacios": vacios
    }
    if not vacios:
        resultado["mensaje_cierre"] = "Sin vacíos detectados en las fuentes registradas; esto no prueba que no existan otros cargos"
    return json.dumps(resultado, ensure_ascii=False, indent=2)

@mcp.tool()
def ver_expediente(expediente_id: int = 1) -> str:
    """Devuelve la ficha del expediente y las acciones R01 (Día 5)."""
    conn = get_conn()
    cur = conn.cursor(dictionary=True)
    cur.execute("""
        SELECT e.*, o.razon_social, o.nombre_comercial, o.dominio_oficial
        FROM expedientes e
        JOIN organizaciones o ON o.id = e.organizacion_id
        WHERE e.id = %s
    """, (expediente_id,))
    exp = cur.fetchone()
    cur.execute("SELECT * FROM acciones WHERE expediente_id = %s ORDER BY id ASC", (expediente_id,))
    acciones = cur.fetchall()
    cur.close()
    conn.close()
    return json.dumps({"expediente": exp, "acciones": acciones}, ensure_ascii=False, default=str, indent=2)

if __name__ == "__main__":
    mcp.run()