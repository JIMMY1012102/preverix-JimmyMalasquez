"""Servidor MCP de PREVERIX, de solo lectura (usuario con permiso SELECT)."""
from pathlib import Path

import pymysql
from mcp.server.fastmcp import FastMCP

mcp = FastMCP("preverix")


def entorno() -> dict:
    archivo = Path(__file__).resolve().parent.parent / ".env"
    env = {}
    for linea in archivo.read_text(encoding="utf-8").splitlines():
        if "=" in linea and not linea.startswith("#"):
            clave, valor = linea.split("=", 1)
            env[clave.strip()] = valor.strip().strip("\"'")
    return env


def consultar(sql: str, parametros: tuple = ()) -> list:
    env = entorno()
    usuario = env.get("MCP_DB_USER", "preverix_mcp")
    if usuario == "root":
        raise RuntimeError("El servidor MCP no puede usar root.")
    opciones = {"user": usuario, "password": env["MCP_DB_PASSWORD"],
                "database": env.get("MCP_DB_NAME", "preverix"), "charset": "utf8mb4",
                "cursorclass": pymysql.cursors.DictCursor}
    socket = env.get("MCP_DB_SOCKET", "")
    if socket and Path(socket).exists():
        opciones["unix_socket"] = socket
    else:
        opciones["host"] = "127.0.0.1"
    conexion = pymysql.connect(**opciones)
    try:
        with conexion.cursor() as cursor:
            cursor.execute(sql, parametros)
            return [{k: str(v) if hasattr(v, "isoformat") else v for k, v in f.items()}
                    for f in cursor.fetchall()]
    finally:
        conexion.close()


@mcp.tool()
def buscar_cargos(familia: str = "", nivel: str = "", solo_sin_titular: bool = False) -> dict:
    """Busca cargos por familia funcional y nivel. Devuelve título original, traducción y estado."""
    sql = """SELECT c.codigo, c.titulo_original, c.idioma_titulo, c.titulo_traduccion,
               c.familia_funcional, c.nivel,
               NOT EXISTS (SELECT 1 FROM vinculo v WHERE v.id_cargo = c.id_cargo) AS sin_titular,
               COALESCE((SELECT GROUP_CONCAT(DISTINCT a.estado_evidencia SEPARATOR '; ') FROM afirmacion a
                 WHERE a.sujeto_tipo = 'cargo' AND a.sujeto_id = c.id_cargo AND a.es_historico = 0),
                 'Sin evidencia registrada') AS estado
             FROM cargo c
             WHERE (%s = '' OR c.familia_funcional LIKE CONCAT('%%', %s, '%%'))
               AND (%s = '' OR c.nivel LIKE CONCAT('%%', %s, '%%'))"""
    if solo_sin_titular:
        sql += " AND NOT EXISTS (SELECT 1 FROM vinculo v WHERE v.id_cargo = c.id_cargo)"
    filas = consultar(sql + " ORDER BY c.familia_funcional, c.nivel", (familia, familia, nivel, nivel))
    return {"cargos": filas, "nota": "Solo lo registrado en la base; no implica cobertura total."}


@mcp.tool()
def ver_afirmaciones(codigo: str) -> dict:
    """Afirmaciones de un cargo o persona por su código (DEMO-C-... o DEMO-P-...)."""
    for tipo, tabla, clave in (("cargo", "cargo", "id_cargo"), ("persona", "persona", "id_persona")):
        sujeto = consultar(f"SELECT {clave} AS id FROM {tabla} WHERE codigo = %s", (codigo,))
        if sujeto:
            filas = consultar(
                """SELECT a.atributo, a.valor, a.version, a.es_historico, a.estado_evidencia,
                          a.estado_vigencia, COALESCE(f.codigo, f.url) AS fuente, f.titulo_documento,
                          f.fecha_dato, f.fecha_consulta
                   FROM afirmacion a JOIN fuente f ON f.id_fuente = a.id_fuente
                   WHERE a.sujeto_tipo = %s AND a.sujeto_id = %s ORDER BY a.atributo, a.version""",
                (tipo, sujeto[0]["id"]))
            return {"codigo": codigo, "tipo": tipo, "afirmaciones": filas}
    return {"error": f"No existe un cargo o persona con el código {codigo}"}


if __name__ == "__main__":
    mcp.run()
