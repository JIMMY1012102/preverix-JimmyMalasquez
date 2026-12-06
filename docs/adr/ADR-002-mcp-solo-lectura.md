# ADR-002 · El servidor MCP es de solo lectura

**Estado:** Aceptada · **Fecha:** 2026-12-05

## Contexto

El Auditor y el Agente estratega son componentes de IA que consultan la base de evidencias a través de un servidor MCP en Python (`tech.md`). Ambos procesan datos que vienen de textos públicos no controlados. Si el agente pudiera escribir, una fuente con instrucciones ocultas (INV-7) o una alucinación podría crear o modificar afirmaciones saltándose las reglas de validación de la aplicación (INV-1, INV-5, INV-6). El D0 deja fuera la rebúsqueda automática para rellenar vacíos sin intervención humana, precisamente por este riesgo.

## Decisión

El servidor MCP expone **solo herramientas de lectura** (`leer_expediente`, `listar_matriz`, `listar_directorio`, `listar_afirmaciones`) y se conecta con un usuario de MySQL con permiso `SELECT` únicamente. Toda escritura pasa por la aplicación PHP, con la aprobación del analista.

## Alternativas descartadas

- **MCP con escritura limitada** (por ejemplo, crear afirmaciones «Sugerido por PREVERIX»). Ahorraría un paso al analista, pero abre un camino de escritura que no pasa por `ValidadorSalida`. Se descartó por riesgo de INV-1 e INV-7.
- **Permisos de lectura y escritura con validación solo en el prompt.** Una instrucción en el prompt no es un control de seguridad; el texto de una fuente puede contradecirla.
- **Dar a los agentes acceso directo a MySQL.** Elimina la capa de herramientas con nombre y alcance definido, y complica la auditoría de qué consultó cada agente.

## Consecuencias

- **Positivas:** el Auditor y el Agente no pueden alterar la base aunque fallen o los manipulen (R-08, criterio 3); la superficie de ataque es mínima; las pruebas son simples (cualquier intento de escritura debe fallar).
- **Lo que se pierde:** el agente no puede guardar sus hallazgos ni marcar tareas como hechas; el analista debe copiar o aprobar a mano las propuestas, con más fricción. Tampoco hay rellenado automático de vacíos: cada vacío que detecta el Auditor requiere una acción humana.
- **Mitigación:** las salidas del Auditor y del Agente se devuelven como JSON a la aplicación, que las muestra al analista para decidir qué se guarda.
