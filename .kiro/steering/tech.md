# tech.md · Stack obligatorio

Este stack es **fijo**. No se proponen tecnologías distintas (React, Node, PostgreSQL, Laravel, etc.). Si una propuesta generada las incluye, se corrige y se regenera.

| Capa | Tecnología |
|---|---|
| Aplicación web | PHP y MySQL sobre XAMPP; HTML, CSS y JavaScript **sin frameworks**. |
| Inteligencia artificial | API de Gemini con salida estructurada en JSON. |
| Acceso del agente a los datos | Servidor MCP en Python, **de solo lectura**. |
| Orquestación | n8n. |
| Versiones y diagramas | GitHub; diagramas en Mermaid dentro de los archivos `.md`. |

## Restricciones derivadas

- La clave de la API de Gemini vive solo en `.env` (ignorado por Git). Nunca en el repositorio.
- PHP accede a MySQL con PDO y consultas preparadas.
- La salida de Gemini se pide con esquema JSON (`responseMimeType: application/json` y `responseSchema`) y se valida otra vez en PHP antes de guardar.
- El servidor MCP usa un usuario de MySQL con permiso `SELECT` únicamente.
- Los flujos de n8n se exportan como JSON y se versionan en `n8n/`.
- Sin dependencias de JavaScript de terceros en el navegador.
