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

@mcp.tool()
def ver_vacios(expediente_id: int = 1) -> str:
    """Evalúa de forma determinista (sin IA) las 9 celdas de la matriz y devuelve vacíos y tareas correctivas."""
    conn = get_conn()
    cur = conn.cursor(dictionary=True)
    cur.execute("SELECT id, organizacion_id FROM expedientes WHERE id = %s", (expediente_id,))
    exp = cur.fetchone()
    if not exp:
        cur.close()
        conn.close()
        return json.dumps({"error": f"Expediente {expediente_id} no encontrado"}, ensure_ascii=False)

    cur.execute("SELECT * FROM celdas_matriz WHERE expediente_id = %s ORDER BY id ASC", (expediente_id,))
    celdas = cur.fetchall()

    cur.execute("SELECT * FROM cargos WHERE organizacion_id = %s", (exp["organizacion_id"],))
    cargos = cur.fetchall()

    cur.execute("SELECT * FROM afirmaciones WHERE sujeto_tipo = 'cargo' AND es_historico = 0")
    afirmaciones = cur.fetchall()
    cur.close()
    conn.close()

    vacios = []
    resumen_celdas = []
    for c in celdas:
        if c["aplicabilidad"] == "No aplica":
            estado = "No aplica"
        else:
            c_ids = [cg["id"] for cg in cargos if cg["familia_funcional"] == c["familia_funcional"] and cg["nivel"] == c["nivel"]]
            afs = [a for a in afirmaciones if a["sujeto_id"] in c_ids and a["vigencia"] != "histórico"]
            if not afs:
                estado = "Sin evidencia"
            elif any(a["estado_evidencia"] in ("Confirmado por el cliente", "Corroborado por fuentes independientes") and a["vigencia"] == "vigente con evidencia" for a in afs):
                estado = "Con evidencia del cliente"
            elif all(a["estado_evidencia"] in ("Sugerido por PREVERIX", "Pendiente o en conflicto") for a in afs):
                estado = "Solo sugerida"
            else:
                estado = "Evidencia parcial"

        item = {
            "celda": f"{c['familia_funcional']} — {c['nivel']}",
            "estado": estado,
        }
        if estado not in ("No aplica", "Con evidencia del cliente"):
            item["motivo"] = f"Celda en estado '{estado}'."
            item["tarea_correctiva"] = f"Ejecutar consulta prevista: {c['consulta_es']}"
            vacios.append(item)
        resumen_celdas.append(item)

    cierre = (
        "Sin vacíos detectados en las fuentes registradas; esto no prueba que no existan otros cargos"
        if not vacios
        else f"Se detectaron {len(vacios)} vacío(s) en la matriz."
    )
    return json.dumps({
        "expediente_id": expediente_id,
        "total_vacios": len(vacios),
        "mensaje_cierre": cierre,
        "vacios": vacios,
        "celdas": resumen_celdas,
    }, ensure_ascii=False, indent=2)

if __name__ == "__main__":
    mcp.run()
    