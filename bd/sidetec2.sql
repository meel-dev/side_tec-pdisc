-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Servidor: 127.0.0.1
-- Tiempo de generación: 16-10-2024 a las 03:11:07
-- Versión del servidor: 10.4.32-MariaDB
-- Versión de PHP: 8.0.30

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de datos: `sidetec2`
--

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `alumno`
--

CREATE TABLE `alumno` (
  `dni` int(11) DEFAULT NULL,
  `idCurso` int(11) DEFAULT NULL,
  `baja` int(11) DEFAULT NULL,
  `obsBaja` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_spanish2_ci;

--
-- Volcado de datos para la tabla `alumno`
--

INSERT INTO `alumno` (`dni`, `idCurso`, `baja`, `obsBaja`) VALUES
(47017573, 1, 0, NULL),
(94995181, 1, 0, NULL),
(44565666, 1, 0, NULL),
(33111222, 2, NULL, NULL),
(44666555, 2, 0, NULL);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `asistencias`
--

CREATE TABLE `asistencias` (
  `dni` int(11) DEFAULT NULL,
  `idCurso` int(11) DEFAULT NULL,
  `tipoAsistencia` varchar(1) DEFAULT NULL,
  `fechaAsistencia` date DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_spanish2_ci;

--
-- Volcado de datos para la tabla `asistencias`
--

INSERT INTO `asistencias` (`dni`, `idCurso`, `tipoAsistencia`, `fechaAsistencia`) VALUES
(44666555, 2, 'P', '2023-11-22'),
(44666555, 23, 'F', '2024-10-27'),
(44666555, 1, 'P', '2024-10-09'),
(47017573, 1, 'P', '2024-10-09'),
(94777888, 1, 'P', '2024-10-09'),
(94995181, 1, 'P', '2024-10-09'),
(44565666, 1, 'P', '2024-10-09'),
(44666555, 1, 'P', '2024-10-09'),
(47017573, 1, 'T', '2024-10-09'),
(94777888, 1, 'P', '2024-10-09'),
(94995181, 1, 'P', '2024-10-09'),
(44565666, 1, 'P', '2024-10-09'),
(44666555, 1, 'P', '2024-10-08'),
(47017573, 1, 'T', '2024-10-08'),
(94777888, 1, 'F', '2024-10-08'),
(94995181, 1, 'J', '2024-10-08'),
(44565666, 1, 'P', '2024-10-08'),
(44666555, 2, 'J', '2024-10-30'),
(47017573, 2, 'J', '2024-10-30'),
(94777888, 2, 'J', '2024-10-30'),
(94995181, 2, 'J', '2024-10-30'),
(44565666, 2, 'J', '2024-10-30'),
(44666555, 5, 'T', '2024-10-09'),
(47017573, 5, 'P', '2024-10-09'),
(94777888, 5, 'P', '2024-10-09'),
(94995181, 5, 'P', '2024-10-09'),
(44565666, 5, 'P', '2024-10-09'),
(44666555, 2, 'F', '2024-10-31'),
(47017573, 2, 'F', '2024-10-31'),
(94777888, 2, 'F', '2024-10-31'),
(94995181, 2, 'F', '2024-10-31'),
(44565666, 2, 'F', '2024-10-31'),
(44666555, 2, 'J', '2024-10-01'),
(47017573, 2, 'J', '2024-10-01'),
(94777888, 2, 'J', '2024-10-01'),
(94995181, 2, 'J', '2024-10-01'),
(44565666, 2, 'J', '2024-10-01');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `curso`
--

CREATE TABLE `curso` (
  `id` int(11) NOT NULL,
  `anio` int(11) DEFAULT NULL,
  `division` int(11) DEFAULT NULL,
  `orientacion` varchar(20) DEFAULT NULL,
  `turno` varchar(20) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_spanish2_ci;

--
-- Volcado de datos para la tabla `curso`
--

INSERT INTO `curso` (`id`, `anio`, `division`, `orientacion`, `turno`) VALUES
(1, 1, 1, 'Basico', 'Mañana'),
(2, 1, 2, 'Basico', 'Mañana'),
(3, 1, 3, 'Basico', 'Mañana'),
(4, 1, 4, 'Basico', 'Tarde'),
(5, 1, 5, 'Basico', 'Tarde'),
(6, 2, 1, 'Basico', 'Mañana'),
(7, 2, 2, 'Basico', 'Mañana'),
(8, 2, 3, 'Basico', 'Tarde'),
(9, 2, 4, 'Basico', 'Tarde'),
(10, 3, 1, 'Basico', 'Mañana'),
(11, 3, 2, 'Basico', 'Mañana'),
(12, 3, 3, 'Basico', 'Tarde'),
(13, 3, 4, 'Basico', 'Tarde'),
(14, 4, 1, 'Informática', 'Mañana y Tarde'),
(15, 4, 2, 'Informática', 'Tarde y Vespertino'),
(16, 4, 1, 'Construcción', 'Mañana y Tarde'),
(17, 4, 2, 'Construcción', 'Tarde y Vespertino'),
(18, 5, 1, 'Informática', 'Mañana y Tarde'),
(19, 5, 1, 'Construcción', 'Mañana y Tarde'),
(20, 6, 1, 'Informática', 'Mañana y Vespertino'),
(21, 6, 1, 'Construcción', 'Mañana y Vespertino'),
(22, 7, 1, 'Informática', 'Tarde y Vespertino'),
(23, 7, 1, 'Construcción', 'Tarde y Vespertino');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `cursomateria`
--

CREATE TABLE `cursomateria` (
  `idMateria` int(11) DEFAULT NULL,
  `idCurso` int(11) DEFAULT NULL,
  `modulos` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_spanish2_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `infocontacto`
--

CREATE TABLE `infocontacto` (
  `dni` int(11) DEFAULT NULL,
  `numTelefono` varchar(10) DEFAULT NULL,
  `numCelular` varchar(10) DEFAULT NULL,
  `correo` varchar(50) DEFAULT NULL,
  `correoProfesional` varchar(50) DEFAULT NULL,
  `baja` int(11) DEFAULT NULL,
  `obsBaja` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_spanish2_ci;

--
-- Volcado de datos para la tabla `infocontacto`
--

INSERT INTO `infocontacto` (`dni`, `numTelefono`, `numCelular`, `correo`, `correoProfesional`, `baja`, `obsBaja`) VALUES
(11222333, NULL, NULL, NULL, NULL, 0, NULL),
(11333222, NULL, NULL, NULL, NULL, 0, NULL),
(22111333, NULL, NULL, NULL, NULL, 0, NULL),
(22333111, NULL, NULL, NULL, NULL, 0, NULL),
(33111222, NULL, NULL, NULL, NULL, 0, NULL),
(33222111, NULL, NULL, NULL, NULL, 0, NULL),
(44555666, NULL, NULL, NULL, NULL, 0, NULL),
(44565666, NULL, NULL, NULL, NULL, 0, NULL),
(44666555, NULL, NULL, NULL, NULL, 0, NULL),
(47017573, NULL, '113005871', 'lostsenpaiixd@gmail.com', 'gonzalezbordonjoaquin@gmail.com', 0, NULL),
(94777888, NULL, NULL, NULL, NULL, 0, NULL),
(94995181, NULL, NULL, NULL, NULL, 0, NULL);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `infodomicilio`
--

CREATE TABLE `infodomicilio` (
  `dni` int(11) DEFAULT NULL,
  `calle` varchar(50) DEFAULT NULL,
  `altura` varchar(50) DEFAULT NULL,
  `piso` varchar(40) DEFAULT NULL,
  `municipio` varchar(50) DEFAULT NULL,
  `baja` int(11) DEFAULT NULL,
  `obsBaja` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_spanish2_ci;

--
-- Volcado de datos para la tabla `infodomicilio`
--

INSERT INTO `infodomicilio` (`dni`, `calle`, `altura`, `piso`, `municipio`, `baja`, `obsBaja`) VALUES
(11222333, NULL, NULL, NULL, NULL, 0, NULL),
(11333222, NULL, NULL, NULL, NULL, 0, NULL),
(22111333, NULL, NULL, NULL, NULL, 0, NULL),
(22333111, NULL, NULL, NULL, NULL, 0, NULL),
(33111222, NULL, NULL, NULL, NULL, 0, NULL),
(33222111, NULL, NULL, NULL, NULL, 0, NULL),
(44555666, NULL, NULL, NULL, NULL, 0, NULL),
(44565666, NULL, NULL, NULL, NULL, 0, NULL),
(44666555, NULL, NULL, NULL, NULL, 0, NULL),
(47017573, NULL, NULL, NULL, NULL, 0, NULL),
(94777888, NULL, NULL, NULL, NULL, 0, NULL),
(94995181, NULL, NULL, NULL, NULL, 0, NULL);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `libromatriz`
--

CREATE TABLE `libromatriz` (
  `idMateria` int(11) DEFAULT NULL,
  `dni` int(11) DEFAULT NULL,
  `fecha` date DEFAULT NULL,
  `calificacion` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_spanish2_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `materia`
--

CREATE TABLE `materia` (
  `id` int(11) NOT NULL,
  `nombre` varchar(40) DEFAULT NULL,
  `anio` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_spanish2_ci;

--
-- Volcado de datos para la tabla `materia`
--

INSERT INTO `materia` (`id`, `nombre`, `anio`) VALUES
(12, 'ingles', 2024),
(123, 'matematicas', 2024);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `notas`
--

CREATE TABLE `notas` (
  `dni` int(11) DEFAULT NULL,
  `idMateria` int(11) DEFAULT NULL,
  `calificacion` float DEFAULT NULL,
  `fechaCalificacion` date DEFAULT NULL,
  `tipoCalificacion` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_spanish2_ci;

--
-- Volcado de datos para la tabla `notas`
--

INSERT INTO `notas` (`dni`, `idMateria`, `calificacion`, `fechaCalificacion`, `tipoCalificacion`) VALUES
(44565666, 123, 1, '2024-10-01', 6),
(44565666, 123, 9, '2024-10-02', 2),
(44565666, 123, 9, '2024-10-02', 6),
(44565666, 12, 9, '2024-10-02', 6),
(44565666, 12, 5, '2020-10-14', 2),
(44565666, 12, 9, '2004-12-31', 1),
(44565666, 12, 3, '2028-10-11', 3),
(44565666, 12, 6, '2028-10-12', 4),
(44565666, 12, 6, '2024-10-15', 2),
(44565666, 123, 5, '1592-10-03', 1),
(44565666, 123, 5, '1492-10-03', 4);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `perfil`
--

CREATE TABLE `perfil` (
  `dni` int(11) DEFAULT NULL,
  `cargos` varchar(40) NOT NULL COMMENT '1 PARA INVITADO;\r\n2 PARA PADRES;\r\n3 PARA ALUMNOS;\r\n4 PARA PRECEPTORES;\r\n5 PARA PROFESORES;\r\n6 PARA DIRECTIVOS(SECRETARIA);\r\n7 PARA ADMINISTRADORES (DIRE Y VICE);\r\nCUANDO SE CARGAN PERSONAS, AUTOMATICAMENTE SE LES CREA UN PERFIL CON CARGO DE INVITADO Y SE DEBE MODIFICAR AL CORRESPONDIENTE CARGO\r\nSI UNA PERSONA TIENE MAS DE UN CARGO, EL CARGO SE DEBERIA CARGAR POR EJEMPLO: 7;5 (ADMINISTRADOR Y PROFESOR)'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_spanish2_ci;

--
-- Volcado de datos para la tabla `perfil`
--

INSERT INTO `perfil` (`dni`, `cargos`) VALUES
(NULL, '1'),
(NULL, '1'),
(11333222, '4'),
(22111333, '5'),
(22333111, '5'),
(33111222, '5'),
(33222111, '5'),
(44555666, '7;5'),
(44666555, '3'),
(47017573, '3'),
(94777888, '3'),
(94995181, '3'),
(22333111, '5'),
(11222333, '5'),
(44565666, '3');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `personas`
--

CREATE TABLE `personas` (
  `dni` int(11) NOT NULL,
  `nombre` varchar(30) DEFAULT NULL,
  `apellido` varchar(30) DEFAULT NULL,
  `password` varchar(128) NOT NULL,
  `fechaNacimiento` date DEFAULT NULL,
  `baja` int(11) DEFAULT NULL,
  `obsBaja` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_spanish2_ci;

--
-- Volcado de datos para la tabla `personas`
--

INSERT INTO `personas` (`dni`, `nombre`, `apellido`, `password`, `fechaNacimiento`, `baja`, `obsBaja`) VALUES
(11222333, 'Diego', 'Xavier', 'diego', NULL, 0, NULL),
(11333222, 'Alejandra', 'Paresse', 'ale', NULL, 0, NULL),
(22111333, 'Nicolas', 'Garcia', 'nico', NULL, 0, NULL),
(22333111, 'Hector', 'Pereyra', 'pereyra', NULL, 0, NULL),
(33111222, 'Sebastian', 'Selvas', 'selvas', NULL, 0, NULL),
(33222111, 'Damian', 'Xavier', 'dami', NULL, 0, NULL),
(44555666, 'Angelico', 'Gustavo', 'gustavo', NULL, 0, NULL),
(44565666, 'Jonas Alexander', 'Lezcano', 'joni', NULL, 0, NULL),
(44666555, 'Melanie Daina', 'Romero Angulo', 'mel', NULL, 0, NULL),
(47017573, 'Joaquin', 'González Bordón', 'joaco', '2006-01-02', NULL, NULL),
(94777888, 'Fabiola Arami', 'Bracho Lopez', 'fabi', NULL, 0, NULL),
(94995181, 'Mya Naomy', 'Alva Arriola', 'mya', NULL, 0, NULL);

--
-- Disparadores `personas`
--
DELIMITER $$
CREATE TRIGGER `crear_info_contacto` AFTER INSERT ON `personas` FOR EACH ROW INSERT INTO infoContacto(dni,numTelefono,numCelular,correo,correoProfesional,baja,obsBaja)
VALUES(NEW.dni,NULL,NULL,NULL,NULL,0,NULL)
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `crear_info_domicilio` AFTER INSERT ON `personas` FOR EACH ROW INSERT INTO infoDomicilio(dni,calle,altura,piso,municipio,baja,obsBaja)
VALUES(NEW.dni,NULL,NULL,NULL,NULL,0,NULL)
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `crear_perfil` AFTER INSERT ON `personas` FOR EACH ROW INSERT INTO perfil(dni,cargos)
VALUES(NEW.dni,1)
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `planillas`
--

CREATE TABLE `planillas` (
  `idMateria` int(11) DEFAULT NULL,
  `dni` int(11) DEFAULT NULL,
  `tipoNota` int(11) DEFAULT NULL,
  `notaNumerica` float DEFAULT NULL,
  `notaAlfabetica` varchar(20) DEFAULT NULL,
  `fechaNota` date DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_spanish2_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `preceptorcurso`
--

CREATE TABLE `preceptorcurso` (
  `dni` int(11) NOT NULL,
  `idCurso` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_spanish2_ci;

--
-- Volcado de datos para la tabla `preceptorcurso`
--

INSERT INTO `preceptorcurso` (`dni`, `idCurso`) VALUES
(11333222, 1);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `previas`
--

CREATE TABLE `previas` (
  `dni` int(11) DEFAULT NULL,
  `idCurso` int(11) DEFAULT NULL,
  `idMateria` int(11) DEFAULT NULL,
  `notaActualizada` float DEFAULT NULL,
  `descripcion` varchar(50) DEFAULT NULL,
  `fechaPrevia` date DEFAULT NULL,
  `baja` int(11) DEFAULT NULL,
  `obsBaja` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_spanish2_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `profesores`
--

CREATE TABLE `profesores` (
  `dni` int(11) DEFAULT NULL,
  `fechaIngreso` date DEFAULT NULL,
  `baja` int(11) DEFAULT NULL,
  `obsBaja` varchar(100) DEFAULT NULL,
  `situacionRevista` int(11) NOT NULL,
  `tomaPosesion` date NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_spanish2_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `profesormateria`
--

CREATE TABLE `profesormateria` (
  `dni` int(11) DEFAULT NULL,
  `idMateria` int(11) DEFAULT NULL,
  `estadoActividad` int(11) DEFAULT NULL,
  `puntaje` int(11) DEFAULT NULL,
  `tomaPosesion` date DEFAULT NULL,
  `situacionRevista` varchar(40) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_spanish2_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `responsable`
--

CREATE TABLE `responsable` (
  `dniResponsable` int(11) DEFAULT NULL,
  `dniAlumno` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_spanish2_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `titulos`
--

CREATE TABLE `titulos` (
  `tipo` varchar(40) NOT NULL,
  `dni` int(11) DEFAULT NULL,
  `nombre` varchar(40) DEFAULT NULL,
  `estado` int(11) DEFAULT NULL,
  `fechaEgreso` date DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_spanish2_ci;

-- --------------------------------------------------------

--
-- Estructura Stand-in para la vista `ver perfiles`
-- (Véase abajo para la vista actual)
--
CREATE TABLE `ver perfiles` (
`nombre` varchar(30)
,`apellido` varchar(30)
,`dni` int(11)
,`cargos` varchar(40)
);

-- --------------------------------------------------------

--
-- Estructura para la vista `ver perfiles`
--
DROP TABLE IF EXISTS `ver perfiles`;

CREATE ALGORITHM=UNDEFINED DEFINER=`JoaquinGB`@`%` SQL SECURITY DEFINER VIEW `ver perfiles`  AS SELECT `personas`.`nombre` AS `nombre`, `personas`.`apellido` AS `apellido`, `perfil`.`dni` AS `dni`, `perfil`.`cargos` AS `cargos` FROM (`perfil` join `personas`) WHERE `personas`.`dni` = `perfil`.`dni` ;

--
-- Índices para tablas volcadas
--

--
-- Indices de la tabla `alumno`
--
ALTER TABLE `alumno`
  ADD KEY `alumno_ibfk_1` (`idCurso`),
  ADD KEY `alumno_ibfk_2` (`dni`);

--
-- Indices de la tabla `asistencias`
--
ALTER TABLE `asistencias`
  ADD KEY `idCurso` (`idCurso`),
  ADD KEY `asistencias_ibfk_1` (`dni`);

--
-- Indices de la tabla `curso`
--
ALTER TABLE `curso`
  ADD PRIMARY KEY (`id`);

--
-- Indices de la tabla `cursomateria`
--
ALTER TABLE `cursomateria`
  ADD KEY `idCurso` (`idCurso`),
  ADD KEY `idMateria` (`idMateria`);

--
-- Indices de la tabla `infocontacto`
--
ALTER TABLE `infocontacto`
  ADD KEY `infoContacto_ibfk_1` (`dni`);

--
-- Indices de la tabla `infodomicilio`
--
ALTER TABLE `infodomicilio`
  ADD KEY `infoDomicilio_ibfk_1` (`dni`);

--
-- Indices de la tabla `libromatriz`
--
ALTER TABLE `libromatriz`
  ADD KEY `codMateria` (`idMateria`),
  ADD KEY `libroMatriz_ibfk_2` (`dni`);

--
-- Indices de la tabla `materia`
--
ALTER TABLE `materia`
  ADD PRIMARY KEY (`id`);

--
-- Indices de la tabla `notas`
--
ALTER TABLE `notas`
  ADD KEY `idMateria` (`idMateria`),
  ADD KEY `notas_ibfk_1` (`dni`);

--
-- Indices de la tabla `perfil`
--
ALTER TABLE `perfil`
  ADD KEY `perfil_ibfk_1` (`dni`);

--
-- Indices de la tabla `personas`
--
ALTER TABLE `personas`
  ADD PRIMARY KEY (`dni`);

--
-- Indices de la tabla `planillas`
--
ALTER TABLE `planillas`
  ADD KEY `idMateria` (`idMateria`),
  ADD KEY `planillas_ibfk_1` (`dni`);

--
-- Indices de la tabla `preceptorcurso`
--
ALTER TABLE `preceptorcurso`
  ADD KEY `dni` (`dni`),
  ADD KEY `idCurso` (`idCurso`);

--
-- Indices de la tabla `previas`
--
ALTER TABLE `previas`
  ADD KEY `idCurso` (`idCurso`),
  ADD KEY `idMateria` (`idMateria`),
  ADD KEY `previas_ibfk_1` (`dni`);

--
-- Indices de la tabla `profesores`
--
ALTER TABLE `profesores`
  ADD KEY `profesores_ibfk_1` (`dni`);

--
-- Indices de la tabla `profesormateria`
--
ALTER TABLE `profesormateria`
  ADD KEY `idMateria` (`idMateria`),
  ADD KEY `profesorMateria_ibfk_2` (`dni`);

--
-- Indices de la tabla `responsable`
--
ALTER TABLE `responsable`
  ADD KEY `responsable_ibfk_1` (`dniResponsable`),
  ADD KEY `responsable_ibfk_2` (`dniAlumno`);

--
-- Indices de la tabla `titulos`
--
ALTER TABLE `titulos`
  ADD PRIMARY KEY (`tipo`),
  ADD KEY `titulos_ibfk_1` (`dni`);

--
-- AUTO_INCREMENT de las tablas volcadas
--

--
-- AUTO_INCREMENT de la tabla `curso`
--
ALTER TABLE `curso`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=24;

--
-- Restricciones para tablas volcadas
--

--
-- Filtros para la tabla `alumno`
--
ALTER TABLE `alumno`
  ADD CONSTRAINT `alumno_ibfk_1` FOREIGN KEY (`idCurso`) REFERENCES `curso` (`id`),
  ADD CONSTRAINT `alumno_ibfk_2` FOREIGN KEY (`dni`) REFERENCES `personas` (`dni`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Filtros para la tabla `asistencias`
--
ALTER TABLE `asistencias`
  ADD CONSTRAINT `asistencias_ibfk_1` FOREIGN KEY (`dni`) REFERENCES `personas` (`dni`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `asistencias_ibfk_2` FOREIGN KEY (`idCurso`) REFERENCES `curso` (`id`);

--
-- Filtros para la tabla `cursomateria`
--
ALTER TABLE `cursomateria`
  ADD CONSTRAINT `cursoMateria_ibfk_1` FOREIGN KEY (`idCurso`) REFERENCES `curso` (`id`),
  ADD CONSTRAINT `cursoMateria_ibfk_2` FOREIGN KEY (`idMateria`) REFERENCES `materia` (`id`);

--
-- Filtros para la tabla `infocontacto`
--
ALTER TABLE `infocontacto`
  ADD CONSTRAINT `infoContacto_ibfk_1` FOREIGN KEY (`dni`) REFERENCES `personas` (`dni`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Filtros para la tabla `infodomicilio`
--
ALTER TABLE `infodomicilio`
  ADD CONSTRAINT `infoDomicilio_ibfk_1` FOREIGN KEY (`dni`) REFERENCES `personas` (`dni`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Filtros para la tabla `libromatriz`
--
ALTER TABLE `libromatriz`
  ADD CONSTRAINT `libroMatriz_ibfk_1` FOREIGN KEY (`idMateria`) REFERENCES `materia` (`id`),
  ADD CONSTRAINT `libroMatriz_ibfk_2` FOREIGN KEY (`dni`) REFERENCES `personas` (`dni`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Filtros para la tabla `notas`
--
ALTER TABLE `notas`
  ADD CONSTRAINT `notas_ibfk_1` FOREIGN KEY (`dni`) REFERENCES `personas` (`dni`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `notas_ibfk_2` FOREIGN KEY (`idMateria`) REFERENCES `materia` (`id`);

--
-- Filtros para la tabla `perfil`
--
ALTER TABLE `perfil`
  ADD CONSTRAINT `perfil_ibfk_1` FOREIGN KEY (`dni`) REFERENCES `personas` (`dni`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Filtros para la tabla `planillas`
--
ALTER TABLE `planillas`
  ADD CONSTRAINT `planillas_ibfk_1` FOREIGN KEY (`dni`) REFERENCES `personas` (`dni`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `planillas_ibfk_2` FOREIGN KEY (`idMateria`) REFERENCES `materia` (`id`);

--
-- Filtros para la tabla `preceptorcurso`
--
ALTER TABLE `preceptorcurso`
  ADD CONSTRAINT `preceptorCurso_ibfk_1` FOREIGN KEY (`dni`) REFERENCES `personas` (`dni`),
  ADD CONSTRAINT `preceptorCurso_ibfk_2` FOREIGN KEY (`idCurso`) REFERENCES `curso` (`id`);

--
-- Filtros para la tabla `previas`
--
ALTER TABLE `previas`
  ADD CONSTRAINT `previas_ibfk_1` FOREIGN KEY (`dni`) REFERENCES `personas` (`dni`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `previas_ibfk_2` FOREIGN KEY (`idCurso`) REFERENCES `curso` (`id`),
  ADD CONSTRAINT `previas_ibfk_3` FOREIGN KEY (`idMateria`) REFERENCES `materia` (`id`);

--
-- Filtros para la tabla `profesores`
--
ALTER TABLE `profesores`
  ADD CONSTRAINT `profesores_ibfk_1` FOREIGN KEY (`dni`) REFERENCES `personas` (`dni`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Filtros para la tabla `profesormateria`
--
ALTER TABLE `profesormateria`
  ADD CONSTRAINT `profesorMateria_ibfk_1` FOREIGN KEY (`idMateria`) REFERENCES `materia` (`id`),
  ADD CONSTRAINT `profesorMateria_ibfk_2` FOREIGN KEY (`dni`) REFERENCES `personas` (`dni`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Filtros para la tabla `responsable`
--
ALTER TABLE `responsable`
  ADD CONSTRAINT `responsable_ibfk_1` FOREIGN KEY (`dniResponsable`) REFERENCES `personas` (`dni`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `responsable_ibfk_2` FOREIGN KEY (`dniAlumno`) REFERENCES `personas` (`dni`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Filtros para la tabla `titulos`
--
ALTER TABLE `titulos`
  ADD CONSTRAINT `titulos_ibfk_1` FOREIGN KEY (`dni`) REFERENCES `personas` (`dni`) ON DELETE SET NULL ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
