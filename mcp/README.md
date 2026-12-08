# Servidor MCP de solo lectura

Herramientas: `buscar_cargos(familia, nivel, solo_sin_titular)` y `ver_afirmaciones(codigo)`.

## Instalación (Linux)

Desde la carpeta del repositorio:

1. `sudo apt install python3-venv`
2. `python3 -m venv .venv && .venv/bin/pip install -r mcp/requirements.txt`
3. Crear el usuario de solo lectura (cambiar antes la clave en una copia, sin subirla):
   `sed 's/CAMBIAR_CLAVE/TU_CLAVE/' database/usuario_mcp.sql | sudo mariadb`
4. Poner esa clave en `.env` (`MCP_DB_PASSWORD`).

## Visual Studio Code

Crear `.vscode/mcp.json` (la carpeta está ignorada por Git):

```json
{
  "servers": {
    "preverix": {
      "type": "stdio",
      "command": "${workspaceFolder}/.venv/bin/python",
      "args": ["${workspaceFolder}/mcp/servidor.py"]
    }
  }
}
```

Iniciar el servidor desde ese archivo («Start») y preguntar en el chat, en modo agente:
«Usa preverix: ¿qué cargos de la familia contratos no tienen titular?»

## Prueba de solo lectura

```bash
mariadb -u preverix_mcp -p preverix -e "INSERT INTO persona (codigo, nombre_completo) VALUES ('DEMO-X', 'DEMO prueba')"
```

Debe fallar con `ERROR 1142 ... INSERT command denied`.
