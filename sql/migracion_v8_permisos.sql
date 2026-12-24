-- =====================================================================
-- SISTEMA DE CARGA HORARIA UNT - MIGRACION v8
-- 1. Tipo de curso y numero de alumnos de cada seccion (columnas del formato F01-CAD).
-- 2. Permisos por cuenta: administrador, direccion y docente.
-- 3. Dia, hora y lugar de la carga no lectiva (formato F03-CAD).
-- Requiere la v7. No borra datos y se puede ejecutar mas de una vez.
-- Tambien se puede aplicar desde el sistema (boton "Actualizar base de datos").
-- =====================================================================
USE `sistema_carga_horaria_unt_v4`;
SET NAMES utf8mb4;

-- El tipo va en la seccion y no en el curso: "Repeticion" depende del grupo.
ALTER TABLE `seccion`
  ADD COLUMN IF NOT EXISTS `tipo_curso` enum('O','E','R','ES','EP') DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS `alumnos` smallint(5) UNSIGNED DEFAULT NULL;

-- Las cuentas que ya existen siguen como administrador. Las nuevas nacen con el permiso menor.
ALTER TABLE `usuario_sistema`
  MODIFY `rol` enum('ADMIN','DIRECCION','DOCENTE') NOT NULL DEFAULT 'DOCENTE',
  ADD COLUMN IF NOT EXISTS `codigo_docente` varchar(20) DEFAULT NULL;
ALTER TABLE `usuario_sistema`
  ADD UNIQUE KEY IF NOT EXISTS `uq_usuario_docente` (`codigo_docente`);
ALTER TABLE `usuario_sistema`
  ADD CONSTRAINT `fk_usuario_docente` FOREIGN KEY IF NOT EXISTS (`codigo_docente`) REFERENCES `docente` (`codigo_docente`) ON DELETE SET NULL ON UPDATE CASCADE;

-- id_no_lectiva NULL = preparacion y evaluacion, que se calcula sola y puede no tener fila propia.
-- Solo de lunes a viernes: el formato F03-CAD reserva el sabado para las clases.
CREATE TABLE IF NOT EXISTS `horario_no_lectivo` (
  `id_bloque` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `codigo_docente` varchar(20) NOT NULL,
  `id_periodo` int(10) UNSIGNED NOT NULL,
  `id_no_lectiva` bigint(20) UNSIGNED DEFAULT NULL,
  `dia_semana` tinyint(3) UNSIGNED NOT NULL,
  `hora_inicio` time NOT NULL,
  `hora_fin` time NOT NULL,
  `lugar` varchar(4) NOT NULL DEFAULT '',
  `ambiente` varchar(40) NOT NULL DEFAULT '',
  PRIMARY KEY (`id_bloque`),
  KEY `idx_bloque_docente` (`codigo_docente`,`id_periodo`,`dia_semana`),
  KEY `idx_bloque_periodo` (`id_periodo`),
  KEY `idx_bloque_actividad` (`id_no_lectiva`),
  CONSTRAINT `fk_bloque_docente` FOREIGN KEY (`codigo_docente`) REFERENCES `docente` (`codigo_docente`) ON UPDATE CASCADE,
  CONSTRAINT `fk_bloque_periodo` FOREIGN KEY (`id_periodo`) REFERENCES `periodo_academico` (`id_periodo`) ON UPDATE CASCADE,
  CONSTRAINT `fk_bloque_actividad` FOREIGN KEY (`id_no_lectiva`) REFERENCES `carga_no_lectiva` (`id_no_lectiva`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `chk_bloque_dia` CHECK (`dia_semana` BETWEEN 1 AND 5),
  CONSTRAINT `chk_bloque_horas` CHECK (`hora_fin` > `hora_inicio`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
