-- =====================================================================
-- SISTEMA DE CARGA HORARIA UNT - MIGRACION v7
-- 1. Carga no lectiva por docente y periodo, con los rubros del formato F01-CAD
--    (Reglamento N.o 005-2024-APER-ACAD/URH, RCU 157-2024/UNT).
-- 2. Cuentas que esperan aprobacion.
-- No borra datos y se puede ejecutar mas de una vez.
-- Tambien se puede aplicar desde el sistema (boton "Actualizar base de datos").
-- =====================================================================
USE `sistema_carga_horaria_unt_v4`;
SET NAMES utf8mb4;

-- PREPARACION sin fila = se calcula sola (la mitad de las horas de clase).
CREATE TABLE IF NOT EXISTS `carga_no_lectiva` (
  `id_no_lectiva` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `codigo_docente` varchar(20) NOT NULL,
  `id_periodo` int(10) UNSIGNED NOT NULL,
  `rubro` enum('PREPARACION','TUTORIA','INVESTIGACION','RSU','TESIS','CAPACITACION','ACREDITACION','COMISION','GOBIERNO','GESTION') NOT NULL,
  `cargo` varchar(30) DEFAULT NULL,
  `horas_semanales` decimal(4,1) NOT NULL,
  `descripcion` varchar(300) NOT NULL DEFAULT '',
  `documento` varchar(120) NOT NULL DEFAULT '',
  `id_usuario` int(10) UNSIGNED DEFAULT NULL,
  `fecha_registro` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_no_lectiva`),
  KEY `idx_no_lectiva_docente` (`codigo_docente`,`id_periodo`),
  KEY `idx_no_lectiva_periodo` (`id_periodo`),
  CONSTRAINT `fk_no_lectiva_docente` FOREIGN KEY (`codigo_docente`) REFERENCES `docente` (`codigo_docente`) ON UPDATE CASCADE,
  CONSTRAINT `fk_no_lectiva_periodo` FOREIGN KEY (`id_periodo`) REFERENCES `periodo_academico` (`id_periodo`) ON UPDATE CASCADE,
  CONSTRAINT `fk_no_lectiva_usuario` FOREIGN KEY (`id_usuario`) REFERENCES `usuario_sistema` (`id_usuario`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `chk_no_lectiva_horas` CHECK (`horas_semanales` BETWEEN 0 AND 40)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Las cuentas que ya existen quedan activas.
ALTER TABLE `usuario_sistema`
  ADD COLUMN IF NOT EXISTS `activo` tinyint(1) NOT NULL DEFAULT 1;
