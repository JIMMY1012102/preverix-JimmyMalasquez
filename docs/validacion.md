# validacion.md · Validación de la especificación (Día 2)

Autor y responsable de todos los archivos: Malasquez Laredo, Jimmy Alexander (equipo de una persona).

## A. Del D0 a la especificación

Los ocho requisitos del D0 se conservaron con su número como identificador estable (R-01 a R-08).

| # D0 | Requisito del D0 (resumen) | Identificador en `requirements.md` | Componente |
|---|---|---|---|
| 1 | Rechazar afirmaciones sin fuente ni fragmento de respaldo | R-01 | 4. Extractor con IA |
| 2 | Tablas independientes para empresa, sede, cargo, persona y vínculo | R-02 | 2. Base de evidencias |
| 3 | Tratar directivas dentro del texto fuente como texto no confiable | R-03 | 4. Extractor con IA |
| 4 | Inferencias de IA con estado «Sugerido por PREVERIX» | R-04 | 3. Directorio y mapa |
| 5 | Corroborar solo con dominios origen distintos | R-05 | 2. Base de evidencias |
| 6 | Registrar por separado fecha del dato y fecha de consulta; vigencia a 12 meses | R-06 | 2. Base de evidencias |
| 7 | Bloquear personas sin fuente oficial y sin prefijo «DEMO-» | R-07 | 2. Base de evidencias |
| 8 | El Auditor lista las celdas de la matriz sin cargos verificados | R-08 | 5. Auditor |

## B. Trazabilidad de invariantes

| Invariante | Requisito que lo cubre | Elemento de `design.md` que lo hace cumplir |
|---|---|---|
| INV-1 | R-01 (criterios 1 a 3) | `afirmacion.id_fuente` `NOT NULL` con clave foránea y `texto_literal NOT NULL`; `ValidadorSalida` |
| INV-2 | R-12 (criterio 1) y R-02 (criterio 1) | Campos `cargo.titulo_original`, `cargo.idioma_titulo` y `cargo.titulo_traduccion` |
| INV-3 | R-02 (criterios 2 a 4) y R-15 | Tablas separadas `cargo`, `persona` y `vinculo`; `vinculo.id_cargo` opcional; `persona` sin campo de cargo |
| INV-4 | R-06 (criterios 1 y 2) | `fuente.fecha_consulta` `NOT NULL` y `fuente.fecha_dato` `NULL` |
| INV-5 | R-04 (criterios 1 y 2) y R-05 (criterio 1) | Catálogos `estado_evidencia` (7) y `estado_vigencia` (3) con clave foránea en `afirmacion`; pantalla «Directorio y mapa» |
| INV-6 | R-11 (criterios 1 y 2) | `afirmacion.version`, `afirmacion.es_historico`, `afirmacion.id_afirmacion_anterior` y disparador `trg_afirmacion_no_sobrescribir` |
| INV-7 | R-03 (criterios 1 a 4) | `ExtractorServicio` con el delimitador `<<<FUENTE>>>` y `ValidadorSalida`; contrato del Extractor en la sección 5.3 |
| INV-8 | R-07 (criterios 1 y 3) | `persona.codigo` con `CHECK` de prefijo `DEMO-`, `PersonaRepositorio` y ausencia de columnas de correo y teléfono |

Cada invariante también está definido en `.kiro/steering/reglas-preverix.md`, sección 4.

## C. Cinco correcciones a lo generado por la herramienta

La herramienta de generación fue Claude (ver bloque D). En cada caso se contrastó el borrador generado a partir del D0 contra el Documento 2.

| # | Qué generó la herramienta | Por qué era incorrecto o insuficiente | Cómo quedó |
|---|---|---|---|
| 1 | R-03 del D0 aceptaba que, ante una inyección de instrucciones, el estado resultante fuera «Sugerido por PREVERIX» **o** «Reportado por tercero». | Un criterio con dos resultados posibles no es comprobable. Además INV-7 exige que el texto no controle el sistema, y «Reportado por tercero» es un estado que el propio texto podría inducir. | R-03 fija un único resultado: el estado queda en «Sugerido por PREVERIX» (criterio 2). Se añaden el aislamiento del texto como bloque delimitado (criterio 4) y el rechazo de salidas fuera del esquema (criterio 3). |
| 2 | El D0 exigía la sede como atributo **obligatorio** del vínculo e incluía la entidad `sede`, que no está entre las nueve entidades del Documento 2. | El Documento 2 dice que el cargo del vínculo es opcional y que las nueve entidades son un mínimo; una sede obligatoria obligaba a inventar datos cuando la fuente no la precisa. | `sede` se mantiene como tabla adicional y `vinculo.id_sede` es opcional, con `vinculo.ambito` = «no_especificado» cuando la fuente no la indica (R-13). |
| 3 | R-01 del D0 solo comprobaba el caso «JSON sin identificador de fuente». | No cubría una afirmación con fuente válida pero con una cita inventada, que es la forma real de alucinación y viola INV-1 en la práctica. | R-01 añade que el texto literal debe existir en el texto de la fuente (criterio 2) y que la base rechaza la inserción sin fuente (criterio 3). `ValidadorSalida` verifica la subcadena. |
| 4 | R-05 del D0 definía la independencia como «dominios URL distintos» y nada más. | Un subdominio del mismo sitio cuenta como otra URL, y los documentos sin enlace (PDF o memoria) no tienen dominio, por lo que la regla fallaba. | R-05 usa el dominio registrable y, si no hay enlace, la organización emisora (`fuente.dominio_origen` y `fuente.organizacion_emisora`). |
| 5 | R-07 del D0 solo bloqueaba personas sin fuente oficial y sin prefijo «DEMO-». | No cubría la segunda mitad de INV-8: que no existan campos de correo ni teléfono personal. Tampoco impedía que un código «DEMO-» se usara para una persona real. | R-07 añade el criterio 3 (sin columnas de correo ni teléfono) y el diseño agrega `CHECK (es_simulada = 0 OR codigo LIKE 'DEMO-%')` y `persona.es_simulada`. |

Observación adicional: en el D0, los requisitos 1 a 3 citaban como origen «Regla 2.5». Se reasignaron los orígenes con la tabla del Documento 2, sección 3.2 (INV-1 a Regla 1, INV-2 e INV-3 a Regla 2, INV-7 a Regla 4).

## D. Registro de uso de IA

**Herramienta utilizada:** Claude (Anthropic). No se usó Kiro para generar los archivos; se aplicó la contingencia del Documento 2, sección 8: los mismos archivos se generaron en las mismas rutas con otro agente, y se declara aquí. Los archivos de `.kiro/` se crearon con el formato de steering y de especificación (requisitos, diseño, tareas) para que Kiro los pueda abrir.

**Prompts principales, en texto literal:**

1. Adjunté el documento «Reto PREVERIX · Documento 2 · Día 2 · Especificar y diseñar» y escribí:
   > ahora, esto necesito hacerlo plis
2. Adjunté mi D0 (D1_Malasquez_Laredo_Jimmy_Alexander_D01.docx) y escribí:
   > en el caso solo soy yo Malasquez Laredo Jimmy Alexander, y m idocumento 1 del reto es este :
3. Adjunté el Documento 1 del reto (Caso y entrega del Día 1) y escribí:
   > este es el documento 1

**Qué se aceptó:** la estructura de archivos, la redacción en notación EARS, el modelo de datos con las nueve entidades, los diagramas C4 y entidad-relación en Mermaid, los tres contratos JSON, los dos ADR y el plan de tareas.

**Qué se corrigió:** lo descrito en el bloque C.

**Documento 1 incorporado:** las seis reglas, los siete estados de evidencia y los tres de vigencia de `reglas-preverix.md` se copiaron del Documento 1 (secciones 2.5 y 2.6) después de la primera generación. Las reglas 3, 5 y 6 se cubren con los criterios R-17 (4), R-19 (5) y R-18 (4).

**Nota:** el D0 no incluía observaciones recibidas, por lo que `D0.pdf` es el D0 original convertido a PDF.
