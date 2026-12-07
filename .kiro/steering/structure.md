# structure.md · Carpetas y convenciones

## Carpetas del proyecto (se crean en el Día 3)

```text
preverix-equipoN/
├─ app/                  # Aplicación web PHP
│  ├─ public/            # Punto de entrada y recursos (index.php, css/, js/)
│  ├─ src/               # Lógica: controladores, servicios, repositorios
│  │  ├─ Servicios/      # ExtractorServicio, ValidadorSalida, ReporteServicio
│  │  └─ Repositorios/   # Acceso a MySQL (PDO)
│  └─ vistas/            # Plantillas de pantallas
├─ database/
│  ├─ schema.sql         # Tablas, restricciones y disparadores
│  └─ seed.sql           # Catálogos y datos DEMO-
├─ mcp/                  # Servidor MCP en Python (solo lectura)
├─ n8n/                  # Flujos exportados en JSON
├─ docs/                 # D0, validación y ADR
└─ .kiro/                # Steering y especificaciones
```

## Convenciones de nombres

| Elemento | Convención | Ejemplo |
|---|---|---|
| Tablas | `snake_case`, español, singular | `afirmacion`, `celda_matriz` |
| Campos | `snake_case`, español | `texto_literal`, `fecha_consulta` |
| Clave primaria | `id_<tabla>` | `id_cargo` |
| Clave foránea | mismo nombre que la clave que referencia | `id_fuente` |
| Fechas | prefijo `fecha_`; marca de tiempo con sufijo `_en` | `fecha_dato`, `creada_en` |
| Indicadores | prefijo `es_` | `es_historico`, `es_simulada` |
| Catálogos | tabla con el nombre del concepto | `estado_evidencia` |
| Archivos PHP de clase | `PascalCase.php` | `ExtractorServicio.php` |
| Archivos de vista | `kebab-case.php` | `directorio-mapa.php` |
| Identificadores de requisito | `R-NN` | `R-04` |
| Identificadores de invariante | `INV-N` | `INV-6` |
| Personas simuladas | código que empieza por `DEMO-` | `DEMO-001` |
| Idiomas | código ISO en minúsculas | `es`, `en` |

## Reglas de estructura

- Las reglas de integridad (claves foráneas, `NOT NULL`, `CHECK`, disparadores) viven en `database/schema.sql`.
- Ninguna vista contiene SQL. Todo acceso a datos pasa por `Repositorios/`.
- Los textos de interfaz y comentarios van en español.
