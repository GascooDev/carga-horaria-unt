-- =====================================================================
-- SISTEMA DE CARGA HORARIA UNT - MIGRACION v5 (MANEJO DE HORARIOS)
-- Ejecutar DESPUES de importar sistema_carga_horaria_unt_v4_CORREGIDA.sql (ya incluida en base_ejemplo.sql)
-- Probado para MariaDB 10.11 (XAMPP). Es no destructiva: no borra filas.
-- Se puede ejecutar mas de una vez (usa IF NOT EXISTS / CREATE OR REPLACE).
-- AVISO: haga un respaldo antes. ALTER TABLE y CREATE VIEW hacen COMMIT implicito.
-- =====================================================================
USE `sistema_carga_horaria_unt_v4`;
SET NAMES utf8mb4;

-- ---------------------------------------------------------------------
-- 1. Importacion de horarios: periodo, usuario, opciones y fecha de proceso
-- ---------------------------------------------------------------------
ALTER TABLE `importacion_horario`
  ADD COLUMN IF NOT EXISTS `id_periodo` int(10) UNSIGNED NULL DEFAULT NULL AFTER `id_escuela`,
  ADD COLUMN IF NOT EXISTS `id_usuario` int(10) UNSIGNED NULL DEFAULT NULL AFTER `id_designacion_responsable`,
  ADD COLUMN IF NOT EXISTS `opciones` varchar(255) NULL DEFAULT NULL AFTER `observaciones`,
  ADD COLUMN IF NOT EXISTS `fecha_proceso` datetime NULL DEFAULT NULL AFTER `opciones`;

ALTER TABLE `importacion_horario`
  ADD INDEX IF NOT EXISTS `idx_importacion_periodo` (`id_periodo`),
  ADD INDEX IF NOT EXISTS `idx_importacion_usuario` (`id_usuario`);

ALTER TABLE `importacion_horario`
  ADD CONSTRAINT `fk_importacion_periodo` FOREIGN KEY IF NOT EXISTS (`id_periodo`)
      REFERENCES `periodo_academico` (`id_periodo`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_importacion_usuario` FOREIGN KEY IF NOT EXISTS (`id_usuario`)
      REFERENCES `usuario_sistema` (`id_usuario`) ON DELETE SET NULL ON UPDATE CASCADE;

-- ---------------------------------------------------------------------
-- 2. Detalle de importacion: datos resueltos para el paso PREVIEW -> ASIGNACION
-- ---------------------------------------------------------------------
ALTER TABLE `detalle_importacion_horario`
  ADD COLUMN IF NOT EXISTS `tipo_actividad_archivo` varchar(20) NULL DEFAULT NULL AFTER `seccion_archivo`,
  ADD COLUMN IF NOT EXISTS `nivel` enum('OK','ADVERTENCIA','ERROR') NOT NULL DEFAULT 'OK' AFTER `estado`,
  ADD COLUMN IF NOT EXISTS `id_seccion_resuelta` bigint(20) UNSIGNED NULL DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS `id_carga_resuelta` bigint(20) UNSIGNED NULL DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS `id_aula_resuelta` int(10) UNSIGNED NULL DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS `dia_resuelto` tinyint(3) UNSIGNED NULL DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS `hora_inicio_resuelta` time NULL DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS `hora_fin_resuelta` time NULL DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS `id_horario_creado` bigint(20) UNSIGNED NULL DEFAULT NULL,
  MODIFY `mensaje_validacion` varchar(600) DEFAULT NULL;

ALTER TABLE `detalle_importacion_horario`
  ADD INDEX IF NOT EXISTS `idx_detalle_horario` (`id_horario_creado`);

ALTER TABLE `detalle_importacion_horario`
  ADD CONSTRAINT `fk_detalle_horario` FOREIGN KEY IF NOT EXISTS (`id_horario_creado`)
      REFERENCES `horario` (`id_horario`) ON DELETE SET NULL ON UPDATE CASCADE;

-- ---------------------------------------------------------------------
-- 3. Horario: reglas basicas y fecha de registro
--    (la tabla esta vacia en la v4, por lo que las reglas no fallan)
-- ---------------------------------------------------------------------
ALTER TABLE `horario`
  ADD COLUMN IF NOT EXISTS `fecha_registro` datetime NOT NULL DEFAULT current_timestamp();

ALTER TABLE `horario`
  ADD CONSTRAINT IF NOT EXISTS `chk_horario_dia` CHECK (`dia_semana` BETWEEN 1 AND 7),
  ADD CONSTRAINT IF NOT EXISTS `chk_horario_rango` CHECK (`hora_fin` > `hora_inicio`);

ALTER TABLE `horario`
  ADD INDEX IF NOT EXISTS `idx_horario_dia` (`dia_semana`, `hora_inicio`, `hora_fin`);

-- ---------------------------------------------------------------------
-- 4. Vistas
-- ---------------------------------------------------------------------
-- 4a. vista_horarios: mismas columnas que antes + identificadores y horas del bloque
CREATE OR REPLACE VIEW `vista_horarios` AS
SELECT h.id_horario, p.anio, p.ciclo, esc.nombre AS escuela,
       a.codigo_asignatura, a.nombre AS asignatura, sec.etiqueta AS seccion,
       d.codigo_docente, concat_ws(' ', d.nombres, d.apellido_paterno, d.apellido_materno) AS docente,
       ch.tipo_actividad, h.dia_semana, h.hora_inicio, h.hora_fin, au.codigo_aula AS aula,
       h.id_carga, ch.id_seccion, sec.id_periodo, sec.id_escuela, h.id_aula, h.id_importacion,
       ch.estado AS estado_carga, ch.horas_semanales AS horas_carga,
       ROUND(TIME_TO_SEC(TIMEDIFF(h.hora_fin, h.hora_inicio)) / 3600, 2) AS horas_bloque
FROM horario h
JOIN carga_horaria ch ON ch.id_carga = h.id_carga
JOIN docente d ON d.codigo_docente = ch.codigo_docente
JOIN seccion sec ON sec.id_seccion = ch.id_seccion
JOIN asignatura a ON a.codigo_asignatura = sec.codigo_asignatura
JOIN escuela esc ON esc.id_escuela = sec.id_escuela
JOIN periodo_academico p ON p.id_periodo = sec.id_periodo
LEFT JOIN aula au ON au.id_aula = h.id_aula;

-- 4b. vista_programacion_carga: horas asignadas vs horas programadas en horario
CREATE OR REPLACE VIEW `vista_programacion_carga` AS
SELECT ch.id_carga, sec.id_periodo, p.anio, p.ciclo, sec.id_escuela,
       ch.codigo_docente,
       concat_ws(' ', d.apellido_paterno, d.apellido_materno, d.nombres) AS docente,
       d.id_departamento,
       a.codigo_asignatura, a.nombre AS asignatura,
       sec.id_seccion, sec.etiqueta AS seccion,
       ch.tipo_actividad, ch.estado, ch.horas_semanales AS horas_carga,
       COALESCE(ROUND(SUM(TIME_TO_SEC(TIMEDIFF(h.hora_fin, h.hora_inicio))) / 3600, 2), 0) AS horas_programadas,
       COUNT(h.id_horario) AS bloques,
       CASE
         WHEN COUNT(h.id_horario) = 0 THEN 'SIN_HORARIO'
         WHEN ROUND(SUM(TIME_TO_SEC(TIMEDIFF(h.hora_fin, h.hora_inicio))) / 3600, 2) < ch.horas_semanales THEN 'PARCIAL'
         WHEN ROUND(SUM(TIME_TO_SEC(TIMEDIFF(h.hora_fin, h.hora_inicio))) / 3600, 2) > ch.horas_semanales THEN 'EXCEDIDA'
         ELSE 'COMPLETA'
       END AS estado_programacion
FROM carga_horaria ch
JOIN docente d ON d.codigo_docente = ch.codigo_docente
JOIN seccion sec ON sec.id_seccion = ch.id_seccion
JOIN asignatura a ON a.codigo_asignatura = sec.codigo_asignatura
JOIN periodo_academico p ON p.id_periodo = sec.id_periodo
LEFT JOIN horario h ON h.id_carga = ch.id_carga
WHERE ch.estado <> 'ANULADA'
GROUP BY ch.id_carga, sec.id_periodo, p.anio, p.ciclo, sec.id_escuela, ch.codigo_docente,
         d.apellido_paterno, d.apellido_materno, d.nombres, d.id_departamento,
         a.codigo_asignatura, a.nombre, sec.id_seccion, sec.etiqueta,
         ch.tipo_actividad, ch.estado, ch.horas_semanales;

-- 4c. vista_cruces_horario: cruces ya guardados (docente, seccion o aula), por periodo
CREATE OR REPLACE VIEW `vista_cruces_horario` AS
SELECT s1.id_periodo,
       h1.id_horario AS id_horario_a, h2.id_horario AS id_horario_b,
       h1.dia_semana,
       GREATEST(h1.hora_inicio, h2.hora_inicio) AS desde,
       LEAST(h1.hora_fin, h2.hora_fin) AS hasta,
       CASE WHEN c1.codigo_docente = c2.codigo_docente THEN 'DOCENTE'
            WHEN c1.id_seccion = c2.id_seccion THEN 'SECCION'
            ELSE 'AULA' END AS tipo_cruce
FROM horario h1
JOIN carga_horaria c1 ON c1.id_carga = h1.id_carga AND c1.estado <> 'ANULADA'
JOIN seccion s1 ON s1.id_seccion = c1.id_seccion
JOIN horario h2 ON h2.id_horario > h1.id_horario
               AND h2.dia_semana = h1.dia_semana
               AND h2.hora_inicio < h1.hora_fin
               AND h2.hora_fin > h1.hora_inicio
JOIN carga_horaria c2 ON c2.id_carga = h2.id_carga AND c2.estado <> 'ANULADA'
JOIN seccion s2 ON s2.id_seccion = c2.id_seccion AND s2.id_periodo = s1.id_periodo
WHERE c1.codigo_docente = c2.codigo_docente
   OR c1.id_seccion = c2.id_seccion
   OR (h1.id_aula IS NOT NULL AND h1.id_aula = h2.id_aula);

-- 4d. Correccion: los docentes sin jornada (fichas incompletas) quedaban fuera
CREATE OR REPLACE VIEW `vista_control_minimo_lectivo` AS
SELECT p.id_periodo, p.anio, p.ciclo, d.codigo_docente,
       concat_ws(' ', d.nombres, d.apellido_paterno, d.apellido_materno) AS docente,
       j.codigo_jornada, j.horas_semanales AS horas_jornada,
       reg.horas_minimas AS minimo_lectivo, reg.estado_regla,
       COUNT(ch.id_carga) AS asignaciones_aprobadas,
       COALESCE(SUM(ch.horas_semanales), 0.0) AS horas_lectivas_aprobadas,
       CASE WHEN COUNT(ch.id_carga) = 0 THEN 'SIN_CARGA_APROBADA'
            WHEN reg.horas_minimas IS NULL THEN 'SIN_MINIMO_DEFINIDO'
            WHEN SUM(ch.horas_semanales) >= reg.horas_minimas THEN 'ALCANZA_MINIMO'
            WHEN reg.estado_regla = 'CONFIRMADA' THEN 'BAJO_MINIMO_CONFIRMADO'
            ELSE 'BAJO_REFERENCIA' END AS validacion
FROM docente d
JOIN periodo_academico p
LEFT JOIN jornada_dedicacion j ON j.codigo_jornada = d.codigo_jornada
LEFT JOIN regla_minimo_lectivo reg ON reg.codigo_jornada = d.codigo_jornada
LEFT JOIN seccion s ON s.id_periodo = p.id_periodo
LEFT JOIN carga_horaria ch ON ch.id_seccion = s.id_seccion
                          AND ch.codigo_docente = d.codigo_docente
                          AND ch.estado = 'APROBADA'
WHERE d.activo = 1
GROUP BY p.id_periodo, p.anio, p.ciclo, d.codigo_docente, d.nombres, d.apellido_paterno,
         d.apellido_materno, j.codigo_jornada, j.horas_semanales, reg.horas_minimas, reg.estado_regla;

-- ---------------------------------------------------------------------
-- 5. Comprobacion
-- ---------------------------------------------------------------------
SELECT (SELECT COUNT(*) FROM horario) AS bloques_horario,
       (SELECT COUNT(*) FROM vista_programacion_carga) AS cargas_activas,
       (SELECT COUNT(*) FROM vista_cruces_horario) AS cruces_detectados;
