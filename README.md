# PREVERIX · PMV (Días 2 y 3)

## Instalación en XAMPP para Linux (antiX, 64 bits)

Los comandos se ejecutan desde la carpeta del repositorio.

1. Instalar XAMPP para Linux desde https://www.apachefriends.org (queda en `/opt/lampp`):
   `chmod +x xampp-linux-x64-*-installer.run && sudo ./xampp-linux-x64-*-installer.run`
2. Iniciar los servicios: `sudo /opt/lampp/lampp start`
3. Importar la base (`schema.sql` borra la base `preverix` si ya existe):
   `/opt/lampp/bin/mysql -u root < database/schema.sql`
   `/opt/lampp/bin/mysql -u root < database/seed.sql`
4. Crear la configuración: `cp app/config.example.php app/config.local.php` (XAMPP usa `root` sin clave).
5. Copiar el proyecto al servidor: `sudo mkdir -p /opt/lampp/htdocs/preverix && sudo cp -r app /opt/lampp/htdocs/preverix/`
6. Abrir `http://localhost/preverix/app/public/` (phpMyAdmin: `http://localhost/phpmyadmin`).

### Día 4 · Motor de IA

1. Volver a importar `database/schema.sql` y `database/seed.sql` (cambió el esquema).
2. `cp .env.example .env` y escribir la clave en `GEMINI_API_KEY`. El archivo `.env` no se sube.
3. Se necesita la extensión cURL de PHP (`sudo apt install php-curl`).
4. Redactar `prompts/extractor_v1.md` y abrir «Extraer afirmaciones». Textos en [docs/textos-prueba-dia4.md](docs/textos-prueba-dia4.md).
5. Servidor MCP: ver [mcp/README.md](mcp/README.md).

Bitácora del Día 4: [docs/bitacora-dia4.md](docs/bitacora-dia4.md)

Bitácora del Día 3: [docs/bitacora-dia3.md](docs/bitacora-dia3.md)

---

## Especificación (Día 2)

**Universidad Nacional de Cañete · Ingeniería de Sistemas · Inteligencia Artificial · VI ciclo · 2026-II**
**Docente:** Dra. Amanda Durán Carhuamaca
**Equipo:** 1 (equipo de una persona)
**Integrante:** Malasquez Laredo, Jimmy Alexander (responsable de todos los archivos)

## Descripción del PMV (cinco líneas)

1. PREVERIX ayuda al equipo comercial B2B de un proveedor industrial de FRP/PRFV (rejillas, plataformas y tuberías) a entrar a un cliente al que nunca le ha vendido: Minera Las Bambas.
2. Construye una base de evidencias públicas: cada cargo, persona y vínculo queda respaldado por una fuente con fecha de consulta.
3. Un extractor con IA (Gemini, salida JSON) convierte texto pegado manualmente en afirmaciones atómicas; sin fuente no se guarda nada.
4. Un auditor (n8n + servidor MCP de solo lectura) lista los vacíos de la matriz de investigación sin modificar datos.
5. Un agente estratega propone el plan R01 hacia la primera solicitud de cotización por vía oficial, separando pertinencia de confianza.

## Documentos del repositorio

| Documento | Enlace |
|---|---|
| Contexto del producto (steering) | [.kiro/steering/product.md](.kiro/steering/product.md) |
| Stack obligatorio (steering) | [.kiro/steering/tech.md](.kiro/steering/tech.md) |
| Estructura y convenciones (steering) | [.kiro/steering/structure.md](.kiro/steering/structure.md) |
| Reglas e invariantes (steering) | [.kiro/steering/reglas-preverix.md](.kiro/steering/reglas-preverix.md) |
| Requisitos | [.kiro/specs/preverix-pmv/requirements.md](.kiro/specs/preverix-pmv/requirements.md) |
| Diseño | [.kiro/specs/preverix-pmv/design.md](.kiro/specs/preverix-pmv/design.md) |
| Tareas (insumo del Día 3) | [.kiro/specs/preverix-pmv/tasks.md](.kiro/specs/preverix-pmv/tasks.md) |
| D0 corregido | [docs/D0.pdf](docs/D0.pdf) |
| Validación y trazabilidad | [docs/validacion.md](docs/validacion.md) |
| ADR-001 · Dónde se hace cumplir INV-1 | [docs/adr/ADR-001-cumplimiento-inv1.md](docs/adr/ADR-001-cumplimiento-inv1.md) |
| ADR-002 · Servidor MCP de solo lectura | [docs/adr/ADR-002-mcp-solo-lectura.md](docs/adr/ADR-002-mcp-solo-lectura.md) |

> Este repositorio no contiene claves de API. El archivo `.env` está en `.gitignore`.
