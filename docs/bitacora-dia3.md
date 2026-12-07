# Bitácora · Día 3 · Base de evidencias y aplicación núcleo

Equipo 1 · Malasquez Laredo, Jimmy Alexander

## A. Prompts

**Herramienta:** Claude (Anthropic), agente de código en la nube. No se usó Visual Studio Code ni Antigravity para generar el código.

Prompt literal (se adjuntó el Documento 3 y el enlace del repositorio):

> https://github.com/JIMMY1012102/preverix-JimmyMalasquez , help

No se enviaron por separado los cuatro prompts de la sección 6 del Documento 3: el agente generó esquema, semilla, aplicación y pruebas en una sola sesión, sin pausa de confirmación antes del esquema.

**Revisión (intentos de romper los invariantes, ejecutados en MariaDB 10.11 sin modo estricto):**

| Intento | Resultado |
|---|---|
| Afirmación sin fuente, con fuente nula o inexistente (INV-1) | Rechazado |
| Estado de evidencia o vigencia fuera de la lista (INV-5) | Rechazado |
| `UPDATE` del valor o `DELETE` de una afirmación (INV-6) | Rechazado |
| Persona sin `DEMO-` o marcada como real (INV-8) | Rechazado |
| Fuente sin fecha de consulta (INV-4) | Rechazado |
| Fuente o cargo simulado sin código `DEMO-` (INV-8) | Rechazado |

## B. Tres explicación:

Este código hace que no pueda guardar un dato si no digo de dónde salió. NOT NULL no deja el campo de la fuente vacío, y la clave foránea (FOREIGN KEY) revisa que esa fuente exista en la tabla fuente. Así, aunque alguien inserte directo desde phpMyAdmin sin pasar por mi formulario, la base lo rechaza. Cumple INV-1.


**1. INV-1** (`database/schema.sql`, tabla `afirmacion`)

```sql
id_fuente INT NOT NULL,
FOREIGN KEY (id_fuente) REFERENCES fuente(id_fuente)
```

`NOT NULL` obliga a indicar una fuente y la clave foránea obliga a que exista. Vale también para un `INSERT` directo en phpMyAdmin.

**2. INV-6** (`database/schema.sql`, disparador `trg_afirmacion_no_sobrescribir`)

Antes de cualquier `UPDATE` comprueba que lo único que cambie sea pasar la versión actual a histórica. Si cambia el valor, la fuente u otro dato, lanza un error con `SIGNAL`.

**3. Versión nueva** (`app/src/Repositorios/AfirmacionRepositorio.php`, método `guardar`)

```php
consulta("UPDATE afirmacion SET es_historico = 1, estado_vigencia = 'Histórico' WHERE id_afirmacion = ?", [$idAnterior]);
$version = $previa['version'] + 1;
```

Dentro de una transacción marca la versión anterior como histórica e inserta otra con número mayor. Si algo falla, `rollBack` deja todo como estaba (INV-6).

## C. Tareas de tasks.md

| Tarea | Estado |
|---|---|
| 1. Entorno y esqueleto | Parcial: `app/`, `database/`, PDO. `mcp/`, `n8n/` y `.env` con Gemini quedan para los días siguientes |
| 2. Esquema | Hecha, salvo 2.5 (usuario de solo lectura, se necesita con el MCP) |
| 3. Pruebas del esquema | Hecha |
| 4. Ficha de expediente | Hecha. 4.2 cambia: se permite más de un expediente (E-4) |
| 5. Repositorios y reglas | Hecha en lo exigido hoy. `PersonaRepositorio` descartado: no hay pantalla de personas y el bloqueo está en la base |
| 6. Extractor con IA | Pendiente (Día 4) |
| 7. Directorio | Hecha |
| 8 a 10. MCP, Auditor, Agente | Pendiente |
| 11. Datos y pruebas de extremo a extremo | Parcial: datos `DEMO-` cargados; faltan los componentes de IA |
| 12. Seguridad y README | Hecha |

## D. Enmiendas al diseño

| # | Decía | Dice ahora | Por qué |
|---|---|---|---|
| E-1 | Catálogos `estado_evidencia` y `estado_vigencia` | Campos con `CHECK` | El Documento 3 exige ENUM o CHECK. `ENUM` no rechaza valores inválidos sin modo estricto |
| E-2 | Solo `persona` tenía código `DEMO-` | También `cargo`, `fuente`, `vinculo` y `afirmacion` | Todo registro simulado debe identificarse |
| E-3 | Personas reales permitidas con fuente oficial | Solo personas simuladas | Documento 3, sección 3.3 |
| E-4 | `expediente` sin país ni objetivo; uno solo | Agrega `pais` y `objetivo`; se pueden crear más | P1 exige esos campos y mostrar la creación con la semilla ya cargada |
| E-5 | Un disparador | Tres | Impedir borrados, versiones inconsistentes y datos simulados atribuidos a fuentes reales |
| E-6 | `db/esquema.sql`, `db/semillas.sql` | `database/schema.sql`, `database/seed.sql` | Rutas del Documento 3 |
| E-7 | Siete pantallas | Cuatro pantallas del Día 3 | El extractor, el auditor y el plan llegan después |

## E. Fuentes oficiales

| # | Enlace | Fecha de consulta | Fecha del dato | Dato tomado |
|---|---|---|---|---|
| 1 | https://www.lasbambas.com/menu-footer-2-declaracion-de-privacidad-politica-de-privacidad | 2026-12-06 | 2023-12-20 | Razón social «Minera Las Bambas S.A.» y dominio |
| 2 | https://www.lasbambas.com/proveedores-registro-de-proveedores | 2026-12-06 | Sin fecha | Proceso de homologación y registro de proveedores |
| 3 | https://www.mmg.com/operations/las-bambas/ | 2026-12-06 | Sin fecha | MMG es el operador |

La fuente 3 es del operador de la mina (MMG), no del dominio del cliente. Las tres quedan en «Vigencia pendiente»: una tiene más de 12 meses y dos no tienen fecha.

## Nota sobre el entorno local

La instalación se hizo en antiX Linux con Claude Code: MariaDB 11.8, PHP 8.4 y el servidor integrado de PHP, en lugar de XAMPP.

