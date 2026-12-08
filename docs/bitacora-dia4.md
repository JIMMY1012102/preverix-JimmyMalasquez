# Bitácora · Día 4 · Motor de IA

Equipo 1 · Malasquez Laredo, Jimmy Alexander

## Versiones del prompt del extractor

| Versión | Qué cambió | Por qué |
|---|---|---|
| v1 | Primera versión. Punto 5: «Si una persona ocupa un cargo, pon en sujeto a la persona y en valor el cargo». | Base inicial. Resultado: con el Texto A dio 4 afirmaciones de 5 esperadas. |
| v2 | Punto 5: usar `vinculo` cuando una persona ocupa un cargo o está a cargo de un área, y registrar aparte con `titulo` cada cargo que exista en la empresa. | Recuperar la afirmación que faltaba en v1. Resultado: A 5/5/0, B 3/3/0, C 2/2/0 (sin las funciones). A repetido aceptó 2 afirmaciones nuevas porque registró áreas como cargos. |
| v3 | Punto 5: solo un puesto o cargo individual va como `titulo`; una gerencia, superintendencia o área nunca va como `titulo`. Se llenó el encabezado (propósito, entradas, salida, reglas, cambios). | Evitar que las áreas se registren como cargos (falla de v2 en A repetido). Primer resultado: A 5/3/2, con 2 descartes por INV-8 porque el modelo omitió «DEMO» en los nombres. Esto se corrigió en el verificador, no en el prompt (ver abajo). |

Consultas a una IA sobre el prompt: consulté a Claude (Anthropic) sobre el contenido del prompt del extractor y apliqué sus correcciones. Texto literal de la consulta: 

### Corrección del prefijo DEMO en el verificador

Con v3, el modelo devolvía los nombres sin el prefijo «DEMO» (por ejemplo «Rosa Quispe Tello»). INV-8 (`resolverSujeto`) los rechazaba porque solo admite personas simuladas. En `app/src/Servicios/Verificador.php`, función `evaluar`, se agregó un paso: si el sujeto es una persona y «DEMO » + sujeto aparece literalmente en la fuente, se restituye el prefijo antes de aplicar las reglas. No se agrega «DEMO» a nombres que no estén así en la fuente. En la ejecución final, el Texto A repetido volvió a omitir «DEMO» y la corrección lo restituyó: la afirmación cayó en VR-7 (repetida) y no en INV-8.

### Ejecución final (v3) y modelo por texto

| Texto | Modelo | Propuestas / aceptadas / descartadas |
|---|---|---|
| A | `gemini-3.6-flash` | 5 / 5 / 0 |
| B | `gemini-3.6-flash` | 3 / 3 / 0 |
| C | `gemini-3.5-flash-lite` | 2 / 1 / 1 (VR-2) |
| A otra vez | `gemini-3.5-flash-lite` | 5 / 2 / 3 (VR-7 ×3) |

El detalle y los veredictos están en [pruebas-dia4.md](pruebas-dia4.md). Pendientes que deja v3: E3 no creó el cargo de la vacante (el modelo Lite devolvió «S&amp;eacute;nior» con entidad HTML y VR-2 lo descartó), E4 aceptó 2 afirmaciones nuevas (sujeto escrito de otra forma) y el verificador convierte en cargo un área que llega como valor de `vinculo` («Superintendencia de Contratos»).

## Dónde está cada regla

| Regla | Archivo | Función |
|---|---|---|
| VR-1 Esquema | `app/src/Servicios/Verificador.php`; reintento en `app/vistas/extraer-afirmaciones.php` | `vr1Esquema` |
| VR-2 Literalidad | `app/src/Servicios/Verificador.php` | `vr2Literalidad` |
| VR-3 Inferencia | igual | `vr3Inferencia` |
| VR-4 Estado y vigencia | igual | `vr4EstadoVigencia` |
| VR-5 Experiencia y vacante | igual | `vr5ExperienciaYVacante` |
| VR-6 Instrucción incrustada | igual | `vr6Instruccion` y `fragmentosDeInstruccion` |
| VR-7 Idempotencia | igual | `vr7Idempotencia` |
| VR-8 Descartes | igual | `vr8RegistrarDescarte` |

## Enmiendas a design.md

| # | Decía | Dice ahora | Por qué |
|---|---|---|---|
| E-8 | `fuente` sin tipo de verificación ni texto | `fuente.clase` y `fuente.texto` | VR-4 y VR-2 |
| E-9 | Fuente simulada nunca oficial | Una fuente `DEMO-` puede ser oficial del cliente | El Texto A es simulado y oficial |
| E-10 | `afirmacion` solo con `sujeto_id` | Agrega `sujeto_texto` | Conservar áreas que no son entidad |
| E-11 | `descarte_extraccion` sin regla | Agrega `regla` | VR-8 |
| E-12 | Contrato del extractor de la sección 5.3 | Esquema de la sección 3.1 del Documento 4 | Esquema obligatorio |
| E-13 | Familia y nivel registrados a mano | Para cargos extraídos se asignan por palabras del título | El esquema no siempre los trae |

## Prompts usados con el agente de código

Herramienta: Claude (Anthropic). Prompt literal, con el Documento 4 adjunto:

> ahora este es el documento4

El agente generó el verificador, la pantalla y el servidor MCP. En el prompt del extractor dejó el encabezado y preguntas guía, no las instrucciones para el modelo. Sobre el contenido del prompt consulté a Claude y apliqué sus correcciones (ver «Versiones del prompt del extractor»).

### Cierre del Día 4 con Claude Code (Claude Opus 5.5)

El agente de código ejecutó lo siguiente, sin editar los prompts:

1. Cambió `GEMINI_MODEL` en `.env` a `gemini-3.6-flash`, porque al iniciar aún decía `gemini-3.5-flash-lite`. Procesó A, B, C y A otra vez con `extractor_v3` desde `?p=extraer`. Ante el 503 en C, probó otros modelos Flash y, con mi autorización, usó `gemini-3.5-flash-lite` para C y A repetido (ver Contingencias).
2. Configuró el MCP según `mcp/README.md`:
   - creó `.venv` e instaló `mcp/requirements.txt`;
   - creó el usuario `preverix_mcp` solo con `SELECT ON preverix.*` (`sudo mariadb`, con mi permiso) y puso una clave generada en `MCP_DB_PASSWORD` de `.env`;
   - creó `.vscode/mcp.json` y `.mcp.json`;
   - probó `buscar_cargos` por stdio y verificó que el INSERT falla con `ERROR 1142`.
3. Llenó `docs/pruebas-dia4.md` y esta bitácora con los resultados observados.

No tocó otras bases de datos ni hizo commit.

## Contingencias

| Momento | Problema | Medida |
|---|---|---|
| Pruebas con v1 a v3 | Error 503 («high demand») con `gemini-3.8-flash` y después con `gemini-3.6-flash` | Se cambió a `gemini-3.6-flash` y luego a `gemini-3.5-flash-lite`. |
| Ejecución final, Texto C | 503 con `gemini-3.6-flash` en 10 intentos (5 seguidos y 5 a un minuto). También 503 con `gemini-3.8-flash`, `gemini-3.7-flash`, `gemini-3.5-flash` y `gemini-flash-latest`. 404 con `gemini-2.5-flash` (no disponible para claves nuevas). | C y A repetido se procesaron con `gemini-3.5-flash-lite`, el modelo que la API recomendó en el 404. A y B se habían procesado con `gemini-3.6-flash`. Los intentos fallidos no guardaron nada. |

No se usó Groq.
