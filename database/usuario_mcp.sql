-- Usuario propio del servidor MCP: SOLO SELECT. Cambiar CAMBIAR_CLAVE antes de ejecutar.
CREATE USER IF NOT EXISTS 'preverix_mcp'@'localhost' IDENTIFIED BY 'CAMBIAR_CLAVE';
GRANT SELECT ON preverix.* TO 'preverix_mcp'@'localhost';
