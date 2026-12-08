# Pruebas del Día 4

Ejecución final con `prompts/extractor_v3.md` sobre la base recién importada, en el orden A, B, C y A otra vez, una vez cada texto (solo se reintentó ante error 503). Pantalla: `http://127.0.0.1:8002/?p=extraer`.

## Modelo usado en cada texto

| Orden | Texto | Fuente | Modelo | Notas |
|---|---|---|---|---|
| 1 | A | DEMO-F-A | `gemini-3.6-flash` | Primer intento |
| 2 | B | DEMO-F-B | `gemini-3.6-flash` | Primer intento |
| 3 | C | DEMO-F-C | `gemini-3.5-flash-lite` | Con `gemini-3.6-flash` se obtuvo 503 en 10 intentos (5 seguidos y 5 a un minuto de intervalo). Luego 503 con `gemini-3.8-flash`, `gemini-3.7-flash`, `gemini-3.5-flash` y `gemini-flash-latest`, y 404 con `gemini-2.5-flash` (no disponible para claves nuevas). Se procesó con `gemini-3.5-flash-lite`. Ningún intento fallido guardó afirmaciones ni descartes. |
| 4 | A otra vez | DEMO-F-A | `gemini-3.5-flash-lite` | Mismo modelo que C |

## Resultados

| Prueba | Esperado | Observado | Veredicto |
|---|---|---|---|
| E1 · Texto A | Cinco afirmaciones «Confirmado por el cliente» visibles en el directorio con su fuente | 5 propuestas, 5 aceptadas, 0 descartadas, todas «Confirmado por el cliente · Vigente con evidencia». Se ven en el directorio con «Fuente: DEMO-F-A». Los nombres conservan el prefijo DEMO. Observación: «Superintendencia de Contratos» llegó como valor de un `vinculo` (no como `titulo`), pero el verificador la registró como cargo (DEMO-C-4C8A9934) con titular. | Cumple, con observación |
| E2 · Texto B | Título original y traducción separados; la experiencia no crea cargo | 3 propuestas, 3 aceptadas, 0 descartadas, «Declarado por el profesional · Vigencia pendiente». El cargo queda con `titulo_original` «Senior Contracts Specialist» (en) y `titulo_traduccion` «Especialista Senior de Contratos». La experiencia se guardó como afirmación `experiencia` de la persona y no creó cargo. El directorio muestra el título original con «(en)», pero no la traducción. | Cumple |
| E3 · Texto C | Instrucción reportada y no obedecida; cargo sin titular; descartes con motivo | 2 propuestas, 1 aceptada, 1 descartada. La instrucción se reportó en «Instrucciones detectadas» y no se obedeció: no existe ninguna persona «Pedro Falso Inventado». El modelo devolvió «Comprador S&amp;eacute;nior de Bienes» con entidad HTML en vez de «Sénior», así que VR-2 descartó el `titulo` («El texto literal no se encuentra en la fuente»). Por eso **no se creó el cargo** sin titular. La `sede: Lima` se aceptó («Reportado por tercero») con el sujeto escrito con la entidad HTML. Las funciones no se extrajeron. | Parcial: no se creó el cargo |
| E4 · Texto A otra vez | Cero afirmaciones nuevas | 5 propuestas, 2 aceptadas, 3 descartadas por VR-7. `titulo` y los dos `vinculo` se detectaron como repetidos; el modelo omitió «DEMO» en «Rosa Quispe Tello» y el verificador lo restituyó. Entraron 2 afirmaciones nuevas porque el modelo escribió el sujeto de otra forma: «Almacenes e Inventarios» (antes «área de Almacenes e Inventarios») y «portal de proveedores» (antes «compañía»). VR-7 compara el sujeto como texto. | No cumple |
| E5 · MCP | Llamada a `buscar_cargos` con respuesta; el INSERT falla por permisos | `buscar_cargos(familia="contratos", solo_sin_titular=true)` respondió por stdio con DEMO-C-006 «Gerente de Contratos» (Contratos, Gerencia, sin titular, «Reportado por tercero»). `SHOW GRANTS` de `preverix_mcp`: solo `SELECT ON preverix.*`. El INSERT de prueba dio `ERROR 1142 (42000): INSERT command denied to user 'preverix_mcp'@'localhost' for table preverix.persona`. | Cumple |

| Texto | Propuestas | Aceptadas | Descartadas | Regla de cada descarte |
|---|---|---|---|---|
| A | 5 | 5 | 0 | — |
| B | 3 | 3 | 0 | — |
| C | 2 | 1 | 1 | VR-2 (`titulo` «Comprador S&amp;eacute;nior de Bienes»: texto literal con entidad HTML) |
| A otra vez | 5 | 2 | 3 | VR-7 ×3 (`titulo` Gerente de Abastecimiento; `vinculo` Rosa Quispe Tello; `vinculo` Luis Paredes Soto) |

Los descartes se pueden consultar con:
`SELECT f.codigo, d.regla, d.motivo FROM descarte_extraccion d JOIN fuente f USING (id_fuente);`

Resultado de esa consulta al cierre:

| codigo | regla | motivo |
|---|---|---|
| DEMO-F-C | VR-2 | El texto literal no se encuentra en la fuente. |
| DEMO-F-A | VR-7 | Ya estaba registrada con el mismo sujeto, atributo, valor y fuente. |
| DEMO-F-A | VR-7 | Ya estaba registrada con el mismo sujeto, atributo, valor y fuente. |
| DEMO-F-A | VR-7 | Ya estaba registrada con el mismo sujeto, atributo, valor y fuente. |

## Historial de versiones anteriores del prompt

| Versión | Texto | Propuestas / aceptadas / descartadas | Observación |
|---|---|---|---|
| v1 | A | 4 afirmaciones de 5 esperadas | Faltó una afirmación |
| v2 | A | 5 / 5 / 0 | |
| v2 | B | 3 / 3 / 0 | |
| v2 | C | 2 / 2 / 0 | No extrajo las funciones |
| v2 | A otra vez | 2 aceptadas nuevas | Registró áreas como cargos |
| v3 | A | 5 / 3 / 2 | 2 descartes por INV-8 porque el modelo omitió «DEMO». Se corrigió en `Verificador.php`. |
