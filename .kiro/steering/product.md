# product.md · Qué es PREVERIX

## Qué es

PREVERIX es una herramienta de inteligencia comercial B2B. Dado un proveedor industrial y una organización cliente a la que nunca le ha vendido, construye una **base de evidencias públicas y verificables** sobre qué cargos especifican, compran u homologan sus productos, y propone la **ruta oficial** para obtener una primera solicitud de cotización (RFQ).

PREVERIX no entrega listas de nombres sin sustento ni garantiza el cierre de una venta.

## Usuario

El usuario directo es el **equipo comercial B2B del proveedor** (un solo cliente objetivo por expediente).

- Proveedor del caso: productos de plástico reforzado con fibra de vidrio (FRP/PRFV): rejillas, plataformas y tuberías.
- Cliente objetivo: Minera Las Bambas (Perú), corporativo y operaciones. Sector: minería.
- Relación actual: nunca le ha vendido.
- Rutas: R00 «Conocer la organización» y luego R01 «Conseguir mi primera cotización».
- Idiomas de búsqueda: español e inglés.

## Éxito

- **R00:** al menos un cargo pertinente o el canal oficial de registro de proveedores, respaldado por evidencia pública y fecha de consulta.
- **R01:** primera solicitud de cotización (RFQ) recibida por vía oficial.

## Los seis componentes del PMV

| # | Componente | Versión mínima dentro del PMV |
|---|---|---|
| 1 | Ficha de expediente | Formulario y vista única en PHP/MySQL con los 8 campos base del caso y las 3 decisiones operativas, para un solo cliente. |
| 2 | Base de evidencias | Esquema relacional en MySQL que separa organización, sede, cargo, persona, vínculo, afirmación y fuente, con doble fecha. |
| 3 | Directorio y mapa | Vista tabular por área y nivel jerárquico con cada cargo y afirmación, su estado de evidencia (7) y su vigencia (3). |
| 4 | Extractor con IA | Módulo con la API de Gemini y salida JSON estricta que procesa texto pegado a mano y extrae afirmaciones atómicas vinculadas a la fuente. |
| 5 | Auditor | Flujo en n8n y servidor MCP de solo lectura que cruza la matriz de investigación contra la base y lista celdas vacías o sin vigencia. |
| 6 | Agente estratega | Agente que lee evidencias verificadas vía MCP, sugiere la ruta de contacto R01 y exporta el reporte con trazabilidad de fuentes. |

## Fuera del alcance (sección C del D0)

Nada de esto se especifica ni se construye:

- Gestión multiempresa, varios clientes simultáneos y pagos.
- Extracción o almacenamiento de perfiles de redes sociales (LinkedIn), correos personales o teléfonos privados (Ley N.° 29733 y regla de datos).
- Organigramas gráficos interactivos complejos (canvas o árboles dinámicos en tiempo real).
- Rastreo web automático masivo (scraping) o descarga autónoma de portales.
- Rebúsqueda automática en internet para rellenar vacíos sin intervención humana.
- Redacción automática de correos comerciales y envío automático de mensajes al cliente.
