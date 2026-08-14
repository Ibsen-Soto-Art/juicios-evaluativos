SET NAMES utf8mb4;

CREATE TABLE tipodocumento (
  idTipoDocumento INT PRIMARY KEY AUTO_INCREMENT,
  nombre VARCHAR(50),
  sigla VARCHAR(5)
);

CREATE TABLE estadoaprendiz (
  idEstadoAprendiz INT PRIMARY KEY AUTO_INCREMENT,
  nombreEstado VARCHAR(50)
);

CREATE TABLE regional (
  idRegional INT PRIMARY KEY AUTO_INCREMENT,
  nombreRegional VARCHAR(100),
  departamento VARCHAR(50)
);

CREATE TABLE programaformacion (
  idPrograma INT PRIMARY KEY AUTO_INCREMENT,
  codigoPrograma VARCHAR(20),
  nombrePrograma VARCHAR(200),
  nivel VARCHAR(50)
);

CREATE TABLE aprendiz (
  documentoAprendiz VARCHAR(20) PRIMARY KEY,
  idTipoDocumento INT,
  nombres VARCHAR(100),
  apellidos VARCHAR(100),
  email VARCHAR(150),
  telefono VARCHAR(20),
  idEstadoAprendiz INT,
  idRegional INT,
  FOREIGN KEY (idTipoDocumento) REFERENCES tipodocumento(idTipoDocumento),
  FOREIGN KEY (idEstadoAprendiz) REFERENCES estadoaprendiz(idEstadoAprendiz),
  FOREIGN KEY (idRegional) REFERENCES regional(idRegional)
);

CREATE TABLE ficha (
  numeroFicha VARCHAR(50) PRIMARY KEY,
  estadoFicha VARCHAR(20),
  etapa VARCHAR(20),
  jornada VARCHAR(20),
  modalidad VARCHAR(20),
  fechaInicio DATE,
  fechaFin DATE,
  idPrograma INT,
  idRegional INT,
  FOREIGN KEY (idPrograma) REFERENCES programaformacion(idPrograma),
  FOREIGN KEY (idRegional) REFERENCES regional(idRegional)
);

CREATE TABLE detalleformacion (
  idDetalleFormacion INT PRIMARY KEY AUTO_INCREMENT,
  documentoAprendiz VARCHAR(20),
  numeroFicha VARCHAR(50),
  fechaIngreso DATE,
  fechaSalida DATE,
  FOREIGN KEY (documentoAprendiz) REFERENCES aprendiz(documentoAprendiz),
  FOREIGN KEY (numeroFicha) REFERENCES ficha(numeroFicha)
);

CREATE TABLE competencia (
  idCompetencia INT PRIMARY KEY AUTO_INCREMENT,
  codigoCompetencia VARCHAR(30),
  nombreCompetencia VARCHAR(255),
  idPrograma INT,
  FOREIGN KEY (idPrograma) REFERENCES programaformacion(idPrograma)
);

CREATE TABLE resultadoaprendizaje (
  idResultadoAprendizaje INT PRIMARY KEY AUTO_INCREMENT,
  codigoResultado VARCHAR(30),
  nombreResultadoAprendizaje VARCHAR(255),
  idCompetencia INT,
  FOREIGN KEY (idCompetencia) REFERENCES competencia(idCompetencia)
);

CREATE TABLE funcionario (
  documentoFuncionario VARCHAR(20) PRIMARY KEY,
  idTipoDocumento INT,
  nombres VARCHAR(100),
  apellidos VARCHAR(100),
  email VARCHAR(150),
  cargo VARCHAR(100),
  FOREIGN KEY (idTipoDocumento) REFERENCES tipodocumento(idTipoDocumento)
);

CREATE TABLE juicioevaluacion (
  idJuicioEvaluacion INT PRIMARY KEY AUTO_INCREMENT,
  documentoAprendiz VARCHAR(20),
  idResultadoAprendizaje INT,
  documentoFuncionario VARCHAR(20),
  estadoJuicio VARCHAR(20),
  fechaHoraJuicio DATETIME,
  observacion VARCHAR(500),
  FOREIGN KEY (documentoAprendiz) REFERENCES aprendiz(documentoAprendiz),
  FOREIGN KEY (idResultadoAprendizaje) REFERENCES resultadoaprendizaje(idResultadoAprendizaje),
  FOREIGN KEY (documentoFuncionario) REFERENCES funcionario(documentoFuncionario)
);

CREATE TABLE subestado (
  idSubEstado INT PRIMARY KEY AUTO_INCREMENT,
  nombreSubEstado VARCHAR(100),
  idEstadoAprendiz INT,
  FOREIGN KEY (idEstadoAprendiz) REFERENCES estadoaprendiz(idEstadoAprendiz)
);

CREATE TABLE detallesubestado (
  idDetalleSubEstado INT PRIMARY KEY AUTO_INCREMENT,
  documentoAprendiz VARCHAR(20),
  idSubEstado INT,
  fechaInicio DATETIME,
  fechaFin DATETIME,
  observacion VARCHAR(255),
  idRegionalOrigen INT,
  idRegionalDestino INT,
  FOREIGN KEY (documentoAprendiz) REFERENCES aprendiz(documentoAprendiz),
  FOREIGN KEY (idSubEstado) REFERENCES subestado(idSubEstado)
);

-- ─────────────────────────────────────────────────────────────────────────
-- Cuentas de acceso al panel (login, perfiles, restablecimiento de clave)
-- ─────────────────────────────────────────────────────────────────────────
CREATE TABLE usuario (
  idUsuario INT PRIMARY KEY AUTO_INCREMENT,
  documentoFuncionario VARCHAR(20) NULL,
  email VARCHAR(150) NOT NULL UNIQUE,
  passwordHash VARCHAR(255) NOT NULL,
  rol VARCHAR(20) NOT NULL DEFAULT 'evaluador',
  activo TINYINT(1) NOT NULL DEFAULT 1,
  resetToken VARCHAR(64) NULL,
  resetExpira DATETIME NULL,
  ultimoAcceso DATETIME NULL,
  creadoEn DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (documentoFuncionario) REFERENCES funcionario(documentoFuncionario)
    ON DELETE SET NULL
);

-- Cuenta administradora de prueba — clave: admin123 (cámbiala tras el primer ingreso)
INSERT INTO usuario (documentoFuncionario, email, passwordHash, rol, activo)
VALUES (NULL, 'admin@sena.edu.co', '$2y$12$l6072WMLA1Zf8eHIyWAdbu.N5tJ5dMSkqxLlA.YJQgdrnKEv13ZO6', 'admin', 1);

-- ─────────────────────────────────────────────────────────────────────────
-- Catálogos base: sin CRUD propio en la aplicación, requeridos por los
-- formularios de aprendices/funcionarios y por los importadores.
-- ─────────────────────────────────────────────────────────────────────────
INSERT INTO tipodocumento (nombre, sigla) VALUES
  ('Cédula de ciudadanía',    'CC'),
  ('Tarjeta de identidad',    'TI'),
  ('Cédula de extranjería',   'CE'),
  ('Pasaporte',               'PA'),
  ('Registro civil',          'RC');

-- Nombres exactos requeridos por el código (Aprendiz::idEstadoTrasladado(),
-- ImportadorSofiaPlus::mapearEstadoAprendiz(), dashboard).
INSERT INTO estadoaprendiz (nombreEstado) VALUES
  ('En formación'),
  ('Retirado'),
  ('Trasladado'),
  ('Egresado');

INSERT INTO subestado (nombreSubEstado, idEstadoAprendiz) VALUES
  ('Retiro voluntario',                 (SELECT idEstadoAprendiz FROM estadoaprendiz WHERE nombreEstado = 'Retirado')),
  ('Cancelado Por Mal Comportamiento',  (SELECT idEstadoAprendiz FROM estadoaprendiz WHERE nombreEstado = 'Retirado')),
  ('Cancelado por inasistencia',        (SELECT idEstadoAprendiz FROM estadoaprendiz WHERE nombreEstado = 'Retirado')),
  ('Cancelado por bajo rendimiento',    (SELECT idEstadoAprendiz FROM estadoaprendiz WHERE nombreEstado = 'Retirado')),
  ('Traslado de regional',              (SELECT idEstadoAprendiz FROM estadoaprendiz WHERE nombreEstado = 'Trasladado')),
  ('Traslado de programa',              (SELECT idEstadoAprendiz FROM estadoaprendiz WHERE nombreEstado = 'Trasladado'));