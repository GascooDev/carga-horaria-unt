-- =====================================================================
-- SISTEMA DE CARGA HORARIA UNT - MIGRACION v9
-- Sesiones abiertas con JWT. Permite anular un token antes de que venza.
-- Requiere la v8. No borra datos y se puede ejecutar mas de una vez.
-- Tambien se puede aplicar desde el sistema (boton "Actualizar base de datos").
-- =====================================================================
USE `sistema_carga_horaria_unt_v4`;
SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS `sesion_acceso` (
  `token_hash` char(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `id_usuario` int(10) UNSIGNED NOT NULL,
  `vence` datetime NOT NULL,
  PRIMARY KEY (`token_hash`),
  KEY `idx_sesion_usuario` (`id_usuario`),
  KEY `idx_sesion_vence` (`vence`),
  CONSTRAINT `fk_sesion_usuario` FOREIGN KEY (`id_usuario`) REFERENCES `usuario_sistema` (`id_usuario`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
