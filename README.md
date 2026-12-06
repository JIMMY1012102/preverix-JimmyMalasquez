# PREVERIX · Especificación del PMV (Día 2)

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
