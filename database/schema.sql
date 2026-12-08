-- PREVERIX · Esquema (Día 3) · MySQL 8.0.16+ / MariaDB 10.4+ (XAMPP)
-- ADVERTENCIA: borra y vuelve a crear la base "preverix".
-- Se usan CHECK y disparadores porque XAMPP no activa el modo estricto por defecto.
DROP DATABASE IF EXISTS preverix;
CREATE DATABASE preverix CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE preverix;
SET NAMES utf8mb4;

CREATE TABLE organizacion (
  id_organizacion INT AUTO_INCREMENT PRIMARY KEY,
  razon_social VARCHAR(200) NOT NULL,
  nombre_comercial VARCHAR(150) NOT NULL,
  dominio_oficial VARCHAR(150) NOT NULL
) ENGINE=InnoDB;

CREATE TABLE organizacion_alias (
  id_alias INT AUTO_INCREMENT PRIMARY KEY,
  id_organizacion INT NOT NULL,
  alias VARCHAR(150) NOT NULL,
  idioma CHAR(2) NOT NULL,
  CONSTRAINT chk_alias_idioma CHECK (idioma IN ('es','en')),
  FOREIGN KEY (id_organizacion) REFERENCES organizacion(id_organizacion)
) ENGINE=InnoDB;

CREATE TABLE sede (
  id_sede INT AUTO_INCREMENT PRIMARY KEY,
  id_organizacion INT NOT NULL,
  nombre VARCHAR(150) NOT NULL,
  tipo VARCHAR(20) NOT NULL,
  ubicacion VARCHAR(200) NULL,
  CONSTRAINT chk_sede_tipo CHECK (tipo IN ('corporativa','operativa')),
  FOREIGN KEY (id_organizacion) REFERENCES organizacion(id_organizacion)
) ENGINE=InnoDB;

-- INV-4: fecha_consulta obligatoria, fecha_dato opcional.  INV-8: simulado => DEMO-
CREATE TABLE fuente (
  id_fuente INT AUTO_INCREMENT PRIMARY KEY,
  codigo VARCHAR(30) NULL UNIQUE,
  es_simulada TINYINT(1) NOT NULL DEFAULT 1,
  tipo VARCHAR(50) NOT NULL,
  url VARCHAR(500) NULL,
  dominio_origen VARCHAR(150) NULL,
  organizacion_emisora VARCHAR(200) NOT NULL,
  titulo_documento VARCHAR(250) NOT NULL,
  autor VARCHAR(150) NULL,
  seccion VARCHAR(150) NULL,
  es_oficial TINYINT(1) NOT NULL DEFAULT 0,
  fecha_consulta DATE NOT NULL,
  fecha_dato DATE NULL,
  clase VARCHAR(30) NOT NULL DEFAULT 'tercero',
  texto MEDIUMTEXT NULL,
  CONSTRAINT chk_fuente_clase CHECK (clase IN ('oficial_cliente','declaracion_profesional','tercero')),
  CONSTRAINT chk_fuente_consulta CHECK (fecha_consulta >= '2000-01-01'),
  CONSTRAINT chk_fuente_demo CHECK (
    (es_simulada = 1 AND codigo IS NOT NULL AND codigo LIKE 'DEMO-%')
    OR (es_simulada = 0 AND codigo IS NULL AND url IS NOT NULL))
) ENGINE=InnoDB;

-- INV-2: título original, idioma y traducción separados.  INV-3: sin persona aquí.
CREATE TABLE cargo (
  id_cargo INT AUTO_INCREMENT PRIMARY KEY,
  id_organizacion INT NOT NULL,
  codigo VARCHAR(30) NULL UNIQUE,
  es_simulada TINYINT(1) NOT NULL DEFAULT 1,
  titulo_original VARCHAR(200) NOT NULL,
  idioma_titulo CHAR(2) NOT NULL,
  titulo_traduccion VARCHAR(200) NULL,
  idioma_traduccion CHAR(2) NULL,
  familia_funcional VARCHAR(60) NOT NULL,
  nivel VARCHAR(60) NOT NULL,
  CONSTRAINT chk_cargo_titulo CHECK (CHAR_LENGTH(TRIM(titulo_original)) > 0),
  CONSTRAINT chk_cargo_idioma CHECK (idioma_titulo IN ('es','en')),
  CONSTRAINT chk_cargo_demo CHECK (es_simulada = 0 OR (codigo IS NOT NULL AND codigo LIKE 'DEMO-%')),
  FOREIGN KEY (id_organizacion) REFERENCES organizacion(id_organizacion)
) ENGINE=InnoDB;

-- INV-3: sin campo de cargo.  INV-8: solo personas DEMO-, sin correo ni teléfono.
CREATE TABLE persona (
  id_persona INT AUTO_INCREMENT PRIMARY KEY,
  codigo VARCHAR(30) NOT NULL UNIQUE,
  es_simulada TINYINT(1) NOT NULL DEFAULT 1,
  nombre_completo VARCHAR(150) NOT NULL,
  CONSTRAINT chk_persona_demo CHECK (es_simulada = 1 AND codigo LIKE 'DEMO-%')
) ENGINE=InnoDB;

CREATE TABLE vinculo (
  id_vinculo INT AUTO_INCREMENT PRIMARY KEY,
  codigo VARCHAR(30) NULL UNIQUE,
  es_simulada TINYINT(1) NOT NULL DEFAULT 1,
  id_persona INT NOT NULL,
  id_organizacion INT NOT NULL,
  id_cargo INT NULL,
  id_sede INT NULL,
  ambito VARCHAR(20) NOT NULL DEFAULT 'no_especificado',
  fecha_inicio DATE NULL,
  fecha_fin DATE NULL,
  CONSTRAINT chk_vinculo_ambito CHECK (ambito IN ('sede_especifica','no_especificado')),
  CONSTRAINT chk_vinculo_demo CHECK (es_simulada = 0 OR (codigo IS NOT NULL AND codigo LIKE 'DEMO-%')),
  FOREIGN KEY (id_persona) REFERENCES persona(id_persona),
  FOREIGN KEY (id_organizacion) REFERENCES organizacion(id_organizacion),
  FOREIGN KEY (id_cargo) REFERENCES cargo(id_cargo),
  FOREIGN KEY (id_sede) REFERENCES sede(id_sede)
) ENGINE=InnoDB;

-- INV-1: id_fuente NOT NULL + FK.  INV-5: CHECK de 7 y 3 valores.  INV-6: versiones.
CREATE TABLE afirmacion (
  id_afirmacion INT AUTO_INCREMENT PRIMARY KEY,
  codigo VARCHAR(30) NULL,
  sujeto_tipo VARCHAR(20) NOT NULL,
  sujeto_id INT NOT NULL,
  sujeto_texto VARCHAR(200) NULL,
  atributo VARCHAR(60) NOT NULL,
  valor TEXT NOT NULL,
  texto_literal TEXT NOT NULL,
  id_fuente INT NOT NULL,
  estado_evidencia VARCHAR(50) NOT NULL,
  estado_vigencia VARCHAR(30) NOT NULL,
  version INT NOT NULL DEFAULT 1,
  es_historico TINYINT(1) NOT NULL DEFAULT 0,
  id_afirmacion_anterior INT NULL UNIQUE,
  creada_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT chk_af_sujeto CHECK (sujeto_tipo IN ('organizacion','cargo','persona')),
  CONSTRAINT chk_af_textos CHECK (CHAR_LENGTH(TRIM(atributo)) > 0
    AND CHAR_LENGTH(TRIM(valor)) > 0 AND CHAR_LENGTH(TRIM(texto_literal)) > 0),
  CONSTRAINT chk_af_evidencia CHECK (estado_evidencia IN (
    'Confirmado por el cliente','Declarado por el profesional',
    'Corroborado por fuentes independientes','Reportado por tercero',
    'Sugerido por PREVERIX','Pendiente o en conflicto','Validado por el usuario')),
  CONSTRAINT chk_af_vigencia CHECK (estado_vigencia IN (
    'Vigente con evidencia','Vigencia pendiente','Histórico')),
  CONSTRAINT chk_af_version CHECK (version >= 1 AND es_historico IN (0,1)),
  FOREIGN KEY (id_fuente) REFERENCES fuente(id_fuente),
  FOREIGN KEY (id_afirmacion_anterior) REFERENCES afirmacion(id_afirmacion)
) ENGINE=InnoDB;

CREATE TABLE afirmacion_fuente (
  id_afirmacion INT NOT NULL,
  id_fuente INT NOT NULL,
  PRIMARY KEY (id_afirmacion, id_fuente),
  FOREIGN KEY (id_afirmacion) REFERENCES afirmacion(id_afirmacion),
  FOREIGN KEY (id_fuente) REFERENCES fuente(id_fuente)
) ENGINE=InnoDB;

CREATE TABLE expediente (
  id_expediente INT AUTO_INCREMENT PRIMARY KEY,
  id_organizacion INT NOT NULL,
  pais VARCHAR(60) NOT NULL,
  objetivo VARCHAR(500) NOT NULL,
  sector VARCHAR(100) NOT NULL,
  oferta_proveedor VARCHAR(500) NOT NULL,
  relacion_actual VARCHAR(200) NOT NULL,
  area_interes VARCHAR(300) NOT NULL,
  ruta VARCHAR(200) NOT NULL,
  hito_exito VARCHAR(500) NOT NULL,
  idiomas_busqueda VARCHAR(100) NOT NULL,
  profundidad VARCHAR(60) NOT NULL,
  justificacion_profundidad TEXT NOT NULL,
  modo_trabajo VARCHAR(60) NOT NULL,
  justificacion_modo_trabajo TEXT NOT NULL,
  formato_entrega VARCHAR(100) NOT NULL,
  justificacion_formato_entrega TEXT NOT NULL,
  CONSTRAINT chk_exp_obligatorios CHECK (CHAR_LENGTH(TRIM(pais)) > 0
    AND CHAR_LENGTH(TRIM(objetivo)) > 0 AND CHAR_LENGTH(TRIM(oferta_proveedor)) > 0),
  FOREIGN KEY (id_organizacion) REFERENCES organizacion(id_organizacion)
) ENGINE=InnoDB;

CREATE TABLE celda_matriz (
  id_celda INT AUTO_INCREMENT PRIMARY KEY,
  id_expediente INT NOT NULL,
  codigo VARCHAR(10) NOT NULL,
  familia_funcional VARCHAR(60) NOT NULL,
  nivel VARCHAR(60) NOT NULL,
  aplicabilidad VARCHAR(20) NOT NULL,
  prioridad VARCHAR(20) NOT NULL,
  estado_investigacion VARCHAR(30) NOT NULL,
  UNIQUE (id_expediente, codigo),
  FOREIGN KEY (id_expediente) REFERENCES expediente(id_expediente)
) ENGINE=InnoDB;

CREATE TABLE accion (
  id_accion INT AUTO_INCREMENT PRIMARY KEY,
  id_expediente INT NOT NULL,
  descripcion VARCHAR(300) NOT NULL,
  responsable VARCHAR(100) NULL,
  fecha DATE NULL,
  canal VARCHAR(150) NULL,
  estado VARCHAR(20) NOT NULL DEFAULT 'pendiente',
  CONSTRAINT chk_accion_estado CHECK (estado IN
    ('pendiente','en_gestion','completado','bloqueado','no_requerido')),
  FOREIGN KEY (id_expediente) REFERENCES expediente(id_expediente)
) ENGINE=InnoDB;

CREATE TABLE descarte_extraccion (
  id_descarte INT AUTO_INCREMENT PRIMARY KEY,
  id_fuente INT NOT NULL,
  regla VARCHAR(10) NOT NULL,
  propuesta_json TEXT NOT NULL,
  motivo VARCHAR(300) NOT NULL,
  registrado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (id_fuente) REFERENCES fuente(id_fuente)
) ENGINE=InnoDB;

DELIMITER $$

CREATE TRIGGER trg_afirmacion_validar BEFORE INSERT ON afirmacion FOR EACH ROW
BEGIN
  DECLARE v_sim TINYINT DEFAULT NULL;
  DECLARE v_ofi TINYINT DEFAULT NULL;
  SELECT es_simulada, es_oficial INTO v_sim, v_ofi FROM fuente WHERE id_fuente = NEW.id_fuente;
  IF v_sim = 1 AND (NEW.codigo IS NULL OR NEW.codigo NOT LIKE 'DEMO-%') THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'INV-8: una afirmacion simulada exige codigo DEMO-';
  END IF;
  IF v_sim = 0 AND (NEW.sujeto_tipo = 'persona' OR (NEW.sujeto_tipo = 'cargo'
      AND EXISTS (SELECT 1 FROM cargo WHERE id_cargo = NEW.sujeto_id AND es_simulada = 1))) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Un dato simulado no puede atribuirse a una fuente real';
  END IF;
  IF NEW.estado_evidencia = 'Confirmado por el cliente' AND v_ofi = 0 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Confirmado por el cliente exige una fuente oficial';
  END IF;
  IF (NEW.sujeto_tipo = 'organizacion' AND NOT EXISTS (SELECT 1 FROM organizacion WHERE id_organizacion = NEW.sujeto_id))
     OR (NEW.sujeto_tipo = 'cargo' AND NOT EXISTS (SELECT 1 FROM cargo WHERE id_cargo = NEW.sujeto_id))
     OR (NEW.sujeto_tipo = 'persona' AND NOT EXISTS (SELECT 1 FROM persona WHERE id_persona = NEW.sujeto_id)) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'El sujeto de la afirmacion no existe';
  END IF;
  -- INV-6: la versión 1 no tiene anterior; las demás continúan una versión ya histórica
  IF (NEW.id_afirmacion_anterior IS NULL AND NEW.version <> 1)
     OR (NEW.id_afirmacion_anterior IS NOT NULL AND NOT EXISTS (
          SELECT 1 FROM afirmacion a WHERE a.id_afirmacion = NEW.id_afirmacion_anterior
          AND a.es_historico = 1 AND a.version = NEW.version - 1
          AND a.sujeto_tipo = NEW.sujeto_tipo AND a.sujeto_id = NEW.sujeto_id
          AND a.atributo = NEW.atributo)) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'INV-6: numero de version o version anterior no validos';
  END IF;
END$$

-- INV-6: solo se permite marcar como histórica la versión actual
CREATE TRIGGER trg_afirmacion_no_sobrescribir BEFORE UPDATE ON afirmacion FOR EACH ROW
BEGIN
  IF NOT (OLD.es_historico = 0 AND NEW.es_historico = 1 AND NEW.estado_vigencia = 'Histórico'
      AND NEW.id_afirmacion = OLD.id_afirmacion AND NEW.codigo <=> OLD.codigo
      AND NEW.sujeto_tipo = OLD.sujeto_tipo AND NEW.sujeto_id = OLD.sujeto_id
      AND NEW.sujeto_texto <=> OLD.sujeto_texto
      AND BINARY NEW.atributo = BINARY OLD.atributo AND BINARY NEW.valor = BINARY OLD.valor
      AND BINARY NEW.texto_literal = BINARY OLD.texto_literal AND NEW.id_fuente = OLD.id_fuente
      AND NEW.estado_evidencia = OLD.estado_evidencia AND NEW.version = OLD.version
      AND NEW.id_afirmacion_anterior <=> OLD.id_afirmacion_anterior
      AND NEW.creada_en = OLD.creada_en) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'INV-6: una afirmacion no se sobrescribe; inserte una version nueva';
  END IF;
END$$

CREATE TRIGGER trg_afirmacion_no_borrar BEFORE DELETE ON afirmacion FOR EACH ROW
BEGIN
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'INV-6: las afirmaciones no se borran';
END$$

DELIMITER ;
