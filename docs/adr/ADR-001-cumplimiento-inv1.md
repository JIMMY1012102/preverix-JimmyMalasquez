# ADR-001 · Dónde se hace cumplir INV-1 («una afirmación sin fuente no se guarda»)

**Estado:** Aceptada · **Fecha:** 2026-12-05

## Contexto

PREVERIX existe para entregar evidencias verificables. Si una afirmación entra sin fuente, el equipo comercial podría acudir a un cargo inexistente o a un área reestructurada, que es el riesgo central del D0 (R-01). La afirmación llega por varios caminos: el extractor con IA (Gemini), la edición manual del analista y, en el Día 3, los datos de prueba. El extractor, además, puede alucinar o ser manipulado por el texto de la fuente (INV-7). El stack es PHP y MySQL (`tech.md`).

## Decisión

INV-1 se hace cumplir **en ambas capas**:

1. **Base de datos (última barrera):** `afirmacion.id_fuente INT NOT NULL` con clave foránea a `fuente`, y `texto_literal TEXT NOT NULL`. Cualquier inserción sin fuente falla con error de integridad, venga de donde venga.
2. **Aplicación (primera barrera):** `ValidadorSalida` rechaza antes de insertar toda propuesta del extractor sin `id_fuente` válido, sin texto literal o con un texto literal que no aparece en el texto de la fuente. El rechazo se guarda en `descarte_extraccion` con su motivo.

## Alternativas descartadas

- **Solo en la base de datos.** Garantiza integridad, pero no puede verificar que el texto literal esté en la fuente ni explicar el motivo al analista. Los errores serían mensajes de MySQL poco útiles.
- **Solo en la aplicación.** Da buenos mensajes, pero cualquier ruta que escriba sin pasar por PHP (un script de carga, una consulta manual, un cambio futuro) saltaría la regla. Para un invariante «siempre cumplido» no es suficiente.
- **Validar con otra llamada al modelo.** Añade costo y un segundo punto de alucinación; la comprobación de subcadena es determinista y barata.

## Consecuencias

- **Positivas:** una afirmación sin fuente es imposible de guardar; los descartes quedan auditables; la prueba del Día 3 es directa (insertar sin fuente y esperar el error).
- **Negativas:** la regla está duplicada y hay que mantenerla coherente en dos lugares; los datos de prueba también necesitan fuente.
- **Límite conocido:** el control de subcadena exige coincidencia literal. Una cita con espacios o saltos de línea distintos se rechaza; se normalizan los espacios antes de comparar. El control prueba que la cita existe en el texto, no que la interpretación del modelo sea correcta; eso lo revisa el analista antes de aprobar.
