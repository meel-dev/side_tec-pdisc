-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Servidor: 127.0.0.1
-- Tiempo de generación: 05-08-2025 a las 21:59:46
-- Versión del servidor: 10.4.32-MariaDB
-- Versión de PHP: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de datos: `sistema_alumnos`
--

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `alumno_curso`
--

CREATE TABLE `alumno_curso` (
  `id_alumno` int(2) NOT NULL,
  `id_curso` int(2) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `alumno_curso`
--

INSERT INTO `alumno_curso` (`id_alumno`, `id_curso`) VALUES
(111, NULL),
(111, 2),
(221, 2),
(112, NULL),
(113, 7),
(1122, NULL),
(44647721, 5),
(333, 5);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `curso`
--

CREATE TABLE `curso` (
  `ID` int(2) NOT NULL,
  `nombre` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `curso`
--

INSERT INTO `curso` (`ID`, `nombre`) VALUES
(2, '5to 1ra'),
(3, '1ro 1ra'),
(5, '4to 1ra'),
(6, '6to 1ra'),
(7, '7mo 1ra'),
(8, '2do 1ra');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `datos_personales`
--

CREATE TABLE `datos_personales` (
  `DNI_user` int(8) NOT NULL,
  `Nombre` varchar(10) DEFAULT NULL,
  `Apellido` varchar(10) DEFAULT NULL,
  `Fecha_nacimiento` date DEFAULT NULL,
  `Localidad` varchar(10) DEFAULT NULL,
  `Calle` varchar(10) DEFAULT NULL,
  `Numero` int(4) DEFAULT NULL,
  `Telefono` int(10) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `datos_personales`
--

INSERT INTO `datos_personales` (`DNI_user`, `Nombre`, `Apellido`, `Fecha_nacimiento`, `Localidad`, `Calle`, `Numero`, `Telefono`) VALUES
(222, 'Nico', 'García', '2025-08-02', 'San Miguel', 'asas', 1234, 242343),
(111, 'Ana', 'Lia', '2000-04-12', 'aaaaa', 'bbb', 22, 112234454),
(47309044, 'Admin', 'inis', '2022-07-07', 'Malvinas', 'calle', 123, 112434652),
(47309044, 'Admin', 'inis', '2022-07-07', 'Malvinas', 'calle', 123, 112434652),
(50123456, 'Diego', 'Xavier', '2023-08-04', 'San Miguel', 'aaa', 234, 2222),
(44647721, 'Paola', 'Argento', '2022-09-09', 'Flores', 'Calle', 123, 1122334455),
(221, 'Maria', 'Bel', '2025-08-03', 'jose c paz', 'vvv', 12, 221134),
(112, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(113, 'Pepe', 'Argento', '2025-02-07', 'jose c paz', 'asas', 21, 1144556622),
(1122, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(333, 'Juan', 'ppp', '2000-02-07', 'San Miguel', 'Francisco ', 11223, 1122334455),
(444, 'Zerl', 'Asjs', '2000-02-01', '\'\'', 'asdasd', 1231, 1122334455);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `materias`
--

CREATE TABLE `materias` (
  `ID` int(2) NOT NULL,
  `nombre` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `materias`
--

INSERT INTO `materias` (`ID`, `nombre`) VALUES
(1, 'Matemáticas'),
(2, 'Sistemas Operativos'),
(3, 'Lengua'),
(5, 'Química'),
(6, 'Taller'),
(7, 'Programación'),
(8, 'Hardware'),
(9, 'Modelos y Sistemas'),
(10, 'Aplicaciones'),
(11, 'Redes'),
(12, 'Inglés'),
(13, 'Literatura'),
(14, 'Ed. Física');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `notas`
--

CREATE TABLE `notas` (
  `dni_alumno` int(8) NOT NULL,
  `id_materia` int(2) NOT NULL,
  `nota` int(2) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `notas`
--

INSERT INTO `notas` (`dni_alumno`, `id_materia`, `nota`) VALUES
(111, 2, 4),
(111, 7, 7),
(111, 10, 8),
(113, 7, 6),
(113, 11, 9),
(221, 7, 6),
(221, 10, 8),
(44647721, 7, 3),
(44647721, 10, 6);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `profesor_materia_curso`
--

CREATE TABLE `profesor_materia_curso` (
  `id_profesor` int(2) NOT NULL,
  `id_materias` int(2) DEFAULT NULL,
  `id_curso` int(2) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `profesor_materia_curso`
--

INSERT INTO `profesor_materia_curso` (`id_profesor`, `id_materias`, `id_curso`) VALUES
(222, NULL, NULL),
(222, 2, 2),
(222, 7, 5),
(222, 7, 7),
(222, 8, 6),
(222, 10, 6),
(50123456, 7, 2),
(50123456, 10, 2),
(222, 8, 5),
(222, 10, 5),
(222, 6, 3),
(444, NULL, NULL),
(444, 9, 7),
(444, 11, 7),
(444, 13, 6);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `usuarios`
--

CREATE TABLE `usuarios` (
  `DNI` int(8) NOT NULL,
  `Contrasena` int(10) NOT NULL,
  `Permiso` int(5) NOT NULL,
  `Baja` int(1) DEFAULT NULL,
  `Obs_baja` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `usuarios`
--

INSERT INTO `usuarios` (`DNI`, `Contrasena`, `Permiso`, `Baja`, `Obs_baja`) VALUES
(111, 222, 3, NULL, NULL),
(112, 111, 3, NULL, NULL),
(113, 222, 3, NULL, NULL),
(221, 111, 3, 0, ''),
(222, 333, 2, 0, ''),
(333, 123, 3, 0, ''),
(444, 123, 2, NULL, NULL),
(1122, 1122, 3, NULL, NULL),
(44647721, 111, 3, 0, ''),
(47309044, 1234, 1, NULL, NULL),
(50123456, 2121, 2, NULL, NULL);

--
-- Índices para tablas volcadas
--

--
-- Indices de la tabla `alumno_curso`
--
ALTER TABLE `alumno_curso`
  ADD KEY `id_alumno` (`id_alumno`),
  ADD KEY `id_curso` (`id_curso`);

--
-- Indices de la tabla `curso`
--
ALTER TABLE `curso`
  ADD PRIMARY KEY (`ID`);

--
-- Indices de la tabla `datos_personales`
--
ALTER TABLE `datos_personales`
  ADD KEY `DNI_user` (`DNI_user`);

--
-- Indices de la tabla `materias`
--
ALTER TABLE `materias`
  ADD PRIMARY KEY (`ID`);

--
-- Indices de la tabla `notas`
--
ALTER TABLE `notas`
  ADD PRIMARY KEY (`dni_alumno`,`id_materia`),
  ADD KEY `id_materia` (`id_materia`);

--
-- Indices de la tabla `profesor_materia_curso`
--
ALTER TABLE `profesor_materia_curso`
  ADD KEY `id_profesor` (`id_profesor`),
  ADD KEY `id_materias` (`id_materias`),
  ADD KEY `id_curso` (`id_curso`);

--
-- Indices de la tabla `usuarios`
--
ALTER TABLE `usuarios`
  ADD PRIMARY KEY (`DNI`);

--
-- AUTO_INCREMENT de las tablas volcadas
--

--
-- AUTO_INCREMENT de la tabla `curso`
--
ALTER TABLE `curso`
  MODIFY `ID` int(2) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT de la tabla `materias`
--
ALTER TABLE `materias`
  MODIFY `ID` int(2) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- Restricciones para tablas volcadas
--

--
-- Filtros para la tabla `alumno_curso`
--
ALTER TABLE `alumno_curso`
  ADD CONSTRAINT `alumno_curso_ibfk_1` FOREIGN KEY (`id_alumno`) REFERENCES `usuarios` (`DNI`),
  ADD CONSTRAINT `alumno_curso_ibfk_2` FOREIGN KEY (`id_curso`) REFERENCES `curso` (`ID`);

--
-- Filtros para la tabla `datos_personales`
--
ALTER TABLE `datos_personales`
  ADD CONSTRAINT `datos_personales_ibfk_1` FOREIGN KEY (`DNI_user`) REFERENCES `usuarios` (`DNI`);

--
-- Filtros para la tabla `notas`
--
ALTER TABLE `notas`
  ADD CONSTRAINT `notas_ibfk_1` FOREIGN KEY (`dni_alumno`) REFERENCES `usuarios` (`DNI`),
  ADD CONSTRAINT `notas_ibfk_2` FOREIGN KEY (`id_materia`) REFERENCES `materias` (`ID`);

--
-- Filtros para la tabla `profesor_materia_curso`
--
ALTER TABLE `profesor_materia_curso`
  ADD CONSTRAINT `profesor_materia_curso_ibfk_1` FOREIGN KEY (`id_profesor`) REFERENCES `usuarios` (`DNI`),
  ADD CONSTRAINT `profesor_materia_curso_ibfk_2` FOREIGN KEY (`id_materias`) REFERENCES `materias` (`ID`),
  ADD CONSTRAINT `profesor_materia_curso_ibfk_3` FOREIGN KEY (`id_curso`) REFERENCES `curso` (`ID`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
