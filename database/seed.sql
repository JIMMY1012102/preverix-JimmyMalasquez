-- PREVERIX · Datos semilla (Día 3). Importar después de schema.sql, una sola vez.
-- Real: la organización y las fuentes 1 a 3. Todo lo demás es simulado (DEMO-).
USE preverix;
SET NAMES utf8mb4;

INSERT INTO organizacion (id_organizacion, razon_social, nombre_comercial, dominio_oficial) VALUES
(1, 'Minera Las Bambas S.A.', 'Las Bambas', 'lasbambas.com');

INSERT INTO organizacion_alias (id_organizacion, alias, idioma) VALUES
(1, 'Minera Las Bambas', 'es'),
(1, 'Las Bambas mine', 'en');

INSERT INTO sede (id_sede, id_organizacion, nombre, tipo, ubicacion) VALUES
(1, 1, 'Oficina Lima', 'corporativa', 'Santiago de Surco, Lima'),
(2, 1, 'Unidad minera', 'operativa', 'Apurímac');

INSERT INTO fuente (id_fuente, codigo, es_simulada, tipo, url, dominio_origen, organizacion_emisora, titulo_documento, es_oficial, fecha_consulta, fecha_dato) VALUES
(1, NULL, 0, 'sitio oficial', 'https://www.lasbambas.com/menu-footer-2-declaracion-de-privacidad-politica-de-privacidad', 'lasbambas.com', 'Minera Las Bambas S.A.', 'Declaración de Privacidad', 1, '2026-12-06', '2023-12-20'),
(2, NULL, 0, 'sitio oficial', 'https://www.lasbambas.com/proveedores-registro-de-proveedores', 'lasbambas.com', 'Minera Las Bambas S.A.', 'Registro para Proveedores', 1, '2026-12-06', NULL),
(3, NULL, 0, 'sitio oficial del operador', 'https://www.mmg.com/operations/las-bambas/', 'mmg.com', 'MMG Limited', 'Las Bambas (MMG)', 1, '2026-12-06', NULL),
(4, 'DEMO-F-001', 1, 'organigrama simulado', NULL, 'demo-a.example', 'DEMO Emisor A', 'Organigrama simulado', 0, '2026-12-06', '2026-09-15'),
(5, 'DEMO-F-002', 1, 'nota simulada', NULL, 'demo-b.example', 'DEMO Emisor B', 'Nota sectorial simulada', 0, '2026-12-06', '2026-10-01'),
(6, 'DEMO-F-003', 1, 'documento simulado sin fecha', NULL, 'demo-c.example', 'DEMO Emisor C', 'Presentación simulada sin fecha', 0, '2026-12-06', NULL);

INSERT INTO cargo (id_cargo, id_organizacion, codigo, es_simulada, titulo_original, idioma_titulo, titulo_traduccion, idioma_traduccion, familia_funcional, nivel) VALUES
(1, 1, 'DEMO-C-001', 1, 'Gerente de Cadena de Suministro', 'es', NULL, NULL, 'Compras de bienes', 'Gerencia'),
(2, 1, 'DEMO-C-002', 1, 'Supply Chain Superintendent', 'en', 'Superintendente de Cadena de Suministro', 'es', 'Compras de bienes', 'Jefatura / Superintendencia'),
(3, 1, 'DEMO-C-003', 1, 'Superintendente de Abastecimiento', 'es', NULL, NULL, 'Compras de bienes', 'Jefatura / Superintendencia'),
(4, 1, 'DEMO-C-004', 1, 'Buyer', 'en', 'Comprador', 'es', 'Compras de bienes', 'Profesional'),
(5, 1, 'DEMO-C-005', 1, 'Analista de Materiales y Almacenes', 'es', NULL, NULL, 'Compras de bienes', 'Profesional'),
(6, 1, 'DEMO-C-006', 1, 'Gerente de Contratos', 'es', NULL, NULL, 'Contratos', 'Gerencia'),
(7, 1, 'DEMO-C-007', 1, 'Superintendente de Contratos', 'es', NULL, NULL, 'Contratos', 'Jefatura / Superintendencia'),
(8, 1, 'DEMO-C-008', 1, 'Analista de Contratos', 'es', NULL, NULL, 'Contratos', 'Profesional'),
(9, 1, 'DEMO-C-009', 1, 'Gerente de Mantenimiento Planta', 'es', NULL, NULL, 'Usuario técnico', 'Gerencia'),
(10, 1, 'DEMO-C-010', 1, 'Superintendente de Mantenimiento Planta', 'es', NULL, NULL, 'Usuario técnico', 'Jefatura / Superintendencia');

INSERT INTO persona (id_persona, codigo, es_simulada, nombre_completo) VALUES
(1, 'DEMO-P-001', 1, 'Persona Simulada A'),
(2, 'DEMO-P-002', 1, 'Persona Simulada B'),
(3, 'DEMO-P-003', 1, 'Persona Simulada C'),
(4, 'DEMO-P-004', 1, 'Persona Simulada D'),
(5, 'DEMO-P-005', 1, 'Persona Simulada E'),
(6, 'DEMO-P-006', 1, 'Persona Simulada F'),
(7, 'DEMO-P-007', 1, 'Persona Simulada G'),
(8, 'DEMO-P-008', 1, 'Persona Simulada H');

INSERT INTO vinculo (codigo, es_simulada, id_persona, id_organizacion, id_cargo, id_sede, ambito) VALUES
('DEMO-V-001', 1, 1, 1, 2, NULL, 'no_especificado'),
('DEMO-V-002', 1, 2, 1, 3, 1, 'sede_especifica'),
('DEMO-V-003', 1, 3, 1, 4, 2, 'sede_especifica'),
('DEMO-V-004', 1, 4, 1, 7, NULL, 'no_especificado'),
('DEMO-V-005', 1, 5, 1, 8, 1, 'sede_especifica'),
('DEMO-V-006', 1, 6, 1, 10, 2, 'sede_especifica'),
('DEMO-V-007', 1, 7, 1, NULL, NULL, 'no_especificado'),
('DEMO-V-008', 1, 8, 1, NULL, NULL, 'no_especificado');

INSERT INTO afirmacion (id_afirmacion, codigo, sujeto_tipo, sujeto_id, atributo, valor, texto_literal, id_fuente, estado_evidencia, estado_vigencia, version, es_historico, id_afirmacion_anterior) VALUES
(1, NULL, 'organizacion', 1, 'razon_social', 'Minera Las Bambas S.A.', 'Minera Las Bambas S.A.', 1, 'Confirmado por el cliente', 'Vigencia pendiente', 1, 0, NULL),
(2, NULL, 'organizacion', 1, 'canal_registro_proveedores', 'Registro y homologación de proveedores en el sitio oficial', 'procesos de homologación de nuestros proveedores', 2, 'Confirmado por el cliente', 'Vigencia pendiente', 1, 0, NULL),
(3, NULL, 'organizacion', 1, 'operador', 'MMG es el operador', 'with MMG as the operator', 3, 'Confirmado por el cliente', 'Vigencia pendiente', 1, 0, NULL),
(4, 'DEMO-A-004', 'cargo', 1, 'responsabilidad', 'Define la política de adquisiciones', 'El gerente define la política de adquisiciones.', 4, 'Reportado por tercero', 'Vigente con evidencia', 1, 0, NULL),
(5, 'DEMO-A-005', 'cargo', 2, 'responsabilidad', 'Supervisa licitaciones de materiales', 'The superintendent oversees material tenders.', 4, 'Corroborado por fuentes independientes', 'Vigente con evidencia', 1, 0, NULL),
(6, 'DEMO-A-006', 'cargo', 2, 'autoridad_de_compra', 'Podría intervenir en la compra de rejillas FRP', 'Inferencia: supervisa licitaciones de materiales.', 4, 'Sugerido por PREVERIX', 'Vigente con evidencia', 1, 0, NULL),
(7, 'DEMO-A-007', 'cargo', 3, 'responsabilidad', 'Supervisa órdenes de compra', 'La superintendencia supervisa las órdenes de compra.', 5, 'Reportado por tercero', 'Vigente con evidencia', 1, 0, NULL),
(8, 'DEMO-A-008', 'cargo', 3, 'ubicacion', 'Sede por confirmar', 'Dos documentos indican sedes distintas.', 6, 'Pendiente o en conflicto', 'Vigencia pendiente', 1, 0, NULL),
(9, 'DEMO-A-009', 'cargo', 4, 'responsabilidad', 'Emite solicitudes de cotización', 'The buyer issues requests for quotation.', 4, 'Reportado por tercero', 'Vigente con evidencia', 1, 0, NULL),
(10, 'DEMO-A-010', 'cargo', 4, 'interlocutor_r01', 'Interlocutor sugerido para la primera cotización', 'Inferencia: emite solicitudes de cotización.', 4, 'Sugerido por PREVERIX', 'Vigente con evidencia', 1, 0, NULL),
(11, 'DEMO-A-011', 'cargo', 5, 'responsabilidad', 'Gestiona el catálogo de materiales', 'El analista gestiona el catálogo de materiales.', 6, 'Reportado por tercero', 'Vigencia pendiente', 1, 0, NULL),
(12, 'DEMO-A-012', 'cargo', 6, 'responsabilidad', 'Aprueba contratos marco', 'El gerente aprueba los contratos marco.', 5, 'Reportado por tercero', 'Vigente con evidencia', 1, 0, NULL),
(13, 'DEMO-A-013', 'cargo', 7, 'responsabilidad', 'Gestiona contratos de suministro', 'Gestiona contratos de suministro recurrente.', 4, 'Validado por el usuario', 'Vigente con evidencia', 1, 0, NULL),
(14, 'DEMO-A-014', 'cargo', 8, 'responsabilidad', 'Administra expedientes de homologación', 'Administra los expedientes de homologación.', 6, 'Pendiente o en conflicto', 'Vigencia pendiente', 1, 0, NULL),
(15, 'DEMO-A-015', 'cargo', 9, 'responsabilidad', 'Aprueba el presupuesto de parada de planta', 'Aprueba el presupuesto anual de parada de planta.', 5, 'Reportado por tercero', 'Vigente con evidencia', 1, 0, NULL),
(16, 'DEMO-A-016', 'cargo', 10, 'responsabilidad', 'Especifica rejillas y tuberías FRP', 'Especifica requerimientos de rejillas y tuberías FRP.', 4, 'Corroborado por fuentes independientes', 'Vigente con evidencia', 1, 0, NULL),
(17, 'DEMO-A-017', 'persona', 1, 'trayectoria', 'Declara experiencia en abastecimiento', 'Declaro experiencia en abastecimiento minero.', 5, 'Declarado por el profesional', 'Vigente con evidencia', 1, 0, NULL),
(18, 'DEMO-A-018', 'persona', 2, 'ocupa_cargo', 'Superintendente de Abastecimiento', 'Persona Simulada B figura a cargo de Abastecimiento.', 4, 'Reportado por tercero', 'Vigente con evidencia', 1, 0, NULL),
(19, 'DEMO-A-019', 'persona', 3, 'ocupa_cargo', 'Buyer', 'Persona Simulada C listed as Buyer.', 4, 'Reportado por tercero', 'Vigente con evidencia', 1, 0, NULL),
(20, 'DEMO-A-020', 'persona', 4, 'ocupa_cargo', 'Superintendente de Contratos', 'Persona Simulada D figura en Contratos.', 6, 'Pendiente o en conflicto', 'Vigencia pendiente', 1, 0, NULL),
(21, 'DEMO-A-021', 'persona', 5, 'ocupa_cargo', 'Analista de Contratos', 'Me desempeño como analista de contratos.', 5, 'Declarado por el profesional', 'Vigente con evidencia', 1, 0, NULL),
(22, 'DEMO-A-022', 'persona', 6, 'ocupa_cargo', 'Superintendente de Mantenimiento Planta', 'El usuario atestigua este dato.', 6, 'Validado por el usuario', 'Vigencia pendiente', 1, 0, NULL),
(23, 'DEMO-A-023', 'persona', 7, 'especialidad', 'Materiales compuestos', 'Mi especialidad son los materiales compuestos.', 5, 'Declarado por el profesional', 'Vigente con evidencia', 1, 0, NULL),
(24, 'DEMO-A-024', 'persona', 8, 'area', 'Área por confirmar', 'La presentación menciona a Persona Simulada H sin área.', 6, 'Pendiente o en conflicto', 'Vigencia pendiente', 1, 0, NULL),
(25, 'DEMO-A-025', 'persona', 1, 'participacion', 'Participó en un foro de proveedores', 'Persona Simulada A participó en un foro de proveedores.', 6, 'Reportado por tercero', 'Vigencia pendiente', 1, 0, NULL);

-- Afirmación con dos versiones (la versión 1 queda como histórica)
INSERT INTO afirmacion (id_afirmacion, codigo, sujeto_tipo, sujeto_id, atributo, valor, texto_literal, id_fuente, estado_evidencia, estado_vigencia, version, es_historico, id_afirmacion_anterior) VALUES
(26, 'DEMO-A-026', 'cargo', 10, 'sede_de_trabajo', 'Lima', 'El cargo se ubica en Lima.', 6, 'Reportado por tercero', 'Histórico', 1, 1, NULL);

INSERT INTO afirmacion (id_afirmacion, codigo, sujeto_tipo, sujeto_id, atributo, valor, texto_literal, id_fuente, estado_evidencia, estado_vigencia, version, es_historico, id_afirmacion_anterior) VALUES
(27, 'DEMO-A-026', 'cargo', 10, 'sede_de_trabajo', 'Unidad minera en Apurímac', 'El cargo se ubica en la unidad minera.', 4, 'Reportado por tercero', 'Vigente con evidencia', 2, 0, 26);

INSERT INTO afirmacion_fuente (id_afirmacion, id_fuente) VALUES
(5, 5),
(16, 5);

INSERT INTO expediente (id_expediente, id_organizacion, pais, objetivo, sector, oferta_proveedor, relacion_actual, area_interes, ruta, hito_exito, idiomas_busqueda, profundidad, justificacion_profundidad, modo_trabajo, justificacion_modo_trabajo, formato_entrega, justificacion_formato_entrega) VALUES
(1, 1, 'Perú', 'Conseguir la primera solicitud de cotización por vía oficial', 'Minería', 'Productos de plástico reforzado con fibra de vidrio (FRP / PRFV): rejillas, plataformas y tuberías', 'Nunca le ha vendido', 'Logística, compras, abastecimiento, contratos, materiales y almacenes', 'R00 «Conocer la organización» y luego R01 «Conseguir mi primera cotización»', 'R00: cargo o canal pertinente identificado. R01: primera RFQ recibida por vía oficial', 'Español e inglés', 'Estándar', 'Permite cubrir las tres familias funcionales críticas y sus niveles sin desbordar los seis días ni inventar datos no públicos.', 'Desde cero', 'No existe historial comercial ni base previa; toda evidencia se levanta desde fuentes oficiales abiertas.', 'HTML/PDF y JSON', 'Facilita la lectura gerencial del plan R01 y mantiene la trazabilidad hacia las evidencias.');

INSERT INTO celda_matriz (id_expediente, codigo, familia_funcional, nivel, aplicabilidad, prioridad, estado_investigacion) VALUES
(1, 'C4', 'Compras de bienes', 'Gerencia', 'Aplica', 'Media', 'pendiente'),
(1, 'C1', 'Compras de bienes', 'Jefatura / Superintendencia', 'Aplica', 'Crítica', 'pendiente'),
(1, 'C2', 'Compras de bienes', 'Profesional', 'Aplica', 'Crítica', 'pendiente'),
(1, 'C5', 'Contratos', 'Gerencia', 'Aplica', 'Baja', 'pendiente'),
(1, 'C6', 'Contratos', 'Jefatura / Superintendencia', 'Aplica', 'Media', 'pendiente'),
(1, 'C7', 'Contratos', 'Profesional', 'Aplica', 'Media', 'pendiente'),
(1, 'C8', 'Usuario técnico', 'Gerencia', 'Aplica', 'Baja', 'pendiente'),
(1, 'C3', 'Usuario técnico', 'Jefatura / Superintendencia', 'Aplica', 'Crítica', 'pendiente'),
(1, 'C9', 'Usuario técnico', 'Profesional', 'No aplica', 'Sin prioridad', 'pendiente');

INSERT INTO accion (id_expediente, descripcion, responsable, canal, estado) VALUES
(1, 'Registro de proveedor', 'Equipo comercial', 'Portal oficial', 'pendiente'),
(1, 'Categoría: homologar la categoría FRP/PRFV', 'Equipo comercial', 'Portal oficial', 'pendiente'),
(1, 'Interlocutor: identificar el cargo pertinente', 'Equipo comercial', 'Fuentes públicas', 'pendiente'),
(1, 'Presentación de la oferta técnica', 'Equipo comercial', 'Canal oficial', 'pendiente'),
(1, 'Evaluación del proveedor', 'Equipo comercial', 'Canal oficial', 'pendiente'),
(1, 'Solicitud de cotización (RFQ)', 'Equipo comercial', 'Canal oficial', 'pendiente');

-- Tipo de fuente (Día 4): las tres reales son oficiales
UPDATE fuente SET clase = 'oficial_cliente' WHERE id_fuente IN (1, 2, 3);
