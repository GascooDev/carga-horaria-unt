-- DATOS FICTICIOS: los docentes, DNI, correos, fechas y estudios de este archivo no corresponden a personas reales.
-- La base de datos real no se publica.
--
-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Servidor: 127.0.0.1
-- Tiempo de generación: 27-10-2026 a las 04:39:01
-- Versión del servidor: 10.11.16-MariaDB
-- Versión de PHP: 8.3.36

CREATE DATABASE IF NOT EXISTS `sistema_carga_horaria_unt_v4` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `sistema_carga_horaria_unt_v4`;

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de datos: `sistema_carga_horaria_unt_v4`
--

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `asignatura`
--

CREATE TABLE `asignatura` (
  `codigo_asignatura` varchar(20) NOT NULL,
  `nombre` varchar(160) NOT NULL,
  `id_departamento` int(10) UNSIGNED DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `asignatura`
--

INSERT INTO `asignatura` (`codigo_asignatura`, `nombre`, `id_departamento`) VALUES
('14070.', 'Ingeniería de Software II', 1);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `aula`
--

CREATE TABLE `aula` (
  `id_aula` int(10) UNSIGNED NOT NULL,
  `codigo_aula` varchar(30) NOT NULL,
  `descripcion` varchar(160) DEFAULT NULL,
  `capacidad` smallint(5) UNSIGNED DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `carga_horaria`
--

CREATE TABLE `carga_horaria` (
  `id_carga` bigint(20) UNSIGNED NOT NULL,
  `codigo_docente` varchar(20) NOT NULL,
  `id_seccion` bigint(20) UNSIGNED NOT NULL,
  `tipo_actividad` enum('TEORIA','PRACTICA','LABORATORIO') NOT NULL,
  `horas_semanales` decimal(4,1) NOT NULL,
  `id_designacion_asignador` bigint(20) UNSIGNED DEFAULT NULL,
  `fecha_asignacion` datetime NOT NULL DEFAULT current_timestamp(),
  `estado` enum('BORRADOR','APROBADA','ANULADA') NOT NULL DEFAULT 'BORRADOR'
) ;

--
-- Volcado de datos para la tabla `carga_horaria`
--

INSERT INTO `carga_horaria` (`id_carga`, `codigo_docente`, `id_seccion`, `tipo_actividad`, `horas_semanales`, `id_designacion_asignador`, `fecha_asignacion`, `estado`) VALUES
(1, '1014', 1, 'LABORATORIO', 2.0, NULL, '2026-10-24 23:34:44', 'BORRADOR');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `cargo`
--

CREATE TABLE `cargo` (
  `id_cargo` smallint(5) UNSIGNED NOT NULL,
  `nombre` varchar(100) NOT NULL,
  `ambito` enum('DEPARTAMENTO','ESCUELA') NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `cargo`
--

INSERT INTO `cargo` (`id_cargo`, `nombre`, `ambito`) VALUES
(1, 'Director de Departamento', 'DEPARTAMENTO'),
(2, 'Director de Escuela', 'ESCUELA');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `categoria_docente`
--

CREATE TABLE `categoria_docente` (
  `codigo_categoria` char(3) NOT NULL,
  `nombre` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `categoria_docente`
--

INSERT INTO `categoria_docente` (`codigo_categoria`, `nombre`) VALUES
('ASO', 'Asociado'),
('AUX', 'Auxiliar'),
('PRI', 'Principal');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `condicion_docente`
--

CREATE TABLE `condicion_docente` (
  `codigo_condicion` char(3) NOT NULL,
  `nombre` varchar(60) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `condicion_docente`
--

INSERT INTO `condicion_docente` (`codigo_condicion`, `nombre`) VALUES
('CON', 'Contratado'),
('NOM', 'Nombrado (ordinario)');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `departamento`
--

CREATE TABLE `departamento` (
  `id_departamento` int(10) UNSIGNED NOT NULL,
  `id_facultad` int(10) UNSIGNED NOT NULL,
  `nombre` varchar(160) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `departamento`
--

INSERT INTO `departamento` (`id_departamento`, `id_facultad`, `nombre`) VALUES
(3, 1, 'DEPARTAMENTO ACADEMICO DE FISICA'),
(1, 1, 'DEPARTAMENTO ACADEMICO DE INFORMATICA'),
(2, 1, 'DEPARTAMENTO ACADEMICO DE MATEMATICAS'),
(4, 2, 'DEPARTAMENTO ACADEMICO DE CIENCIAS DE LA EDUCACION'),
(5, 2, 'DEPARTAMENTO ACADEMICO DE FILOSOFIA Y ARTE');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `designacion_cargo`
--

CREATE TABLE `designacion_cargo` (
  `id_designacion` bigint(20) UNSIGNED NOT NULL,
  `codigo_docente` varchar(20) NOT NULL,
  `id_cargo` smallint(5) UNSIGNED NOT NULL,
  `id_departamento` int(10) UNSIGNED DEFAULT NULL,
  `id_escuela` int(10) UNSIGNED DEFAULT NULL,
  `fecha_inicio` date NOT NULL,
  `fecha_fin` date DEFAULT NULL,
  `resolucion` varchar(100) DEFAULT NULL
) ;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `detalle_importacion_horario`
--

CREATE TABLE `detalle_importacion_horario` (
  `id_detalle` bigint(20) UNSIGNED NOT NULL,
  `id_importacion` bigint(20) UNSIGNED NOT NULL,
  `numero_fila` int(10) UNSIGNED NOT NULL,
  `codigo_docente_archivo` varchar(30) DEFAULT NULL,
  `codigo_asignatura_archivo` varchar(30) DEFAULT NULL,
  `seccion_archivo` varchar(20) DEFAULT NULL,
  `dia_archivo` varchar(20) DEFAULT NULL,
  `inicio_archivo` varchar(20) DEFAULT NULL,
  `fin_archivo` varchar(20) DEFAULT NULL,
  `aula_archivo` varchar(30) DEFAULT NULL,
  `estado` enum('PENDIENTE','ACEPTADA','RECHAZADA') NOT NULL DEFAULT 'PENDIENTE',
  `mensaje_validacion` varchar(300) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `docente`
--

CREATE TABLE `docente` (
  `codigo_docente` varchar(20) NOT NULL,
  `nombres` varchar(120) NOT NULL,
  `apellido_paterno` varchar(90) NOT NULL,
  `apellido_materno` varchar(100) NOT NULL,
  `dni` char(8) NOT NULL,
  `edad_ficha` tinyint(3) UNSIGNED DEFAULT NULL,
  `fecha_referencia_edad` date NOT NULL,
  `correo_ficha` varchar(180) DEFAULT NULL,
  `fecha_ingreso` date NOT NULL,
  `codigo_condicion` char(3) NOT NULL,
  `codigo_categoria` char(3) DEFAULT NULL,
  `codigo_tipo_contrato` char(2) DEFAULT NULL,
  `codigo_jornada` varchar(10) NOT NULL,
  `codigo_pension` varchar(8) NOT NULL,
  `id_departamento` int(10) UNSIGNED NOT NULL,
  `activo` tinyint(1) NOT NULL DEFAULT 1
) ;

--
-- Volcado de datos para la tabla `docente`
--

INSERT INTO `docente` (`codigo_docente`, `nombres`, `apellido_paterno`, `apellido_materno`, `dni`, `edad_ficha`, `fecha_referencia_edad`, `correo_ficha`, `fecha_ingreso`, `codigo_condicion`, `codigo_categoria`, `codigo_tipo_contrato`, `codigo_jornada`, `codigo_pension`, `id_departamento`, `activo`) VALUES
('1003', 'Marcela Gabriela', 'Cárdenas', 'Herrera', '00001003', 63, '2026-10-12', 'docente1003@example.com', '2021-04-22', 'CON', NULL, 'B2', 'TP16', 'AFP', 1, 1),
('1004', 'Julia Paula', 'Montoya', 'Galindo', '00001004', 49, '2026-10-12', 'docente1004@example.com', '2020-01-13', 'CON', NULL, 'B1', 'TC32', 'AFP', 1, 1),
('1009', 'Olivia Lucía', 'Salinas', 'Cáceres', '00001009', 46, '2026-10-12', 'docente1009@example.com', '2018-11-04', 'NOM', 'AUX', NULL, 'TC40', 'AFP', 1, 1),
('1012', 'Rodrigo Leonardo', 'Fuentes', 'Montoya', '00001012', 44, '2026-10-12', 'docente1012@example.com', '2013-06-16', 'CON', NULL, 'B2', 'TP16', 'AFP', 3, 1),
('1013', 'Adrián Gonzalo', 'Cortez', 'Campos', '00001013', 34, '2026-10-12', 'docente1013@example.com', '2024-03-14', 'NOM', 'ASO', NULL, 'TC40', 'AFP', 1, 1),
('1014', 'Julia Natalia', 'Espinoza', 'Cortez', '00001014', 63, '2026-10-12', 'docente1014@example.com', '2013-01-24', 'NOM', 'AUX', NULL, 'DE', 'SNP', 1, 1),
('1019', 'Camila Julia', 'Paredes', 'Tapia', '00001019', 51, '2026-10-12', 'docente1019@example.com', '2018-11-14', 'NOM', 'PRI', NULL, 'DE', 'AFP', 1, 1),
('1020', 'Alberto Joaquín', 'Vega', 'Galindo', '00001020', 57, '2026-10-12', 'docente1020@example.com', '1997-09-17', 'CON', NULL, 'B1', 'TC32', 'SNP', 3, 1),
('1022', 'Sara Marcela', 'Paredes', 'Salinas', '00001022', 60, '2026-10-12', 'docente1022@example.com', '2002-10-28', 'CON', NULL, 'B1', 'TC32', 'AFP', 1, 1),
('1023', 'Julia Gabriela', 'Quiroga', 'Vega', '00001023', 51, '2026-10-12', 'docente1023@example.com', '2025-05-29', 'NOM', 'PRI', NULL, 'DE', 'SNP', 1, 1),
('1024', 'Paula Andrea', 'Tapia', 'Carrillo', '00001024', 49, '2026-10-12', 'docente1024@example.com', '2016-10-17', 'NOM', 'ASO', NULL, 'DE', 'SNP', 1, 1),
('1025', 'Daniel Marcos', 'Carrillo', 'Salazar', '00001025', 44, '2026-10-12', 'docente1025@example.com', '2022-10-26', 'NOM', 'AUX', NULL, 'DE', 'AFP', 1, 1),
('1027', 'Martín Joaquín', 'Quiroga', 'Ibáñez', '00001027', 45, '2026-10-12', 'docente1027@example.com', '2015-10-06', 'CON', NULL, 'B2', 'TP16', 'SNP', 2, 1),
('1029', 'Eduardo Nicolás', 'Cortez', 'Ponce', '00001029', 37, '2026-10-12', 'docente1029@example.com', '2024-04-16', 'CON', NULL, 'B1', 'TC32', 'AFP', 1, 1),
('1030', 'Eduardo Joaquín', 'Paredes', 'Fuentes', '00001030', 44, '2026-10-12', 'docente1030@example.com', '2022-09-30', 'CON', NULL, 'B2', 'TP16', 'AFP', 4, 1),
('1032', 'Nicolás Andrés', 'Farfán', 'Salinas', '00001032', 44, '2026-10-12', 'docente1032@example.com', '2020-01-14', 'NOM', 'ASO', NULL, 'TC40', 'AFP', 1, 1),
('1034', 'Clara Laura', 'Ramírez', 'Salinas', '00001034', 52, '2026-10-12', 'docente1034@example.com', '2018-09-30', 'NOM', 'AUX', NULL, 'TC40', 'AFP', 1, 1),
('1035', 'Martín Leonardo', 'Valencia', 'Palacios', '00001035', 43, '2026-10-12', 'docente1035@example.com', '2025-03-22', 'CON', NULL, 'B2', 'TP16', 'AFP', 2, 1),
('1038', 'Iván Andrés', 'Landa', 'Ortega', '00001038', 38, '2026-10-12', 'docente1038@example.com', '2017-08-02', 'NOM', 'ASO', NULL, 'DE', 'AFP', 1, 1),
('1039', 'Joaquín Nicolás', 'Ibáñez', 'Maldonado', '00001039', 40, '2026-10-12', 'docente1039@example.com', '2023-07-17', 'NOM', 'ASO', NULL, 'TC40', 'SNP', 1, 1),
('1040', 'Olivia Gabriela', 'Landa', 'Solís', '00001040', 36, '2026-10-12', 'docente1040@example.com', '2022-12-11', 'NOM', 'AUX', NULL, 'DE', 'AFP', 1, 1),
('1044', 'Andrés Gonzalo', 'Quiroga', 'Paredes', '00001044', 42, '2026-10-12', 'docente1044@example.com', '2014-03-27', 'NOM', 'ASO', NULL, 'TP20', 'AFP', 1, 1),
('1045', 'Daniela Julia', 'Núñez', 'Herrera', '00001045', 50, '2026-10-12', 'docente1045@example.com', '2025-10-11', 'NOM', 'AUX', NULL, 'TC40', 'AFP', 1, 1),
('1047', 'Fabián Eduardo', 'Vega', 'Acosta', '00001047', 37, '2026-10-12', 'docente1047@example.com', '2024-03-26', 'CON', NULL, 'B2', 'TP16', 'AFP', 1, 1),
('1048', 'Andrés Iván', 'Solís', 'Ramírez', '00001048', 47, '2026-10-12', 'docente1048@example.com', '2015-08-02', 'CON', NULL, 'B1', 'TC32', 'AFP', 5, 1),
('1050', 'Hugo Gonzalo', 'Cortez', 'Maldonado', '00001050', 32, '2026-10-12', 'docente1050@example.com', '2024-07-21', 'CON', NULL, 'B2', 'TP16', 'AFP', 1, 1),
('1051', 'Leonardo Fabián', 'Landa', 'Ponce', '00001051', 63, '2026-10-12', 'docente1051@example.com', '2004-10-07', 'NOM', 'PRI', NULL, 'TC40', 'SNP', 1, 1),
('1052', 'Gabriela Natalia', 'Ramírez', 'Espinoza', '00001052', 39, '2026-10-12', 'docente1052@example.com', '2021-11-18', 'CON', NULL, 'B1', 'TC32', 'AFP', 1, 1),
('1053', 'Pablo Daniel', 'Ponce', 'Villegas', '00001053', 52, '2026-10-12', 'docente1053@example.com', '2021-03-13', 'NOM', 'PRI', NULL, 'TP20', 'AFP', 1, 1);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `escuela`
--

CREATE TABLE `escuela` (
  `id_escuela` int(10) UNSIGNED NOT NULL,
  `id_facultad` int(10) UNSIGNED NOT NULL,
  `nombre` varchar(160) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `escuela`
--

INSERT INTO `escuela` (`id_escuela`, `id_facultad`, `nombre`) VALUES
(1, 1, 'Escuela Profesional de Informática');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `estudio_docente`
--

CREATE TABLE `estudio_docente` (
  `id_estudio` bigint(20) UNSIGNED NOT NULL,
  `codigo_docente` varchar(20) NOT NULL,
  `codigo_nivel` varchar(12) NOT NULL,
  `nombre_grado` varchar(450) NOT NULL,
  `id_institucion` int(10) UNSIGNED NOT NULL,
  `fecha_obtencion` date DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `estudio_docente`
--

INSERT INTO `estudio_docente` (`id_estudio`, `codigo_docente`, `codigo_nivel`, `nombre_grado`, `id_institucion`, `fecha_obtencion`) VALUES
(1, '1003', 'BACHILLER', 'EN CIENCIAS DE LA COMPUTACION', 5, '1986-02-17'),
(2, '1003', 'TITULADO', 'INGENIERA INFORMATICA', 10, '1988-12-18'),
(3, '1003', 'DOCTORADO', 'EN CIENCIAS E INGENIERIA', 10, '1997-08-08'),
(4, '1004', 'BACHILLER', 'EN CIENCIAS DE LA COMPUTACION', 5, '2000-10-12'),
(5, '1004', 'TITULADO', 'INGENIERA INFORMATICA', 10, '2002-07-21'),
(6, '1004', 'MAESTRIA', 'EN INGENIERIA DE SISTEMAS', 10, '2006-06-25'),
(7, '1004', 'DOCTORADO', 'EN CIENCIAS E INGENIERIA', 14, '2011-04-22'),
(8, '1009', 'BACHILLER', 'EN CIENCIAS DE LA COMPUTACION', 10, '2003-07-26'),
(9, '1009', 'TITULADO', 'INGENIERA INFORMATICA', 14, '2005-07-29'),
(10, '1009', 'MAESTRIA', 'EN INGENIERIA DE SISTEMAS', 10, '2009-10-27'),
(11, '1009', 'DOCTORADO', 'EN CIENCIAS E INGENIERIA', 5, '2014-02-27'),
(12, '1012', 'BACHILLER', 'EN INGENIERIA DE SISTEMAS', 10, '2005-07-13'),
(13, '1012', 'TITULADO', 'INGENIERO DE SISTEMAS', 14, '2007-11-12'),
(14, '1012', 'MAESTRIA', 'EN INGENIERIA DE SISTEMAS', 10, '2011-07-31'),
(15, '1013', 'BACHILLER', 'EN CIENCIAS DE LA COMPUTACION', 10, '2015-04-25'),
(16, '1013', 'TITULADO', 'INGENIERO INFORMATICO', 10, '2017-10-27'),
(17, '1013', 'MAESTRIA', 'EN INGENIERIA DE SISTEMAS', 10, '2021-09-13'),
(18, '1014', 'BACHILLER', 'EN INGENIERIA DE SISTEMAS', 10, '1986-03-03'),
(19, '1014', 'TITULADO', 'INGENIERA DE SISTEMAS', 5, '1988-09-04'),
(20, '1019', 'BACHILLER', 'EN INGENIERIA DE SISTEMAS', 10, '1998-01-12'),
(21, '1019', 'TITULADO', 'INGENIERA DE SISTEMAS', 10, '2000-09-27'),
(22, '1019', 'MAESTRIA', 'EN INGENIERIA DE SISTEMAS', 10, '2004-11-19'),
(23, '1019', 'DOCTORADO', 'EN CIENCIAS E INGENIERIA', 5, '2009-07-20'),
(24, '1020', 'BACHILLER', 'EN INGENIERIA DE SISTEMAS', 10, '1992-04-21'),
(25, '1020', 'TITULADO', 'INGENIERO DE SISTEMAS', 10, '1994-08-14'),
(26, '1020', 'DOCTORADO', 'EN CIENCIAS E INGENIERIA', 14, '2003-02-20'),
(27, '1022', 'BACHILLER', 'EN CIENCIAS DE LA COMPUTACION', 10, '1989-08-30'),
(28, '1022', 'TITULADO', 'INGENIERA INFORMATICA', 10, '1991-10-21'),
(29, '1022', 'MAESTRIA', 'EN INGENIERIA DE SISTEMAS', 5, '1995-10-09'),
(30, '1022', 'DOCTORADO', 'EN CIENCIAS E INGENIERIA', 5, '2000-02-04'),
(31, '1023', 'BACHILLER', 'EN INGENIERIA DE SISTEMAS', 5, '1998-09-09'),
(32, '1023', 'TITULADO', 'INGENIERA DE SISTEMAS', 10, '2000-02-22'),
(33, '1023', 'MAESTRIA', 'EN INGENIERIA DE SISTEMAS', 10, '2004-01-19'),
(34, '1024', 'BACHILLER', 'EN INGENIERIA DE SISTEMAS', 10, '2000-06-12'),
(35, '1024', 'TITULADO', 'INGENIERA DE SISTEMAS', 10, '2002-08-27'),
(36, '1024', 'MAESTRIA', 'EN INGENIERIA DE SISTEMAS', 10, '2006-07-03'),
(37, '1024', 'DOCTORADO', 'EN CIENCIAS E INGENIERIA', 5, '2011-04-19'),
(38, '1025', 'BACHILLER', 'EN MATEMATICAS', 10, '2005-01-04'),
(39, '1025', 'TITULADO', 'LICENCIADO EN MATEMATICAS', 10, '2007-07-29'),
(40, '1025', 'MAESTRIA', 'EN INGENIERIA DE SISTEMAS', 10, '2011-09-20'),
(41, '1027', 'BACHILLER', 'EN MATEMATICAS', 10, '2004-04-12'),
(42, '1027', 'TITULADO', 'LICENCIADO EN MATEMATICAS', 10, '2006-03-19'),
(43, '1027', 'MAESTRIA', 'EN INGENIERIA DE SISTEMAS', 10, '2010-05-27'),
(44, '1027', 'DOCTORADO', 'EN CIENCIAS E INGENIERIA', 10, '2015-05-27'),
(45, '1029', 'BACHILLER', 'EN INGENIERIA DE SISTEMAS', 10, '2012-12-05'),
(46, '1029', 'TITULADO', 'INGENIERO DE SISTEMAS', 10, '2014-09-21'),
(47, '1029', 'MAESTRIA', 'EN INGENIERIA DE SISTEMAS', 14, '2018-12-13'),
(48, '1029', 'DOCTORADO', 'EN CIENCIAS E INGENIERIA', 5, '2023-07-13'),
(49, '1030', 'BACHILLER', 'EN INGENIERIA DE SISTEMAS', 10, '2005-07-09'),
(50, '1030', 'TITULADO', 'INGENIERO DE SISTEMAS', 10, '2007-09-17'),
(51, '1030', 'MAESTRIA', 'EN INGENIERIA DE SISTEMAS', 10, '2011-11-26'),
(52, '1032', 'BACHILLER', 'EN INGENIERIA DE SISTEMAS', 10, '2005-01-11'),
(53, '1032', 'TITULADO', 'INGENIERO DE SISTEMAS', 14, '2007-09-12'),
(54, '1032', 'MAESTRIA', 'EN INGENIERIA DE SISTEMAS', 10, '2011-04-26'),
(55, '1032', 'DOCTORADO', 'EN CIENCIAS E INGENIERIA', 5, '2016-03-11'),
(56, '1034', 'BACHILLER', 'EN CIENCIAS DE LA COMPUTACION', 10, '1997-07-13'),
(57, '1034', 'TITULADO', 'INGENIERA INFORMATICA', 14, '1999-12-14'),
(58, '1034', 'MAESTRIA', 'EN INGENIERIA DE SISTEMAS', 10, '2003-10-08'),
(59, '1035', 'BACHILLER', 'EN MATEMATICAS', 14, '2006-06-25'),
(60, '1035', 'TITULADO', 'LICENCIADO EN MATEMATICAS', 10, '2008-11-29'),
(61, '1035', 'MAESTRIA', 'EN INGENIERIA DE SISTEMAS', 10, '2012-05-18'),
(62, '1038', 'BACHILLER', 'EN INGENIERIA DE SISTEMAS', 10, '2011-09-25'),
(63, '1038', 'TITULADO', 'INGENIERO DE SISTEMAS', 10, '2013-08-12'),
(64, '1038', 'MAESTRIA', 'EN INGENIERIA DE SISTEMAS', 14, '2017-02-23'),
(65, '1039', 'BACHILLER', 'EN MATEMATICAS', 10, '2009-03-14'),
(66, '1039', 'TITULADO', 'LICENCIADO EN MATEMATICAS', 10, '2011-06-01'),
(67, '1039', 'MAESTRIA', 'EN INGENIERIA DE SISTEMAS', 10, '2015-10-22'),
(68, '1040', 'BACHILLER', 'EN CIENCIAS DE LA COMPUTACION', 14, '2013-08-03'),
(69, '1040', 'TITULADO', 'INGENIERA INFORMATICA', 10, '2015-11-26'),
(70, '1040', 'MAESTRIA', 'EN INGENIERIA DE SISTEMAS', 5, '2019-08-18'),
(71, '1044', 'BACHILLER', 'EN CIENCIAS DE LA COMPUTACION', 14, '2007-05-20'),
(72, '1044', 'TITULADO', 'INGENIERO INFORMATICO', 10, '2009-04-08'),
(73, '1044', 'MAESTRIA', 'EN INGENIERIA DE SISTEMAS', 10, '2013-04-18'),
(74, '1044', 'DOCTORADO', 'EN CIENCIAS E INGENIERIA', 5, '2018-01-24'),
(75, '1045', 'BACHILLER', 'EN CIENCIAS DE LA COMPUTACION', 5, '1999-01-13'),
(76, '1045', 'TITULADO', 'INGENIERA INFORMATICA', 10, '2001-03-19'),
(77, '1045', 'MAESTRIA', 'EN INGENIERIA DE SISTEMAS', 14, '2005-03-08'),
(78, '1047', 'BACHILLER', 'EN CIENCIAS DE LA COMPUTACION', 14, '2012-10-30'),
(79, '1047', 'TITULADO', 'INGENIERO INFORMATICO', 14, '2014-12-07'),
(80, '1047', 'DOCTORADO', 'EN CIENCIAS E INGENIERIA', 10, '2023-06-28'),
(81, '1048', 'BACHILLER', 'EN MATEMATICAS', 5, '2002-05-03'),
(82, '1048', 'TITULADO', 'LICENCIADO EN MATEMATICAS', 10, '2004-05-28'),
(83, '1048', 'MAESTRIA', 'EN INGENIERIA DE SISTEMAS', 10, '2008-01-11'),
(84, '1050', 'BACHILLER', 'EN MATEMATICAS', 14, '2017-09-27'),
(85, '1050', 'TITULADO', 'LICENCIADO EN MATEMATICAS', 10, '2019-03-12'),
(86, '1050', 'MAESTRIA', 'EN INGENIERIA DE SISTEMAS', 10, '2023-10-19'),
(87, '1051', 'BACHILLER', 'EN CIENCIAS DE LA COMPUTACION', 10, '1986-10-26'),
(88, '1051', 'TITULADO', 'INGENIERO INFORMATICO', 5, '1988-05-15'),
(89, '1051', 'MAESTRIA', 'EN INGENIERIA DE SISTEMAS', 10, '1992-08-08'),
(90, '1052', 'BACHILLER', 'EN MATEMATICAS', 10, '2010-06-07'),
(91, '1052', 'TITULADO', 'LICENCIADA EN MATEMATICAS', 5, '2012-06-28'),
(92, '1052', 'MAESTRIA', 'EN INGENIERIA DE SISTEMAS', 10, '2016-06-02'),
(93, '1052', 'DOCTORADO', 'EN CIENCIAS E INGENIERIA', 10, '2021-11-12'),
(94, '1053', 'BACHILLER', 'EN MATEMATICAS', 5, '1997-06-18'),
(95, '1053', 'TITULADO', 'LICENCIADO EN MATEMATICAS', 5, '1999-08-21'),
(96, '1053', 'MAESTRIA', 'EN INGENIERIA DE SISTEMAS', 14, '2003-07-07'),
(97, '1053', 'DOCTORADO', 'EN CIENCIAS E INGENIERIA', 10, '2008-10-16');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `facultad`
--

CREATE TABLE `facultad` (
  `id_facultad` int(10) UNSIGNED NOT NULL,
  `nombre` varchar(160) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `facultad`
--

INSERT INTO `facultad` (`id_facultad`, `nombre`) VALUES
(1, 'FACULTAD DE CIENCIAS FISICAS Y MATEMATICAS'),
(2, 'FACULTAD DE EDUCACION Y CIENCIAS DE LA COMUNICACION');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `horario`
--

CREATE TABLE `horario` (
  `id_horario` bigint(20) UNSIGNED NOT NULL,
  `id_carga` bigint(20) UNSIGNED NOT NULL,
  `dia_semana` tinyint(3) UNSIGNED NOT NULL,
  `hora_inicio` time NOT NULL,
  `hora_fin` time NOT NULL,
  `id_aula` int(10) UNSIGNED DEFAULT NULL,
  `id_importacion` bigint(20) UNSIGNED DEFAULT NULL,
  `id_designacion_validador` bigint(20) UNSIGNED DEFAULT NULL
) ;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `importacion_horario`
--

CREATE TABLE `importacion_horario` (
  `id_importacion` bigint(20) UNSIGNED NOT NULL,
  `id_escuela` int(10) UNSIGNED NOT NULL,
  `nombre_archivo` varchar(255) NOT NULL,
  `extension_archivo` enum('XLS','XLSX','CSV') NOT NULL,
  `fecha_importacion` datetime NOT NULL DEFAULT current_timestamp(),
  `id_designacion_responsable` bigint(20) UNSIGNED DEFAULT NULL,
  `estado` enum('RECIBIDA','VALIDADA','PROCESADA','CON_ERRORES') NOT NULL DEFAULT 'RECIBIDA',
  `filas_total` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `filas_aceptadas` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `observaciones` text DEFAULT NULL
) ;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `institucion_educativa`
--

CREATE TABLE `institucion_educativa` (
  `id_institucion` int(10) UNSIGNED NOT NULL,
  `nombre_ficha` varchar(220) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `institucion_educativa`
--

INSERT INTO `institucion_educativa` (`id_institucion`, `nombre_ficha`) VALUES
(1, 'INSTITUTO POLITECNICO DE LVOV'),
(2, 'INSTITUTO SUPERIOR TECNOLOGICO JOSE PARDO'),
(3, 'UNIVERSIDAD ANTENOR ORREGO'),
(4, 'UNIVERSIDAD ANTENOR ORREGO DE TRUJILLO'),
(5, 'UNIVERSIDAD CESAR VALLEJO'),
(6, 'UNIVERSIDAD KAISERSLAUTERN'),
(7, 'UNIVERSIDAD NACIONAL AGRARIA DE LA SELVA'),
(22, 'UNIVERSIDAD NACIONAL AUTÓNOMA DE MEXICO'),
(8, 'UNIVERSIDAD NACIONAL DE EDUCACION ENRIQUE GUZMAN Y VALLE'),
(9, 'UNIVERSIDAD NACIONAL DE LA LIBERTAD - TRUJILLO'),
(10, 'UNIVERSIDAD NACIONAL DE TRUJILLO'),
(11, 'UNIVERSIDAD NACIONAL DEL SANTA'),
(12, 'UNIVERSIDAD NACIONAL FEDERICO VILLARREAL'),
(13, 'UNIVERSIDAD NACIONAL PEDRO RUIZ GALLO'),
(14, 'UNIVERSIDAD PRIVADA ANTENOR ORREGO'),
(15, 'UNIVERSIDAD PRIVADA ANTENOR ORREGO DE TRUJILLO'),
(16, 'UNIVERSIDAD PRIVADA CESAR VALLEJO'),
(17, 'UNIVERSIDAD PRIVADA TELESUP'),
(18, 'UNIVERSIDAD SAN PEDRO DE CHIMBOTE'),
(19, 'UNIVERSIDADE DE BRASILIA - BRASIL'),
(20, 'UNIVERSIDADE FEDERAL DE MINAS GERAIS - BRASIL'),
(21, 'UNIVERSIDADE FEDERAL FLUMINENSE (BRASIL)');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `jornada_dedicacion`
--

CREATE TABLE `jornada_dedicacion` (
  `codigo_jornada` varchar(10) NOT NULL,
  `codigo_regimen` char(2) NOT NULL,
  `horas_semanales` tinyint(3) UNSIGNED DEFAULT NULL,
  `descripcion` varchar(140) NOT NULL
) ;

--
-- Volcado de datos para la tabla `jornada_dedicacion`
--

INSERT INTO `jornada_dedicacion` (`codigo_jornada`, `codigo_regimen`, `horas_semanales`, `descripcion`) VALUES
('DE', 'DE', NULL, 'Dedicación exclusiva; horas no expresadas en la ficha'),
('TC32', 'TC', 32, 'Tiempo completo, 32 h (ficha contratados B1)'),
('TC40', 'TC', 40, 'Tiempo completo, 40 h (regla de negocio para nombrados)'),
('TP10', 'TP', 10, 'Tiempo parcial, 10 h'),
('TP16', 'TP', 16, 'Tiempo parcial, 16 h (ficha contratados B2)'),
('TP20', 'TP', 20, 'Tiempo parcial, 20 h (catálogo; sin casos en este lote)');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `nivel_formacion`
--

CREATE TABLE `nivel_formacion` (
  `codigo_nivel` varchar(12) NOT NULL,
  `nombre` varchar(90) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `nivel_formacion`
--

INSERT INTO `nivel_formacion` (`codigo_nivel`, `nombre`) VALUES
('BACHILLER', 'Bachiller'),
('DOCTORADO', 'Doctorado'),
('TECNICO', 'Estudios técnicos'),
('MAESTRIA', 'Maestría'),
('TITULADO', 'Título profesional');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `periodo_academico`
--

CREATE TABLE `periodo_academico` (
  `id_periodo` int(10) UNSIGNED NOT NULL,
  `anio` smallint(5) UNSIGNED NOT NULL,
  `ciclo` tinyint(3) UNSIGNED NOT NULL,
  `fecha_inicio` date NOT NULL,
  `fecha_fin` date NOT NULL
) ;

--
-- Volcado de datos para la tabla `periodo_academico`
--

INSERT INTO `periodo_academico` (`id_periodo`, `anio`, `ciclo`, `fecha_inicio`, `fecha_fin`) VALUES
(1, 2026, 2, '2026-08-24', '2026-12-19');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `regimen_dedicacion`
--

CREATE TABLE `regimen_dedicacion` (
  `codigo_regimen` char(2) NOT NULL,
  `nombre` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `regimen_dedicacion`
--

INSERT INTO `regimen_dedicacion` (`codigo_regimen`, `nombre`) VALUES
('DE', 'Dedicación Exclusiva'),
('TC', 'Tiempo Completo'),
('TP', 'Tiempo Parcial');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `regimen_pensionario`
--

CREATE TABLE `regimen_pensionario` (
  `codigo_pension` varchar(8) NOT NULL,
  `norma` varchar(30) NOT NULL,
  `nombre` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `regimen_pensionario`
--

INSERT INTO `regimen_pensionario` (`codigo_pension`, `norma`, `nombre`) VALUES
('AFP', 'D.L. 25897', 'Sistema Privado de Pensiones (AFP)'),
('SNP', 'D.L. 19990', 'Sistema Nacional de Pensiones');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `regla_minimo_lectivo`
--

CREATE TABLE `regla_minimo_lectivo` (
  `codigo_jornada` varchar(10) NOT NULL,
  `horas_minimas` decimal(4,1) DEFAULT NULL,
  `estado_regla` enum('REFERENCIAL','CONFIRMADA','PENDIENTE') NOT NULL DEFAULT 'PENDIENTE',
  `observaciones` varchar(300) DEFAULT NULL
) ;

--
-- Volcado de datos para la tabla `regla_minimo_lectivo`
--

INSERT INTO `regla_minimo_lectivo` (`codigo_jornada`, `horas_minimas`, `estado_regla`, `observaciones`) VALUES
('DE', NULL, 'PENDIENTE', 'Confirmar el minimo lectivo oficial de Dedicacion Exclusiva.'),
('TC32', NULL, 'PENDIENTE', 'Contratados B1 (32 h totales); falta regla de horas lectivas.'),
('TC40', 16.0, 'REFERENCIAL', 'Minimo de 16 h lectivas anotado en el diagrama; falta verificar aplicabilidad institucional.'),
('TP10', NULL, 'PENDIENTE', 'Docentes de 10 h totales: NO imponer minimo lectivo general de 16 h.'),
('TP16', NULL, 'PENDIENTE', 'Contratados B2 (16 h totales); no confundir con 16 h lectivas.'),
('TP20', NULL, 'PENDIENTE', 'Confirmar minimo lectivo segun normativa y contrato.');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `seccion`
--

CREATE TABLE `seccion` (
  `id_seccion` bigint(20) UNSIGNED NOT NULL,
  `codigo_asignatura` varchar(20) NOT NULL,
  `id_escuela` int(10) UNSIGNED NOT NULL,
  `id_periodo` int(10) UNSIGNED NOT NULL,
  `etiqueta` varchar(15) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `seccion`
--

INSERT INTO `seccion` (`id_seccion`, `codigo_asignatura`, `id_escuela`, `id_periodo`, `etiqueta`) VALUES
(1, '14070.', 1, 1, 'A');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `tipo_contrato`
--

CREATE TABLE `tipo_contrato` (
  `codigo_tipo_contrato` char(2) NOT NULL,
  `descripcion` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `tipo_contrato`
--

INSERT INTO `tipo_contrato` (`codigo_tipo_contrato`, `descripcion`) VALUES
('B1', 'Tipo B1'),
('B2', 'Tipo B2');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `usuario_sistema`
--

CREATE TABLE `usuario_sistema` (
  `id_usuario` int(10) UNSIGNED NOT NULL,
  `usuario` varchar(60) NOT NULL,
  `nombre` varchar(120) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `rol` enum('ADMIN') NOT NULL DEFAULT 'ADMIN',
  `creado_en` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `usuario_sistema`
--

-- Sin cuentas: la primera se crea en la pantalla de registro.

-- --------------------------------------------------------

--
-- Estructura Stand-in para la vista `vista_carga_docente`
-- (Véase abajo para la vista actual)
--
CREATE TABLE `vista_carga_docente` (
`codigo_docente` varchar(20)
,`docente` varchar(312)
,`anio` smallint(5) unsigned
,`ciclo` tinyint(3) unsigned
,`horas_lectivas_asignadas` decimal(26,1)
);

-- --------------------------------------------------------

--
-- Estructura Stand-in para la vista `vista_cargos_actuales`
-- (Véase abajo para la vista actual)
--
CREATE TABLE `vista_cargos_actuales` (
`id_designacion` bigint(20) unsigned
,`codigo_docente` varchar(20)
,`docente` varchar(312)
,`cargo` varchar(100)
,`unidad_academica` varchar(160)
,`fecha_inicio` date
,`fecha_fin` date
);

-- --------------------------------------------------------

--
-- Estructura Stand-in para la vista `vista_control_minimo_lectivo`
-- (Véase abajo para la vista actual)
--
CREATE TABLE `vista_control_minimo_lectivo` (
`id_periodo` int(10) unsigned
,`anio` smallint(5) unsigned
,`ciclo` tinyint(3) unsigned
,`codigo_docente` varchar(20)
,`docente` varchar(312)
,`codigo_jornada` varchar(10)
,`horas_jornada` tinyint(3) unsigned
,`minimo_lectivo` decimal(4,1)
,`estado_regla` enum('REFERENCIAL','CONFIRMADA','PENDIENTE')
,`asignaciones_aprobadas` bigint(21)
,`horas_lectivas_aprobadas` decimal(26,1)
,`validacion` varchar(22)
);

-- --------------------------------------------------------

--
-- Estructura Stand-in para la vista `vista_docentes_clasificados`
-- (Véase abajo para la vista actual)
--
CREATE TABLE `vista_docentes_clasificados` (
`codigo_docente` varchar(20)
,`docente` varchar(312)
,`dni` char(8)
,`edad_ficha` tinyint(3) unsigned
,`fecha_referencia_edad` date
,`correo_ficha` varchar(180)
,`condicion` varchar(60)
,`categoria_academica` varchar(50)
,`tipo_contrato` varchar(100)
,`regimen_dedicacion` varchar(100)
,`horas_semanales` tinyint(3) unsigned
,`norma_pensionaria` varchar(30)
,`regimen_pensionario` varchar(100)
,`departamento` varchar(160)
,`fecha_ingreso` date
);

-- --------------------------------------------------------

--
-- Estructura Stand-in para la vista `vista_estudios_docentes`
-- (Véase abajo para la vista actual)
--
CREATE TABLE `vista_estudios_docentes` (
`codigo_docente` varchar(20)
,`docente` varchar(312)
,`id_estudio` bigint(20) unsigned
,`nivel_formacion` varchar(90)
,`nombre_grado` varchar(450)
,`institucion` varchar(220)
,`fecha_obtencion` date
);

-- --------------------------------------------------------

--
-- Estructura Stand-in para la vista `vista_ficha_docente`
-- (Véase abajo para la vista actual)
--
CREATE TABLE `vista_ficha_docente` (
`id_codigo` varchar(20)
,`apellidos` varchar(191)
,`nombres` varchar(120)
,`categoria` varchar(50)
,`modalidad` varchar(100)
,`horas` tinyint(3) unsigned
,`facultad` varchar(160)
,`departamento` varchar(160)
,`dni` char(8)
,`condicion` varchar(60)
,`tipo_contrato` char(2)
,`codigo_jornada` varchar(10)
,`minimo_lectivo_referencial` decimal(4,1)
,`estado_regla_minimo` enum('REFERENCIAL','CONFIRMADA','PENDIENTE')
,`correo_ficha` varchar(180)
,`fecha_ingreso` date
,`codigo_pension` varchar(8)
,`edad_ficha` tinyint(3) unsigned
,`fecha_referencia_edad` date
);

-- --------------------------------------------------------

--
-- Estructura Stand-in para la vista `vista_horarios`
-- (Véase abajo para la vista actual)
--
CREATE TABLE `vista_horarios` (
`id_horario` bigint(20) unsigned
,`anio` smallint(5) unsigned
,`ciclo` tinyint(3) unsigned
,`escuela` varchar(160)
,`codigo_asignatura` varchar(20)
,`asignatura` varchar(160)
,`seccion` varchar(15)
,`codigo_docente` varchar(20)
,`docente` varchar(312)
,`tipo_actividad` enum('TEORIA','PRACTICA','LABORATORIO')
,`dia_semana` tinyint(3) unsigned
,`hora_inicio` time
,`hora_fin` time
,`aula` varchar(30)
);

--
-- Índices para tablas volcadas
--

--
-- Indices de la tabla `asignatura`
--
ALTER TABLE `asignatura`
  ADD PRIMARY KEY (`codigo_asignatura`),
  ADD KEY `fk_asignatura_departamento` (`id_departamento`);

--
-- Indices de la tabla `aula`
--
ALTER TABLE `aula`
  ADD PRIMARY KEY (`id_aula`),
  ADD UNIQUE KEY `codigo_aula` (`codigo_aula`);

--
-- Indices de la tabla `carga_horaria`
--
ALTER TABLE `carga_horaria`
  ADD PRIMARY KEY (`id_carga`),
  ADD UNIQUE KEY `uq_carga` (`codigo_docente`,`id_seccion`,`tipo_actividad`),
  ADD KEY `fk_carga_seccion` (`id_seccion`),
  ADD KEY `fk_carga_asignador` (`id_designacion_asignador`);

--
-- Indices de la tabla `cargo`
--
ALTER TABLE `cargo`
  ADD PRIMARY KEY (`id_cargo`),
  ADD UNIQUE KEY `nombre` (`nombre`);

--
-- Indices de la tabla `categoria_docente`
--
ALTER TABLE `categoria_docente`
  ADD PRIMARY KEY (`codigo_categoria`),
  ADD UNIQUE KEY `nombre` (`nombre`);

--
-- Indices de la tabla `condicion_docente`
--
ALTER TABLE `condicion_docente`
  ADD PRIMARY KEY (`codigo_condicion`),
  ADD UNIQUE KEY `nombre` (`nombre`);

--
-- Indices de la tabla `departamento`
--
ALTER TABLE `departamento`
  ADD PRIMARY KEY (`id_departamento`),
  ADD UNIQUE KEY `uq_departamento` (`id_facultad`,`nombre`);

--
-- Indices de la tabla `designacion_cargo`
--
ALTER TABLE `designacion_cargo`
  ADD PRIMARY KEY (`id_designacion`),
  ADD KEY `fk_designacion_cargo` (`id_cargo`),
  ADD KEY `fk_designacion_departamento` (`id_departamento`),
  ADD KEY `fk_designacion_escuela` (`id_escuela`),
  ADD KEY `idx_designacion_docente` (`codigo_docente`,`fecha_inicio`,`fecha_fin`);

--
-- Indices de la tabla `detalle_importacion_horario`
--
ALTER TABLE `detalle_importacion_horario`
  ADD PRIMARY KEY (`id_detalle`),
  ADD UNIQUE KEY `uq_fila_archivo` (`id_importacion`,`numero_fila`);

--
-- Indices de la tabla `docente`
--
ALTER TABLE `docente`
  ADD PRIMARY KEY (`codigo_docente`),
  ADD UNIQUE KEY `dni` (`dni`),
  ADD KEY `fk_docente_condicion` (`codigo_condicion`),
  ADD KEY `fk_docente_tipo_contrato` (`codigo_tipo_contrato`),
  ADD KEY `fk_docente_pension` (`codigo_pension`),
  ADD KEY `idx_docente_departamento` (`id_departamento`),
  ADD KEY `idx_docente_categoria` (`codigo_categoria`),
  ADD KEY `idx_docente_jornada` (`codigo_jornada`),
  ADD KEY `idx_docente_activo` (`activo`,`id_departamento`);

--
-- Indices de la tabla `escuela`
--
ALTER TABLE `escuela`
  ADD PRIMARY KEY (`id_escuela`),
  ADD UNIQUE KEY `uq_escuela` (`id_facultad`,`nombre`);

--
-- Indices de la tabla `estudio_docente`
--
ALTER TABLE `estudio_docente`
  ADD PRIMARY KEY (`id_estudio`),
  ADD KEY `fk_estudio_nivel` (`codigo_nivel`),
  ADD KEY `idx_estudio_docente_nivel` (`codigo_docente`,`codigo_nivel`),
  ADD KEY `idx_estudio_institucion` (`id_institucion`);

--
-- Indices de la tabla `facultad`
--
ALTER TABLE `facultad`
  ADD PRIMARY KEY (`id_facultad`),
  ADD UNIQUE KEY `nombre` (`nombre`);

--
-- Indices de la tabla `horario`
--
ALTER TABLE `horario`
  ADD PRIMARY KEY (`id_horario`),
  ADD UNIQUE KEY `uq_horario_duplicado` (`id_carga`,`dia_semana`,`hora_inicio`,`hora_fin`),
  ADD KEY `fk_horario_importacion` (`id_importacion`),
  ADD KEY `fk_horario_validador` (`id_designacion_validador`),
  ADD KEY `idx_horario_espacio` (`id_aula`,`dia_semana`,`hora_inicio`,`hora_fin`);

--
-- Indices de la tabla `importacion_horario`
--
ALTER TABLE `importacion_horario`
  ADD PRIMARY KEY (`id_importacion`),
  ADD KEY `fk_importacion_escuela` (`id_escuela`),
  ADD KEY `fk_importacion_responsable` (`id_designacion_responsable`);

--
-- Indices de la tabla `institucion_educativa`
--
ALTER TABLE `institucion_educativa`
  ADD PRIMARY KEY (`id_institucion`),
  ADD UNIQUE KEY `nombre_ficha` (`nombre_ficha`);

--
-- Indices de la tabla `jornada_dedicacion`
--
ALTER TABLE `jornada_dedicacion`
  ADD PRIMARY KEY (`codigo_jornada`),
  ADD KEY `fk_jornada_regimen` (`codigo_regimen`);

--
-- Indices de la tabla `nivel_formacion`
--
ALTER TABLE `nivel_formacion`
  ADD PRIMARY KEY (`codigo_nivel`),
  ADD UNIQUE KEY `nombre` (`nombre`);

--
-- Indices de la tabla `periodo_academico`
--
ALTER TABLE `periodo_academico`
  ADD PRIMARY KEY (`id_periodo`),
  ADD UNIQUE KEY `uq_periodo` (`anio`,`ciclo`);

--
-- Indices de la tabla `regimen_dedicacion`
--
ALTER TABLE `regimen_dedicacion`
  ADD PRIMARY KEY (`codigo_regimen`),
  ADD UNIQUE KEY `nombre` (`nombre`);

--
-- Indices de la tabla `regimen_pensionario`
--
ALTER TABLE `regimen_pensionario`
  ADD PRIMARY KEY (`codigo_pension`);

--
-- Indices de la tabla `regla_minimo_lectivo`
--
ALTER TABLE `regla_minimo_lectivo`
  ADD PRIMARY KEY (`codigo_jornada`);

--
-- Indices de la tabla `seccion`
--
ALTER TABLE `seccion`
  ADD PRIMARY KEY (`id_seccion`),
  ADD UNIQUE KEY `uq_seccion` (`codigo_asignatura`,`id_escuela`,`id_periodo`,`etiqueta`),
  ADD KEY `fk_seccion_escuela` (`id_escuela`),
  ADD KEY `fk_seccion_periodo` (`id_periodo`);

--
-- Indices de la tabla `tipo_contrato`
--
ALTER TABLE `tipo_contrato`
  ADD PRIMARY KEY (`codigo_tipo_contrato`);

--
-- Indices de la tabla `usuario_sistema`
--
ALTER TABLE `usuario_sistema`
  ADD PRIMARY KEY (`id_usuario`),
  ADD UNIQUE KEY `usuario` (`usuario`);

--
-- AUTO_INCREMENT de las tablas volcadas
--

--
-- AUTO_INCREMENT de la tabla `aula`
--
ALTER TABLE `aula`
  MODIFY `id_aula` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `carga_horaria`
--
ALTER TABLE `carga_horaria`
  MODIFY `id_carga` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `designacion_cargo`
--
ALTER TABLE `designacion_cargo`
  MODIFY `id_designacion` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `detalle_importacion_horario`
--
ALTER TABLE `detalle_importacion_horario`
  MODIFY `id_detalle` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `escuela`
--
ALTER TABLE `escuela`
  MODIFY `id_escuela` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT de la tabla `estudio_docente`
--
ALTER TABLE `estudio_docente`
  MODIFY `id_estudio` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=98;

--
-- AUTO_INCREMENT de la tabla `horario`
--
ALTER TABLE `horario`
  MODIFY `id_horario` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `importacion_horario`
--
ALTER TABLE `importacion_horario`
  MODIFY `id_importacion` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `institucion_educativa`
--
ALTER TABLE `institucion_educativa`
  MODIFY `id_institucion` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=23;

--
-- AUTO_INCREMENT de la tabla `periodo_academico`
--
ALTER TABLE `periodo_academico`
  MODIFY `id_periodo` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `seccion`
--
ALTER TABLE `seccion`
  MODIFY `id_seccion` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT de la tabla `usuario_sistema`
--
ALTER TABLE `usuario_sistema`
  MODIFY `id_usuario` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

-- --------------------------------------------------------

--
-- Estructura para la vista `vista_carga_docente`
--
DROP TABLE IF EXISTS `vista_carga_docente`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `vista_carga_docente`  AS SELECT `d`.`codigo_docente` AS `codigo_docente`, concat_ws(' ',`d`.`nombres`,`d`.`apellido_paterno`,`d`.`apellido_materno`) AS `docente`, `p`.`anio` AS `anio`, `p`.`ciclo` AS `ciclo`, sum(`ch`.`horas_semanales`) AS `horas_lectivas_asignadas` FROM (((`carga_horaria` `ch` join `docente` `d` on(`d`.`codigo_docente` = `ch`.`codigo_docente`)) join `seccion` `sec` on(`sec`.`id_seccion` = `ch`.`id_seccion`)) join `periodo_academico` `p` on(`p`.`id_periodo` = `sec`.`id_periodo`)) WHERE `ch`.`estado` <> 'ANULADA' GROUP BY `d`.`codigo_docente`, `d`.`nombres`, `d`.`apellido_paterno`, `d`.`apellido_materno`, `p`.`anio`, `p`.`ciclo` ;

-- --------------------------------------------------------

--
-- Estructura para la vista `vista_cargos_actuales`
--
DROP TABLE IF EXISTS `vista_cargos_actuales`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `vista_cargos_actuales`  AS SELECT `dc`.`id_designacion` AS `id_designacion`, `dc`.`codigo_docente` AS `codigo_docente`, concat_ws(' ',`d`.`nombres`,`d`.`apellido_paterno`,`d`.`apellido_materno`) AS `docente`, `c`.`nombre` AS `cargo`, coalesce(`dep`.`nombre`,`esc`.`nombre`) AS `unidad_academica`, `dc`.`fecha_inicio` AS `fecha_inicio`, `dc`.`fecha_fin` AS `fecha_fin` FROM ((((`designacion_cargo` `dc` join `docente` `d` on(`d`.`codigo_docente` = `dc`.`codigo_docente`)) join `cargo` `c` on(`c`.`id_cargo` = `dc`.`id_cargo`)) left join `departamento` `dep` on(`dep`.`id_departamento` = `dc`.`id_departamento`)) left join `escuela` `esc` on(`esc`.`id_escuela` = `dc`.`id_escuela`)) WHERE `dc`.`fecha_inicio` <= curdate() AND (`dc`.`fecha_fin` is null OR `dc`.`fecha_fin` >= curdate()) ;

-- --------------------------------------------------------

--
-- Estructura para la vista `vista_control_minimo_lectivo`
--
DROP TABLE IF EXISTS `vista_control_minimo_lectivo`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `vista_control_minimo_lectivo`  AS SELECT `p`.`id_periodo` AS `id_periodo`, `p`.`anio` AS `anio`, `p`.`ciclo` AS `ciclo`, `d`.`codigo_docente` AS `codigo_docente`, concat_ws(' ',`d`.`nombres`,`d`.`apellido_paterno`,`d`.`apellido_materno`) AS `docente`, `j`.`codigo_jornada` AS `codigo_jornada`, `j`.`horas_semanales` AS `horas_jornada`, `reg`.`horas_minimas` AS `minimo_lectivo`, `reg`.`estado_regla` AS `estado_regla`, count(`ch`.`id_carga`) AS `asignaciones_aprobadas`, coalesce(sum(`ch`.`horas_semanales`),0.0) AS `horas_lectivas_aprobadas`, CASE WHEN count(`ch`.`id_carga`) = 0 THEN 'SIN_CARGA_APROBADA' WHEN `reg`.`horas_minimas` is null THEN 'SIN_MINIMO_DEFINIDO' WHEN sum(`ch`.`horas_semanales`) >= `reg`.`horas_minimas` THEN 'ALCANZA_MINIMO' WHEN `reg`.`estado_regla` = 'CONFIRMADA' THEN 'BAJO_MINIMO_CONFIRMADO' ELSE 'BAJO_REFERENCIA' END AS `validacion` FROM (((((`docente` `d` join `periodo_academico` `p`) join `jornada_dedicacion` `j` on(`j`.`codigo_jornada` = `d`.`codigo_jornada`)) left join `regla_minimo_lectivo` `reg` on(`reg`.`codigo_jornada` = `d`.`codigo_jornada`)) left join `seccion` `s` on(`s`.`id_periodo` = `p`.`id_periodo`)) left join `carga_horaria` `ch` on(`ch`.`id_seccion` = `s`.`id_seccion` and `ch`.`codigo_docente` = `d`.`codigo_docente` and `ch`.`estado` = 'APROBADA')) GROUP BY `p`.`id_periodo`, `p`.`anio`, `p`.`ciclo`, `d`.`codigo_docente`, `d`.`nombres`, `d`.`apellido_paterno`, `d`.`apellido_materno`, `j`.`codigo_jornada`, `j`.`horas_semanales`, `reg`.`horas_minimas`, `reg`.`estado_regla` ;

-- --------------------------------------------------------

--
-- Estructura para la vista `vista_docentes_clasificados`
--
DROP TABLE IF EXISTS `vista_docentes_clasificados`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `vista_docentes_clasificados`  AS SELECT `d`.`codigo_docente` AS `codigo_docente`, concat_ws(' ',`d`.`nombres`,`d`.`apellido_paterno`,`d`.`apellido_materno`) AS `docente`, `d`.`dni` AS `dni`, `d`.`edad_ficha` AS `edad_ficha`, `d`.`fecha_referencia_edad` AS `fecha_referencia_edad`, `d`.`correo_ficha` AS `correo_ficha`, `c`.`nombre` AS `condicion`, `cat`.`nombre` AS `categoria_academica`, `tc`.`descripcion` AS `tipo_contrato`, `r`.`nombre` AS `regimen_dedicacion`, `j`.`horas_semanales` AS `horas_semanales`, `rp`.`norma` AS `norma_pensionaria`, `rp`.`nombre` AS `regimen_pensionario`, `dep`.`nombre` AS `departamento`, `d`.`fecha_ingreso` AS `fecha_ingreso` FROM (((((((`docente` `d` join `condicion_docente` `c` on(`c`.`codigo_condicion` = `d`.`codigo_condicion`)) left join `categoria_docente` `cat` on(`cat`.`codigo_categoria` = `d`.`codigo_categoria`)) left join `tipo_contrato` `tc` on(`tc`.`codigo_tipo_contrato` = `d`.`codigo_tipo_contrato`)) join `jornada_dedicacion` `j` on(`j`.`codigo_jornada` = `d`.`codigo_jornada`)) join `regimen_dedicacion` `r` on(`r`.`codigo_regimen` = `j`.`codigo_regimen`)) join `regimen_pensionario` `rp` on(`rp`.`codigo_pension` = `d`.`codigo_pension`)) join `departamento` `dep` on(`dep`.`id_departamento` = `d`.`id_departamento`)) ;

-- --------------------------------------------------------

--
-- Estructura para la vista `vista_estudios_docentes`
--
DROP TABLE IF EXISTS `vista_estudios_docentes`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `vista_estudios_docentes`  AS SELECT `d`.`codigo_docente` AS `codigo_docente`, concat_ws(' ',`d`.`nombres`,`d`.`apellido_paterno`,`d`.`apellido_materno`) AS `docente`, `e`.`id_estudio` AS `id_estudio`, `n`.`nombre` AS `nivel_formacion`, `e`.`nombre_grado` AS `nombre_grado`, `i`.`nombre_ficha` AS `institucion`, `e`.`fecha_obtencion` AS `fecha_obtencion` FROM (((`estudio_docente` `e` join `docente` `d` on(`d`.`codigo_docente` = `e`.`codigo_docente`)) join `nivel_formacion` `n` on(`n`.`codigo_nivel` = `e`.`codigo_nivel`)) join `institucion_educativa` `i` on(`i`.`id_institucion` = `e`.`id_institucion`)) ;

-- --------------------------------------------------------

--
-- Estructura para la vista `vista_ficha_docente`
--
DROP TABLE IF EXISTS `vista_ficha_docente`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `vista_ficha_docente`  AS SELECT `d`.`codigo_docente` AS `id_codigo`, trim(concat_ws(' ',`d`.`apellido_paterno`,`d`.`apellido_materno`)) AS `apellidos`, `d`.`nombres` AS `nombres`, coalesce(`cat`.`nombre`,concat('Contratado ',`tc`.`codigo_tipo_contrato`)) AS `categoria`, `r`.`nombre` AS `modalidad`, `j`.`horas_semanales` AS `horas`, `f`.`nombre` AS `facultad`, `dep`.`nombre` AS `departamento`, `d`.`dni` AS `dni`, `cond`.`nombre` AS `condicion`, `tc`.`codigo_tipo_contrato` AS `tipo_contrato`, `d`.`codigo_jornada` AS `codigo_jornada`, `reg`.`horas_minimas` AS `minimo_lectivo_referencial`, `reg`.`estado_regla` AS `estado_regla_minimo`, `d`.`correo_ficha` AS `correo_ficha`, `d`.`fecha_ingreso` AS `fecha_ingreso`, `d`.`codigo_pension` AS `codigo_pension`, `d`.`edad_ficha` AS `edad_ficha`, `d`.`fecha_referencia_edad` AS `fecha_referencia_edad` FROM ((((((((`docente` `d` join `condicion_docente` `cond` on(`cond`.`codigo_condicion` = `d`.`codigo_condicion`)) left join `categoria_docente` `cat` on(`cat`.`codigo_categoria` = `d`.`codigo_categoria`)) left join `tipo_contrato` `tc` on(`tc`.`codigo_tipo_contrato` = `d`.`codigo_tipo_contrato`)) join `jornada_dedicacion` `j` on(`j`.`codigo_jornada` = `d`.`codigo_jornada`)) join `regimen_dedicacion` `r` on(`r`.`codigo_regimen` = `j`.`codigo_regimen`)) join `departamento` `dep` on(`dep`.`id_departamento` = `d`.`id_departamento`)) join `facultad` `f` on(`f`.`id_facultad` = `dep`.`id_facultad`)) left join `regla_minimo_lectivo` `reg` on(`reg`.`codigo_jornada` = `d`.`codigo_jornada`)) ;

-- --------------------------------------------------------

--
-- Estructura para la vista `vista_horarios`
--
DROP TABLE IF EXISTS `vista_horarios`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `vista_horarios`  AS SELECT `h`.`id_horario` AS `id_horario`, `p`.`anio` AS `anio`, `p`.`ciclo` AS `ciclo`, `esc`.`nombre` AS `escuela`, `a`.`codigo_asignatura` AS `codigo_asignatura`, `a`.`nombre` AS `asignatura`, `sec`.`etiqueta` AS `seccion`, `d`.`codigo_docente` AS `codigo_docente`, concat_ws(' ',`d`.`nombres`,`d`.`apellido_paterno`,`d`.`apellido_materno`) AS `docente`, `ch`.`tipo_actividad` AS `tipo_actividad`, `h`.`dia_semana` AS `dia_semana`, `h`.`hora_inicio` AS `hora_inicio`, `h`.`hora_fin` AS `hora_fin`, `au`.`codigo_aula` AS `aula` FROM (((((((`horario` `h` join `carga_horaria` `ch` on(`ch`.`id_carga` = `h`.`id_carga`)) join `docente` `d` on(`d`.`codigo_docente` = `ch`.`codigo_docente`)) join `seccion` `sec` on(`sec`.`id_seccion` = `ch`.`id_seccion`)) join `asignatura` `a` on(`a`.`codigo_asignatura` = `sec`.`codigo_asignatura`)) join `escuela` `esc` on(`esc`.`id_escuela` = `sec`.`id_escuela`)) join `periodo_academico` `p` on(`p`.`id_periodo` = `sec`.`id_periodo`)) left join `aula` `au` on(`au`.`id_aula` = `h`.`id_aula`)) ;

--
-- Restricciones para tablas volcadas
--

--
-- Filtros para la tabla `asignatura`
--
ALTER TABLE `asignatura`
  ADD CONSTRAINT `fk_asignatura_departamento` FOREIGN KEY (`id_departamento`) REFERENCES `departamento` (`id_departamento`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Filtros para la tabla `carga_horaria`
--
ALTER TABLE `carga_horaria`
  ADD CONSTRAINT `fk_carga_asignador` FOREIGN KEY (`id_designacion_asignador`) REFERENCES `designacion_cargo` (`id_designacion`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_carga_docente` FOREIGN KEY (`codigo_docente`) REFERENCES `docente` (`codigo_docente`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_carga_seccion` FOREIGN KEY (`id_seccion`) REFERENCES `seccion` (`id_seccion`) ON UPDATE CASCADE;

--
-- Filtros para la tabla `departamento`
--
ALTER TABLE `departamento`
  ADD CONSTRAINT `fk_departamento_facultad` FOREIGN KEY (`id_facultad`) REFERENCES `facultad` (`id_facultad`) ON UPDATE CASCADE;

--
-- Filtros para la tabla `designacion_cargo`
--
ALTER TABLE `designacion_cargo`
  ADD CONSTRAINT `fk_designacion_cargo` FOREIGN KEY (`id_cargo`) REFERENCES `cargo` (`id_cargo`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_designacion_departamento` FOREIGN KEY (`id_departamento`) REFERENCES `departamento` (`id_departamento`),
  ADD CONSTRAINT `fk_designacion_docente` FOREIGN KEY (`codigo_docente`) REFERENCES `docente` (`codigo_docente`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_designacion_escuela` FOREIGN KEY (`id_escuela`) REFERENCES `escuela` (`id_escuela`);

--
-- Filtros para la tabla `detalle_importacion_horario`
--
ALTER TABLE `detalle_importacion_horario`
  ADD CONSTRAINT `fk_detalle_importacion` FOREIGN KEY (`id_importacion`) REFERENCES `importacion_horario` (`id_importacion`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Filtros para la tabla `docente`
--
ALTER TABLE `docente`
  ADD CONSTRAINT `fk_docente_categoria` FOREIGN KEY (`codigo_categoria`) REFERENCES `categoria_docente` (`codigo_categoria`),
  ADD CONSTRAINT `fk_docente_condicion` FOREIGN KEY (`codigo_condicion`) REFERENCES `condicion_docente` (`codigo_condicion`),
  ADD CONSTRAINT `fk_docente_departamento` FOREIGN KEY (`id_departamento`) REFERENCES `departamento` (`id_departamento`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_docente_jornada` FOREIGN KEY (`codigo_jornada`) REFERENCES `jornada_dedicacion` (`codigo_jornada`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_docente_pension` FOREIGN KEY (`codigo_pension`) REFERENCES `regimen_pensionario` (`codigo_pension`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_docente_tipo_contrato` FOREIGN KEY (`codigo_tipo_contrato`) REFERENCES `tipo_contrato` (`codigo_tipo_contrato`);

--
-- Filtros para la tabla `escuela`
--
ALTER TABLE `escuela`
  ADD CONSTRAINT `fk_escuela_facultad` FOREIGN KEY (`id_facultad`) REFERENCES `facultad` (`id_facultad`) ON UPDATE CASCADE;

--
-- Filtros para la tabla `estudio_docente`
--
ALTER TABLE `estudio_docente`
  ADD CONSTRAINT `fk_estudio_docente` FOREIGN KEY (`codigo_docente`) REFERENCES `docente` (`codigo_docente`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_estudio_institucion` FOREIGN KEY (`id_institucion`) REFERENCES `institucion_educativa` (`id_institucion`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_estudio_nivel` FOREIGN KEY (`codigo_nivel`) REFERENCES `nivel_formacion` (`codigo_nivel`) ON UPDATE CASCADE;

--
-- Filtros para la tabla `horario`
--
ALTER TABLE `horario`
  ADD CONSTRAINT `fk_horario_aula` FOREIGN KEY (`id_aula`) REFERENCES `aula` (`id_aula`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_horario_carga` FOREIGN KEY (`id_carga`) REFERENCES `carga_horaria` (`id_carga`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_horario_importacion` FOREIGN KEY (`id_importacion`) REFERENCES `importacion_horario` (`id_importacion`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_horario_validador` FOREIGN KEY (`id_designacion_validador`) REFERENCES `designacion_cargo` (`id_designacion`) ON UPDATE CASCADE;

--
-- Filtros para la tabla `importacion_horario`
--
ALTER TABLE `importacion_horario`
  ADD CONSTRAINT `fk_importacion_escuela` FOREIGN KEY (`id_escuela`) REFERENCES `escuela` (`id_escuela`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_importacion_responsable` FOREIGN KEY (`id_designacion_responsable`) REFERENCES `designacion_cargo` (`id_designacion`) ON UPDATE CASCADE;

--
-- Filtros para la tabla `jornada_dedicacion`
--
ALTER TABLE `jornada_dedicacion`
  ADD CONSTRAINT `fk_jornada_regimen` FOREIGN KEY (`codigo_regimen`) REFERENCES `regimen_dedicacion` (`codigo_regimen`);

--
-- Filtros para la tabla `regla_minimo_lectivo`
--
ALTER TABLE `regla_minimo_lectivo`
  ADD CONSTRAINT `fk_regla_minimo_jornada` FOREIGN KEY (`codigo_jornada`) REFERENCES `jornada_dedicacion` (`codigo_jornada`) ON UPDATE CASCADE;

--
-- Filtros para la tabla `seccion`
--
ALTER TABLE `seccion`
  ADD CONSTRAINT `fk_seccion_asignatura` FOREIGN KEY (`codigo_asignatura`) REFERENCES `asignatura` (`codigo_asignatura`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_seccion_escuela` FOREIGN KEY (`id_escuela`) REFERENCES `escuela` (`id_escuela`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_seccion_periodo` FOREIGN KEY (`id_periodo`) REFERENCES `periodo_academico` (`id_periodo`) ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;


-- DATOS NUEVOS MALLA Y DOCENTES. Se recomienda importar este volcado en una base VACIA.
-- ACTUALIZACION NO DESTRUCTIVA DE SISTEMA DE CARGA HORARIA UNT v3
-- Base: sistema_carga_horaria_unt_v3.sql. Fuente de docentes: Texto pegado(3).txt.
-- Fuente de cursos: imagen de malla de la Escuela Profesional de Informática.
-- SOLO ejecutar despues de haber importado la v3 en phpMyAdmin.
-- AVISO: generar respaldo antes de ejecutar. ALTER TABLE y CREATE VIEW hacen COMMIT implicito.
-- 60 asignaturas (59 nuevas y 1 preexistente), 24 docentes nuevos (53 total).
-- Los codigos TMP-XX-YY son INTERNOS TEMPORALES; no son codigos oficiales UNT.
-- No se inventan DNI, fechas de ingreso, fechas de referencia de edad, pension ni condicion.
USE `sistema_carga_horaria_unt_v4`;
SET NAMES utf8mb4;

-- 1. MariaDB 10.11: no eliminar y crear claves foraneas con el mismo nombre
--    en un unico ALTER TABLE (errno 121). Separar en tres sentencias.
--    No se elimina ninguna fila ni se modifican las referencias finales.
-- 1a. Retirar solo las cuatro restricciones afectadas.
ALTER TABLE `docente`
  DROP FOREIGN KEY `fk_docente_condicion`,
  DROP FOREIGN KEY `fk_docente_jornada`,
  DROP FOREIGN KEY `fk_docente_pension`,
  DROP FOREIGN KEY `fk_docente_departamento`;

-- 1b. Permitir campos desconocidos (NULL) en fichas docentes parciales.
ALTER TABLE `docente`
  MODIFY `fecha_referencia_edad` date NULL DEFAULT NULL,
  MODIFY `fecha_ingreso` date NULL DEFAULT NULL,
  MODIFY `codigo_condicion` char(3) NULL DEFAULT NULL,
  MODIFY `codigo_jornada` varchar(10) NULL DEFAULT NULL,
  MODIFY `codigo_pension` varchar(8) NULL DEFAULT NULL,
  MODIFY `id_departamento` int(10) UNSIGNED NULL DEFAULT NULL;

-- 1c. Restaurar todas las claves foraneas y reglas ON UPDATE originales.
ALTER TABLE `docente`
  ADD CONSTRAINT `fk_docente_condicion` FOREIGN KEY (`codigo_condicion`) REFERENCES `condicion_docente` (`codigo_condicion`),
  ADD CONSTRAINT `fk_docente_jornada` FOREIGN KEY (`codigo_jornada`) REFERENCES `jornada_dedicacion` (`codigo_jornada`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_docente_pension` FOREIGN KEY (`codigo_pension`) REFERENCES `regimen_pensionario` (`codigo_pension`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_docente_departamento` FOREIGN KEY (`id_departamento`) REFERENCES `departamento` (`id_departamento`) ON UPDATE CASCADE;

-- 2. Almacenar los datos de origen del listado docente para posterior verificacion.
CREATE TABLE IF NOT EXISTS `docente_fuente_importacion` (
  `codigo_docente` varchar(20) NOT NULL,
  `departamento_origen` varchar(10) DEFAULT NULL,
  `categoria_origen` varchar(40) DEFAULT NULL,
  `modalidad_origen` varchar(10) DEFAULT NULL,
  `horas_origen` smallint UNSIGNED DEFAULT NULL,
  `fuente` varchar(100) NOT NULL DEFAULT 'Listado docente proporcionado',
  PRIMARY KEY (`codigo_docente`),
  CONSTRAINT `fk_docente_fuente` FOREIGN KEY (`codigo_docente`) REFERENCES `docente` (`codigo_docente`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Cargar temporalmente los 53 docentes del listado (sin borrar ni sobreescribir los 29 existentes).
DROP TEMPORARY TABLE IF EXISTS `tmp_docentes_v3_completar`;
CREATE TEMPORARY TABLE `tmp_docentes_v3_completar` (
  `codigo_docente` varchar(20) NOT NULL PRIMARY KEY,
  `apellidos_origen` varchar(220) NOT NULL,
  `nombre_formato` varchar(120) NOT NULL,
  `paterno_formato` varchar(90) NOT NULL,
  `materno_formato` varchar(100) NOT NULL,
  `nombres_origen` varchar(120) NOT NULL,
  `departamento_origen` varchar(10) DEFAULT NULL,
  `categoria_origen` varchar(40) DEFAULT NULL,
  `modalidad_origen` varchar(10) DEFAULT NULL,
  `horas_origen` smallint UNSIGNED DEFAULT NULL,
  `dni` char(8) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
INSERT INTO `tmp_docentes_v3_completar` (`codigo_docente`,`apellidos_origen`,`nombre_formato`,`paterno_formato`,`materno_formato`,`nombres_origen`,`departamento_origen`,`categoria_origen`,`modalidad_origen`,`horas_origen`,`dni`) VALUES
  ('1001', 'AGUIRRE PAREDES', 'Bruno Rodrigo', 'Aguirre', 'Paredes', 'BRUNO RODRIGO', 'MAT', 'Asociado', 'TC', 0, '00001001'),
  ('1002', 'ACOSTA SALINAS', 'Rodrigo Pablo', 'Acosta', 'Salinas', 'RODRIGO PABLO', 'INF', 'Principal', 'TC', 0, '00001002'),
  ('1003', 'CARDENAS HERRERA', 'Marcela Gabriela', 'Cárdenas', 'Herrera', 'MARCELA GABRIELA', 'INF', NULL, 'TP', 0, '00001003'),
  ('1004', 'MONTOYA GALINDO', 'Julia Paula', 'Montoya', 'Galindo', 'JULIA PAULA', 'INF', NULL, 'TC', 0, '00001004'),
  ('1005', 'CORTEZ IBANEZ', 'Joaquín Marcos', 'Cortez', 'Ibáñez', 'JOAQUIN MARCOS', 'FIS', 'Asociado', 'TC', 0, '00001005'),
  ('1006', 'SALAZAR PONCE', 'Rodrigo Alberto', 'Salazar', 'Ponce', 'RODRIGO ALBERTO', 'INF', NULL, 'TC', 0, '00001006'),
  ('1007', 'HERRERA IBANEZ', 'Gabriela Daniela', 'Herrera', 'Ibáñez', 'GABRIELA DANIELA', 'MAT', 'Principal', 'TC', 0, '00001007'),
  ('1008', 'ACOSTA FIGUEROA', 'Lucía Daniela', 'Acosta', 'Figueroa', 'LUCIA DANIELA', 'INF', 'Principal', 'TC', 0, '00001008'),
  ('1009', 'SALINAS CACERES', 'Olivia Lucía', 'Salinas', 'Cáceres', 'OLIVIA LUCIA', 'INF', 'Auxiliar', 'TC', 0, '00001009'),
  ('1010', 'TELLO BUSTAMANTE', 'Irene Elena', 'Tello', 'Bustamante', 'IRENE ELENA', 'FIS', 'Principal', 'TC', 0, '00001010'),
  ('1011', 'SALAZAR BUSTAMANTE', 'Elena Andrea', 'Salazar', 'Bustamante', 'ELENA ANDREA', 'MAT', NULL, 'TC', 0, '00001011'),
  ('1012', 'FUENTES MONTOYA', 'Rodrigo Leonardo', 'Fuentes', 'Montoya', 'RODRIGO LEONARDO', 'FIS', NULL, 'TP', 0, '00001012'),
  ('1013', 'CORTEZ CAMPOS', 'Adrián Gonzalo', 'Cortez', 'Campos', 'ADRIAN GONZALO', 'INF', 'Asociado', 'TC', 0, '00001013'),
  ('1014', 'ESPINOZA CORTEZ', 'Julia Natalia', 'Espinoza', 'Cortez', 'JULIA NATALIA', 'INF', 'Auxiliar', 'DE', 0, '00001014'),
  ('1015', 'HERRERA BUSTAMANTE', 'Paula Gabriela', 'Herrera', 'Bustamante', 'PAULA GABRIELA', NULL, 'Asociado', 'TC', 0, '00001015'),
  ('1016', 'SALINAS UGARTE', 'Camila Clara', 'Salinas', 'Ugarte', 'CAMILA CLARA', 'INF', 'Asociado', 'TP', 0, '00001016'),
  ('1017', 'REATEGUI PONCE', 'Camila Teresa', 'Reátegui', 'Ponce', 'CAMILA TERESA', 'INF', 'Principal', 'TP', 0, '00001017'),
  ('1018', 'SALINAS VALENCIA', 'Fabián Iván', 'Salinas', 'Valencia', 'FABIAN IVAN', 'MAT', 'Asociado', 'TP', 0, '00001018'),
  ('1019', 'PAREDES TAPIA', 'Camila Julia', 'Paredes', 'Tapia', 'CAMILA JULIA', 'INF', 'Principal', 'DE', 0, '00001019'),
  ('1020', 'VEGA GALINDO', 'Alberto Joaquín', 'Vega', 'Galindo', 'ALBERTO JOAQUIN', 'FIS', NULL, 'TC', 0, '00001020'),
  ('1021', 'GALINDO NAVARRETE', 'Julia Clara', 'Galindo', 'Navarrete', 'JULIA CLARA', 'MAT', 'Auxiliar', 'DE', 0, '00001021'),
  ('1022', 'PAREDES SALINAS', 'Sara Marcela', 'Paredes', 'Salinas', 'SARA MARCELA', 'INF', NULL, 'TC', 0, '00001022'),
  ('1023', 'QUIROGA VEGA', 'Julia Gabriela', 'Quiroga', 'Vega', 'JULIA GABRIELA', 'INF', 'Principal', 'DE', 0, '00001023'),
  ('1024', 'TAPIA CARRILLO', 'Paula Andrea', 'Tapia', 'Carrillo', 'PAULA ANDREA', 'INF', 'Asociado', 'DE', 0, '00001024'),
  ('1025', 'CARRILLO SALAZAR', 'Daniel Marcos', 'Carrillo', 'Salazar', 'DANIEL MARCOS', 'INF', 'Auxiliar', 'DE', 0, '00001025'),
  ('1026', 'SALAZAR UGARTE', 'Irene Daniela', 'Salazar', 'Ugarte', 'IRENE DANIELA', 'FIS', 'Principal', 'TC', 0, '00001026'),
  ('1027', 'QUIROGA IBANEZ', 'Martín Joaquín', 'Quiroga', 'Ibáñez', 'MARTIN JOAQUIN', 'MAT', NULL, 'TP', 0, '00001027'),
  ('1028', 'VALENCIA AGUIRRE', 'Paula Lucía', 'Valencia', 'Aguirre', 'PAULA LUCIA', 'INF', 'Asociado', 'TC', 0, '00001028'),
  ('1029', 'CORTEZ PONCE', 'Eduardo Nicolás', 'Cortez', 'Ponce', 'EDUARDO NICOLAS', 'INF', NULL, 'TC', 0, '00001029'),
  ('1030', 'PAREDES FUENTES', 'Eduardo Joaquín', 'Paredes', 'Fuentes', 'EDUARDO JOAQUIN', NULL, NULL, 'TP', 0, '00001030'),
  ('1031', 'ORTEGA ZAMORA', 'Nicolás Pablo', 'Ortega', 'Zamora', 'NICOLAS PABLO', 'INF', NULL, 'TP', 0, '00001031'),
  ('1032', 'FARFAN SALINAS', 'Nicolás Andrés', 'Farfán', 'Salinas', 'NICOLAS ANDRES', 'INF', 'Asociado', 'TC', 0, '00001032'),
  ('1033', 'ACOSTA PALACIOS', 'Teresa Natalia', 'Acosta', 'Palacios', 'TERESA NATALIA', 'MAT', NULL, 'TC', 0, '00001033'),
  ('1034', 'RAMIREZ SALINAS', 'Clara Laura', 'Ramírez', 'Salinas', 'CLARA LAURA', 'INF', 'Auxiliar', 'TC', 0, '00001034'),
  ('1035', 'VALENCIA PALACIOS', 'Martín Leonardo', 'Valencia', 'Palacios', 'MARTIN LEONARDO', 'MAT', NULL, 'TP', 0, '00001035'),
  ('1036', 'MEDINA FARFAN', 'Andrea Elena', 'Medina', 'Farfán', 'ANDREA ELENA', 'MAT', 'Asociado', 'TC', 0, '00001036'),
  ('1037', 'LANDA TELLO', 'Fabián Bruno', 'Landa', 'Tello', 'FABIAN BRUNO', 'MAT', 'Asociado', 'DE', 0, '00001037'),
  ('1038', 'LANDA ORTEGA', 'Iván Andrés', 'Landa', 'Ortega', 'IVAN ANDRES', 'INF', 'Asociado', 'DE', 0, '00001038'),
  ('1039', 'IBANEZ MALDONADO', 'Joaquín Nicolás', 'Ibáñez', 'Maldonado', 'JOAQUIN NICOLAS', 'INF', 'Asociado', 'TC', 0, '00001039'),
  ('1040', 'LANDA SOLIS', 'Olivia Gabriela', 'Landa', 'Solís', 'OLIVIA GABRIELA', 'INF', 'Auxiliar', 'DE', 0, '00001040'),
  ('1041', 'CACERES RAMIREZ', 'Hugo Andrés', 'Cáceres', 'Ramírez', 'HUGO ANDRES', 'FIS', 'Principal', 'DE', 0, '00001041'),
  ('1042', 'FIGUEROA VALENCIA', 'Iván Gonzalo', 'Figueroa', 'Valencia', 'IVAN GONZALO', 'FIS', 'Principal', 'TC', 0, '00001042'),
  ('1043', 'SOLIS SALAZAR', 'Eduardo Gonzalo', 'Solís', 'Salazar', 'EDUARDO GONZALO', 'INF', 'Auxiliar', 'TC', 0, '00001043'),
  ('1044', 'QUIROGA PAREDES', 'Andrés Gonzalo', 'Quiroga', 'Paredes', 'ANDRES GONZALO', 'INF', 'Asociado', 'TP', 0, '00001044'),
  ('1045', 'NUNEZ HERRERA', 'Daniela Julia', 'Núñez', 'Herrera', 'DANIELA JULIA', 'INF', 'Auxiliar', 'TC', 0, '00001045'),
  ('1046', 'PALACIOS ACOSTA', 'Iván Diego', 'Palacios', 'Acosta', 'IVAN DIEGO', NULL, 'Auxiliar', 'TC', 0, '00001046'),
  ('1047', 'VEGA ACOSTA', 'Fabián Eduardo', 'Vega', 'Acosta', 'FABIAN EDUARDO', 'INF', NULL, 'TP', 0, '00001047'),
  ('1048', 'SOLIS RAMIREZ', 'Andrés Iván', 'Solís', 'Ramírez', 'ANDRES IVAN', NULL, NULL, 'TC', 0, '00001048'),
  ('1049', 'TAPIA PAREDES', 'Eduardo Felipe', 'Tapia', 'Paredes', 'EDUARDO FELIPE', NULL, 'Asociado', 'DE', 0, '00001049'),
  ('1050', 'CORTEZ MALDONADO', 'Hugo Gonzalo', 'Cortez', 'Maldonado', 'HUGO GONZALO', 'INF', NULL, 'TP', 0, '00001050'),
  ('1051', 'LANDA PONCE', 'Leonardo Fabián', 'Landa', 'Ponce', 'LEONARDO FABIAN', 'INF', 'Principal', 'TC', 0, '00001051'),
  ('1052', 'RAMIREZ ESPINOZA', 'Gabriela Natalia', 'Ramírez', 'Espinoza', 'GABRIELA NATALIA', 'INF', NULL, 'TC', 0, '00001052'),
  ('1053', 'PONCE VILLEGAS', 'Pablo Daniel', 'Ponce', 'Villegas', 'PABLO DANIEL', 'INF', 'Principal', 'TP', 0, '00001053');

-- Los docentes preexistentes permanecen intactos. Solo crear los registros realmente nuevos.
-- Se mantiene desconocido id_departamento cuando la sigla es NULL o EST (no existe EST en el catalogo v3).
-- TC y TP sin numero de horas especifico no equivalen necesariamente a TC40 ni TP20.
INSERT INTO `docente`
(`codigo_docente`, `nombres`, `apellido_paterno`, `apellido_materno`, `dni`,
 `edad_ficha`, `fecha_referencia_edad`, `correo_ficha`, `fecha_ingreso`,
 `codigo_condicion`, `codigo_categoria`, `codigo_tipo_contrato`,
 `codigo_jornada`, `codigo_pension`, `id_departamento`, `activo`)
SELECT t.codigo_docente,
       t.nombre_formato, t.paterno_formato, t.materno_formato,
       t.dni, NULL, NULL, NULL, NULL, NULL,
       CASE t.categoria_origen WHEN 'Principal' THEN 'PRI' WHEN 'Asociado' THEN 'ASO' WHEN 'Auxiliar' THEN 'AUX' ELSE NULL END,
       NULL,
       CASE t.modalidad_origen WHEN 'DE' THEN 'DE' ELSE NULL END,
       NULL,
       CASE t.departamento_origen WHEN 'INF' THEN 1 WHEN 'MAT' THEN 2 WHEN 'FIS' THEN 3 ELSE NULL END,
       1
FROM `tmp_docentes_v3_completar` AS t
WHERE NOT EXISTS (SELECT 1 FROM `docente` AS d WHERE d.codigo_docente=t.codigo_docente);

-- Registrar los 53 codigos fuente; no modificar atributos consolidados de la v3.
INSERT INTO `docente_fuente_importacion`
 (`codigo_docente`,`departamento_origen`,`categoria_origen`,`modalidad_origen`,`horas_origen`)
SELECT codigo_docente, departamento_origen, categoria_origen, modalidad_origen, horas_origen
FROM `tmp_docentes_v3_completar`
ON DUPLICATE KEY UPDATE
 `departamento_origen`=VALUES(`departamento_origen`),
 `categoria_origen`=VALUES(`categoria_origen`),
 `modalidad_origen`=VALUES(`modalidad_origen`),
 `horas_origen`=VALUES(`horas_origen`);
DROP TEMPORARY TABLE `tmp_docentes_v3_completar`;

-- 4. Tabla independiente de plan de estudios: NO confundir ciclo de malla (1-10) con periodo_academico.ciclo (1-2).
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

-- Insertar 59 asignaturas nuevas, respetando el codigo existente 14070. de Ingenieria de Software II.
INSERT IGNORE INTO `asignatura` (`codigo_asignatura`, `nombre`, `id_departamento`) VALUES
  ('TMP-01-01', 'Desarrollo personal', NULL),
  ('TMP-01-02', 'Lectura crítica y redacción de textos académicos', NULL),
  ('TMP-01-03', 'Física general', NULL),
  ('TMP-01-04', 'Algoritmos y programación', NULL),
  ('TMP-01-05', 'Desarrollo del pensamiento lógico matemático', NULL),
  ('TMP-01-06', 'Introducción al análisis matemático', NULL),
  ('TMP-01-07', 'Taller de liderazgo y trabajo en equipo', NULL),
  ('TMP-02-01', 'Ética, convivencia humana y ciudadanía', NULL),
  ('TMP-02-02', 'Sociedad, cultura y ecología', NULL),
  ('TMP-02-03', 'Cultura investigativa y pensamiento crítico', NULL),
  ('TMP-02-04', 'Estructura de datos', NULL),
  ('TMP-02-05', 'Estadística general', NULL),
  ('TMP-02-06', 'Análisis matemático', NULL),
  ('TMP-02-07', 'Taller de manejo de TIC', NULL),
  ('TMP-03-01', 'Geometría analítica', NULL),
  ('TMP-03-02', 'Paradigmas de lenguajes de programación', NULL),
  ('TMP-03-03', 'Estrategias algorítmicas', NULL),
  ('TMP-03-04', 'Matemática discreta', NULL),
  ('TMP-03-05', 'Física para ciencia de la computación', NULL),
  ('TMP-03-06', 'Análisis numérico', NULL),
  ('TMP-04-01', 'Computación gráfica', NULL),
  ('TMP-04-02', 'Organización de archivos', NULL),
  ('TMP-04-03', 'Algoritmos y complejidad', NULL),
  ('TMP-04-04', 'Lenguajes formales y autómatas', NULL),
  ('TMP-04-05', 'Electrónica para computación', NULL),
  ('TMP-04-06', 'Innovación y emprendimiento', NULL),
  ('TMP-05-01', 'Base de datos I', NULL),
  ('TMP-05-02', 'Ingeniería de software I', NULL),
  ('TMP-05-03', 'Inteligencia artificial I', NULL),
  ('TMP-05-04', 'Compiladores', NULL),
  ('TMP-05-05', 'Técnicas digitales para computación', NULL),
  ('TMP-05-06', 'Metodología de la investigación científica', NULL),
  ('TMP-06-01', 'Computación gráfica avanzada', NULL),
  ('TMP-06-02', 'Base de datos II', NULL),
  ('TMP-06-04', 'Inteligencia artificial II', NULL),
  ('TMP-06-05', 'Comunicación de datos', NULL),
  ('TMP-06-06', 'Arquitectura y organización de computadoras', NULL),
  ('TMP-07-01', 'Base de datos avanzada', NULL),
  ('TMP-07-02', 'Desarrollo de software', NULL),
  ('TMP-07-03', 'Percepción y visión por computadora', NULL),
  ('TMP-07-04', 'Redes de computadoras I', NULL),
  ('TMP-07-05', 'Sistemas operativos I', NULL),
  ('TMP-07-06', 'Gestión de proyectos informáticos', NULL),
  ('TMP-08-01', 'Robótica', NULL),
  ('TMP-08-02', 'Redes de computadoras II', NULL),
  ('TMP-08-03', 'Sistemas operativos II', NULL),
  ('TMP-08-04', 'Prácticas pre-profesionales', NULL),
  ('TMP-09-01', 'Interacción humano computador', NULL),
  ('TMP-09-02', 'Tópicos en base de datos', NULL),
  ('TMP-09-03', 'Tópicos en ingeniería de software', NULL),
  ('TMP-09-04', 'Ingeniería de software avanzada', NULL),
  ('TMP-09-05', 'Seguridad informática', NULL),
  ('TMP-09-06', 'Proyecto de tesis', NULL),
  ('TMP-10-01', 'Tópicos en tecnologías inmersivas', NULL),
  ('TMP-10-02', 'Sistemas de información', NULL),
  ('TMP-10-03', 'Ética para profesionales en informática', NULL),
  ('TMP-10-04', 'Proyecto de competencia', NULL),
  ('TMP-10-05', 'Proyecto integrador', NULL),
  ('TMP-10-06', 'Tesis', NULL);

-- Registrar los 60 cursos, su ciclo, horas T/P/L y creditos exactamente como aparecen en la malla.
INSERT INTO `malla_curricular` (`id_escuela`,`codigo_asignatura`,`ciclo_malla`,`orden_ciclo`,`horas_teoria`,`horas_practica`,`horas_laboratorio`,`creditos`) VALUES
  (1, 'TMP-01-01', 1, 1, 2, 2, 0, 3),
  (1, 'TMP-01-02', 1, 2, 2, 2, 0, 3),
  (1, 'TMP-01-03', 1, 3, 2, 2, 2, 4),
  (1, 'TMP-01-04', 1, 4, 2, 2, 2, 4),
  (1, 'TMP-01-05', 1, 5, 2, 2, 0, 3),
  (1, 'TMP-01-06', 1, 6, 2, 2, 2, 4),
  (1, 'TMP-01-07', 1, 7, 0, 2, 0, 1),
  (1, 'TMP-02-01', 2, 1, 2, 2, 0, 3),
  (1, 'TMP-02-02', 2, 2, 2, 2, 0, 3),
  (1, 'TMP-02-03', 2, 3, 2, 2, 0, 3),
  (1, 'TMP-02-04', 2, 4, 2, 2, 2, 4),
  (1, 'TMP-02-05', 2, 5, 2, 2, 2, 4),
  (1, 'TMP-02-06', 2, 6, 2, 2, 2, 4),
  (1, 'TMP-02-07', 2, 7, 0, 2, 0, 1),
  (1, 'TMP-03-01', 3, 1, 2, 2, 2, 4),
  (1, 'TMP-03-02', 3, 2, 2, 2, 2, 4),
  (1, 'TMP-03-03', 3, 3, 2, 2, 2, 4),
  (1, 'TMP-03-04', 3, 4, 2, 2, 2, 4),
  (1, 'TMP-03-05', 3, 5, 2, 0, 2, 3),
  (1, 'TMP-03-06', 3, 6, 2, 0, 2, 3),
  (1, 'TMP-04-01', 4, 1, 2, 2, 2, 4),
  (1, 'TMP-04-02', 4, 2, 2, 0, 2, 3),
  (1, 'TMP-04-03', 4, 3, 2, 2, 2, 4),
  (1, 'TMP-04-04', 4, 4, 2, 2, 2, 4),
  (1, 'TMP-04-05', 4, 5, 2, 2, 2, 4),
  (1, 'TMP-04-06', 4, 6, 2, 2, 0, 3),
  (1, 'TMP-05-01', 5, 1, 2, 2, 2, 4),
  (1, 'TMP-05-02', 5, 2, 2, 2, 2, 4),
  (1, 'TMP-05-03', 5, 3, 2, 2, 2, 4),
  (1, 'TMP-05-04', 5, 4, 2, 2, 2, 4),
  (1, 'TMP-05-05', 5, 5, 2, 2, 2, 4),
  (1, 'TMP-05-06', 5, 6, 2, 0, 0, 2),
  (1, 'TMP-06-01', 6, 1, 2, 2, 2, 4),
  (1, 'TMP-06-02', 6, 2, 2, 2, 2, 4),
  (1, '14070.', 6, 3, 2, 2, 2, 4),
  (1, 'TMP-06-04', 6, 4, 0, 2, 2, 2),
  (1, 'TMP-06-05', 6, 5, 2, 2, 2, 4),
  (1, 'TMP-06-06', 6, 6, 2, 2, 2, 4),
  (1, 'TMP-07-01', 7, 1, 2, 2, 2, 4),
  (1, 'TMP-07-02', 7, 2, 2, 2, 2, 4),
  (1, 'TMP-07-03', 7, 3, 2, 2, 2, 4),
  (1, 'TMP-07-04', 7, 4, 2, 2, 2, 4),
  (1, 'TMP-07-05', 7, 5, 2, 2, 2, 4),
  (1, 'TMP-07-06', 7, 6, 0, 2, 2, 2),
  (1, 'TMP-08-01', 8, 1, 2, 2, 2, 4),
  (1, 'TMP-08-02', 8, 2, 2, 2, 2, 4),
  (1, 'TMP-08-03', 8, 3, 2, 2, 2, 4),
  (1, 'TMP-08-04', 8, 4, 1, 9, 9, 10),
  (1, 'TMP-09-01', 9, 1, 2, 2, 2, 4),
  (1, 'TMP-09-02', 9, 2, 2, 2, 2, 4),
  (1, 'TMP-09-03', 9, 3, 2, 2, 2, 4),
  (1, 'TMP-09-04', 9, 4, 2, 2, 2, 4),
  (1, 'TMP-09-05', 9, 5, 2, 2, 2, 4),
  (1, 'TMP-09-06', 9, 6, 1, 2, 0, 2),
  (1, 'TMP-10-01', 10, 1, 2, 2, 2, 4),
  (1, 'TMP-10-02', 10, 2, 2, 0, 2, 3),
  (1, 'TMP-10-03', 10, 3, 2, 2, 0, 3),
  (1, 'TMP-10-04', 10, 4, 0, 2, 2, 2),
  (1, 'TMP-10-05', 10, 5, 2, 4, 0, 4),
  (1, 'TMP-10-06', 10, 6, 0, 2, 0, 1)
ON DUPLICATE KEY UPDATE
 `ciclo_malla`=VALUES(`ciclo_malla`),
 `orden_ciclo`=VALUES(`orden_ciclo`),
 `horas_teoria`=VALUES(`horas_teoria`),
 `horas_practica`=VALUES(`horas_practica`),
 `horas_laboratorio`=VALUES(`horas_laboratorio`),
 `creditos`=VALUES(`creditos`);

-- 5. Dos vistas de ficha docente: LEFT JOIN permite mostrar registros nuevos con campos no verificados.
CREATE OR REPLACE VIEW `vista_docentes_clasificados` AS
SELECT `d`.`codigo_docente` AS `codigo_docente`, concat_ws(' ',`d`.`nombres`,`d`.`apellido_paterno`,`d`.`apellido_materno`) AS `docente`, `d`.`dni` AS `dni`, `d`.`edad_ficha` AS `edad_ficha`, `d`.`fecha_referencia_edad` AS `fecha_referencia_edad`, `d`.`correo_ficha` AS `correo_ficha`, `c`.`nombre` AS `condicion`, `cat`.`nombre` AS `categoria_academica`, `tc`.`descripcion` AS `tipo_contrato`, COALESCE(`r`.`nombre`, CASE `df`.`modalidad_origen` WHEN 'TC' THEN 'Tiempo completo (horas por verificar)' WHEN 'TP' THEN 'Tiempo parcial (horas por verificar)' WHEN 'DE' THEN 'Dedicación exclusiva' ELSE NULL END) AS `regimen_dedicacion`, `j`.`horas_semanales` AS `horas_semanales`, `rp`.`norma` AS `norma_pensionaria`, `rp`.`nombre` AS `regimen_pensionario`, `dep`.`nombre` AS `departamento`, `d`.`fecha_ingreso` AS `fecha_ingreso`
FROM `docente` `d`
LEFT JOIN `condicion_docente` `c` ON `c`.`codigo_condicion`=`d`.`codigo_condicion`
LEFT JOIN `categoria_docente` `cat` ON `cat`.`codigo_categoria`=`d`.`codigo_categoria`
LEFT JOIN `tipo_contrato` `tc` ON `tc`.`codigo_tipo_contrato`=`d`.`codigo_tipo_contrato`
LEFT JOIN `jornada_dedicacion` `j` ON `j`.`codigo_jornada`=`d`.`codigo_jornada`
LEFT JOIN `regimen_dedicacion` `r` ON `r`.`codigo_regimen`=`j`.`codigo_regimen`
LEFT JOIN `regimen_pensionario` `rp` ON `rp`.`codigo_pension`=`d`.`codigo_pension`
LEFT JOIN `departamento` `dep` ON `dep`.`id_departamento`=`d`.`id_departamento`
LEFT JOIN `docente_fuente_importacion` `df` ON `df`.`codigo_docente`=`d`.`codigo_docente`;

CREATE OR REPLACE VIEW `vista_ficha_docente` AS
SELECT `d`.`codigo_docente` AS `id_codigo`, trim(concat_ws(' ',`d`.`apellido_paterno`,`d`.`apellido_materno`)) AS `apellidos`, `d`.`nombres` AS `nombres`, coalesce(`cat`.`nombre`,concat('Contratado ',`tc`.`codigo_tipo_contrato`)) AS `categoria`, COALESCE(`r`.`nombre`, CASE `df`.`modalidad_origen` WHEN 'TC' THEN 'Tiempo completo (horas por verificar)' WHEN 'TP' THEN 'Tiempo parcial (horas por verificar)' WHEN 'DE' THEN 'Dedicación exclusiva' ELSE NULL END) AS `modalidad`, `j`.`horas_semanales` AS `horas`, `f`.`nombre` AS `facultad`, `dep`.`nombre` AS `departamento`, `d`.`dni` AS `dni`, `cond`.`nombre` AS `condicion`, `tc`.`codigo_tipo_contrato` AS `tipo_contrato`, `d`.`codigo_jornada` AS `codigo_jornada`, `reg`.`horas_minimas` AS `minimo_lectivo_referencial`, `reg`.`estado_regla` AS `estado_regla_minimo`, `d`.`correo_ficha` AS `correo_ficha`, `d`.`fecha_ingreso` AS `fecha_ingreso`, `d`.`codigo_pension` AS `codigo_pension`, `d`.`edad_ficha` AS `edad_ficha`, `d`.`fecha_referencia_edad` AS `fecha_referencia_edad`
FROM `docente` `d`
LEFT JOIN `condicion_docente` `cond` ON `cond`.`codigo_condicion`=`d`.`codigo_condicion`
LEFT JOIN `categoria_docente` `cat` ON `cat`.`codigo_categoria`=`d`.`codigo_categoria`
LEFT JOIN `tipo_contrato` `tc` ON `tc`.`codigo_tipo_contrato`=`d`.`codigo_tipo_contrato`
LEFT JOIN `jornada_dedicacion` `j` ON `j`.`codigo_jornada`=`d`.`codigo_jornada`
LEFT JOIN `regimen_dedicacion` `r` ON `r`.`codigo_regimen`=`j`.`codigo_regimen`
LEFT JOIN `departamento` `dep` ON `dep`.`id_departamento`=`d`.`id_departamento`
LEFT JOIN `facultad` `f` ON `f`.`id_facultad`=`dep`.`id_facultad`
LEFT JOIN `regla_minimo_lectivo` `reg` ON `reg`.`codigo_jornada`=`d`.`codigo_jornada`
LEFT JOIN `docente_fuente_importacion` `df` ON `df`.`codigo_docente`=`d`.`codigo_docente`;

-- 6. Validacion: recuento de docentes, asignaturas y totales por ciclo.
SELECT (SELECT COUNT(*) FROM `docente`) AS total_docentes,
       (SELECT COUNT(*) FROM `asignatura`) AS total_asignaturas,
       (SELECT COUNT(*) FROM `malla_curricular` WHERE id_escuela=1) AS cursos_en_malla,
       (SELECT COUNT(*) FROM `docente` WHERE `fecha_ingreso` IS NULL OR `codigo_pension` IS NULL OR `codigo_condicion` IS NULL OR `codigo_jornada` IS NULL OR `id_departamento` IS NULL) AS docentes_pendientes_validar;
SELECT ciclo_malla, COUNT(*) AS cursos, SUM(horas_teoria) AS T, SUM(horas_practica) AS P,
       SUM(horas_laboratorio) AS L, SUM(creditos) AS creditos
FROM `malla_curricular` WHERE id_escuela=1 GROUP BY ciclo_malla ORDER BY ciclo_malla;

-- Recordatorio: matricula/carga_horaria/hora_dia no se crean porque la malla NO asigna docente a asignatura.


-- =====================================================================
-- SISTEMA DE CARGA HORARIA UNT - MIGRACION v5 (MANEJO DE HORARIOS)
-- Ejecutar DESPUES de importar sistema_carga_horaria_unt_v4_CORREGIDA.sql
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
