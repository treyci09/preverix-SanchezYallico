import asyncio
import sys
import mysql.connector
from mcp import ClientSession, StdioServerParameters
from mcp.client.stdio import stdio_client

async def main():
    server_params = StdioServerParameters(
        command=sys.executable,
        args=["mcp/servidor.py"],
        env={
            "DB_HOST": "127.0.0.1",
            "DB_PORT": "3307",
            "DB_USER": "preverix_mcp",
            "DB_PASSWORD": "PreverixMCP2026!",
            "DB_NAME": "preverix_db",
        },
    )
    async with stdio_client(server_params) as (read, write):
        async with ClientSession(read, write) as session:
            await session.initialize()
            tools = await session.list_tools()
            print("Herramientas MCP:", [t.name for t in tools.tools])

            res = await session.call_tool(
                "buscar_cargos",
                {"familia": "Compras de bienes", "solo_sin_titular": True},
            )
            print("\n[buscar_cargos sin titular]:\n", res.content[0].text)

    print("\n[Intentando INSERT con usuario preverix_mcp]:")
    try:
        conn = mysql.connector.connect(
            host="127.0.0.1", port=3307, user="preverix_mcp",
            password="PreverixMCP2026!", database="preverix_db"
        )
        cur = conn.cursor()
        cur.execute(
            "INSERT INTO cargos (organizacion_id, codigo_registro, familia_funcional, nivel, titulo_original) "
            "VALUES (1, 'TEST-ERR', 'Compras de bienes', 'Dirección', 'Prueba')"
        )
    except Exception as e:
        print("RECHAZADO POR PERMISOS:", e)

asyncio.run(main())