-- =====================================================================
-- SISTEMA DE CARGA HORARIA UNT - MIGRACION v6
-- Disponibilidad docente, tipo de aula, historial de cambios y control de accesos.
-- Requiere la v5. No borra datos y se puede ejecutar mas de una vez.
-- Tambien se puede aplicar desde el sistema: actualizar.php (boton "Actualizar base de datos").
-- =====================================================================
USE `sistema_carga_horaria_unt_v4`;
SET NAMES utf8mb4;

-- 1. Malla curricular: ya existe en la instalacion completa; se crea vacia si faltara.
CREATE TABLE IF NOT EXISTS `malla_curricular` (
  `id_escuela` int(10) UNSIGNED NOT NULL,
  `codigo_asignatura` varchar(20) NOT NULL,
  `ciclo_malla` tinyint UNSIGNED NOT NULL,
  `orden_ciclo` tinyint UNSIGNED NOT NULL,
  `horas_teoria` tinyint UNSIGNED NOT NULL DEFAULT 0,
  `horas_practica` tinyint UNSIGNED NOT NULL DEFAULT 0,
  `horas_laboratorio` tinyint UNSIGNED NOT NULL DEFAULT 0,
  `creditos` tinyint UNSIGNED NOT NULL,
  PRIMARY KEY (`id_escuela`,`codigo_asignatura`),
  UNIQUE KEY `uq_malla_ciclo_orden` (`id_escuela`,`ciclo_malla`,`orden_ciclo`),
  KEY `idx_malla_asignatura` (`codigo_asignatura`),
  CONSTRAINT `fk_malla_escuela` FOREIGN KEY (`id_escuela`) REFERENCES `escuela` (`id_escuela`) ON UPDATE CASCADE,
  CONSTRAINT `fk_malla_asignatura` FOREIGN KEY (`codigo_asignatura`) REFERENCES `asignatura` (`codigo_asignatura`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Aulas: tipo de ambiente y baja sin borrar
ALTER TABLE `aula`
  ADD COLUMN IF NOT EXISTS `tipo` enum('AULA','LABORATORIO') NOT NULL DEFAULT 'AULA',
  ADD COLUMN IF NOT EXISTS `activa` tinyint(1) NOT NULL DEFAULT 1;

-- Clasificacion inicial: solo si todavia no hay ningun laboratorio marcado
UPDATE `aula` SET `tipo` = 'LABORATORIO'
WHERE (`codigo_aula` LIKE 'LAB%' OR `descripcion` LIKE 'Laboratorio%')
  AND NOT EXISTS (SELECT 1 FROM (SELECT `id_aula` FROM `aula` WHERE `tipo` = 'LABORATORIO' LIMIT 1) AS `ya`);

-- 3. Disponibilidad docente por hora. Sin fila = disponible.
CREATE TABLE IF NOT EXISTS `disponibilidad_docente` (
  `codigo_docente` varchar(20) NOT NULL,
  `id_periodo` int(10) UNSIGNED NOT NULL,
  `dia_semana` tinyint(3) UNSIGNED NOT NULL,
  `hora` tinyint(3) UNSIGNED NOT NULL,
  `estado` enum('PREFERIDA','NO_DISPONIBLE') NOT NULL,
  PRIMARY KEY (`codigo_docente`,`id_periodo`,`dia_semana`,`hora`),
  KEY `idx_disponibilidad_periodo` (`id_periodo`),
  CONSTRAINT `fk_disponibilidad_docente` FOREIGN KEY (`codigo_docente`) REFERENCES `docente` (`codigo_docente`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_disponibilidad_periodo` FOREIGN KEY (`id_periodo`) REFERENCES `periodo_academico` (`id_periodo`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `chk_disponibilidad` CHECK (`dia_semana` BETWEEN 1 AND 7 AND `hora` BETWEEN 0 AND 23)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Historial de cambios del horario
CREATE TABLE IF NOT EXISTS `historial_horario` (
  `id_historial` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_periodo` int(10) UNSIGNED NOT NULL,
  `id_usuario` int(10) UNSIGNED DEFAULT NULL,
  `accion` enum('CREAR','MOVER','ELIMINAR','PROPUESTA','IMPORTAR') NOT NULL,
  `detalle` varchar(400) NOT NULL,
  `fecha` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_historial`),
  KEY `idx_historial_periodo` (`id_periodo`,`id_historial`),
  CONSTRAINT `fk_historial_periodo` FOREIGN KEY (`id_periodo`) REFERENCES `periodo_academico` (`id_periodo`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_historial_usuario` FOREIGN KEY (`id_usuario`) REFERENCES `usuario_sistema` (`id_usuario`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Intentos fallidos de acceso (limite por equipo y usuario)
CREATE TABLE IF NOT EXISTS `intento_acceso` (
  `id_intento` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `usuario` varchar(60) NOT NULL,
  `ip` varchar(45) NOT NULL,
  `fecha` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_intento`),
  KEY `idx_intento` (`ip`,`usuario`,`fecha`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
