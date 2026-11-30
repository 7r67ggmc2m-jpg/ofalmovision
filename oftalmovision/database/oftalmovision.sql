-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Servidor: localhost
-- Tiempo de generación: 29-11-2026 a las 00:18:58
-- Versión del servidor: 10.4.28-MariaDB
-- Versión de PHP: 8.2.4

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de datos: `oftalmovision`
--

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `citas`
--

CREATE TABLE `citas` (
  `id` int(11) NOT NULL,
  `paciente_id` int(11) NOT NULL,
  `medico_id` int(11) NOT NULL,
  `fecha` date NOT NULL,
  `hora` time NOT NULL,
  `tipo` varchar(60) NOT NULL DEFAULT 'Consulta',
  `servicio_id` int(11) DEFAULT NULL,
  `orden_id` int(11) DEFAULT NULL,
  `precio` decimal(8,2) NOT NULL DEFAULT 0.00,
  `pagado` tinyint(1) NOT NULL DEFAULT 0,
  `estado` enum('pendiente','confirmada','atendida','cancelada') NOT NULL DEFAULT 'pendiente',
  `actualizado_por` int(11) DEFAULT NULL,
  `actualizado_en` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
  `creado_en` timestamp NOT NULL DEFAULT current_timestamp(),
  `slot_activo` varchar(40) GENERATED ALWAYS AS (case when `estado` <> 'cancelada' then concat(`medico_id`,'|',`fecha`,'|',`hora`) end) STORED
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `citas`
--

INSERT INTO `citas` (`id`, `paciente_id`, `medico_id`, `fecha`, `hora`, `tipo`, `servicio_id`, `orden_id`, `precio`, `pagado`, `estado`, `actualizado_por`, `actualizado_en`, `creado_en`) VALUES
(1, 1, 2, '2026-11-02', '08:30:00', 'Control', NULL, NULL, 0.00, 0, 'atendida', 1, '2026-11-26 16:45:11', '2026-11-07 05:37:49'),
(2, 12, 2, '2026-11-02', '09:30:00', 'Consulta', NULL, NULL, 0.00, 0, 'atendida', 2, '2026-11-26 17:49:44', '2026-11-07 05:37:49'),
(3, 11, 2, '2026-11-02', '11:00:00', 'Control', NULL, NULL, 0.00, 0, 'atendida', 2, '2026-11-26 17:49:47', '2026-11-07 05:37:49'),
(4, 2, 3, '2026-11-02', '14:30:00', 'Consulta', NULL, NULL, 0.00, 0, 'atendida', 3, NULL, '2026-11-07 05:37:49'),
(5, 5, 5, '2026-11-02', '10:00:00', 'Consulta', NULL, NULL, 0.00, 0, 'atendida', 5, NULL, '2026-11-07 05:37:49'),
(6, 4, 4, '2026-11-03', '08:00:00', 'Control', NULL, NULL, 0.00, 0, 'atendida', 4, NULL, '2026-11-07 05:37:49'),
(7, 10, 6, '2026-11-03', '08:30:00', 'Control', NULL, NULL, 0.00, 0, 'atendida', 6, NULL, '2026-11-07 05:37:49'),
(8, 9, 4, '2026-11-03', '09:00:00', 'Consulta', NULL, NULL, 0.00, 0, 'cancelada', 1, NULL, '2026-11-07 05:37:49'),
(9, 6, 2, '2026-11-04', '08:00:00', 'Consulta', NULL, NULL, 0.00, 0, 'atendida', 2, '2026-11-26 23:51:21', '2026-11-07 05:37:49'),
(10, 8, 3, '2026-11-04', '15:00:00', 'Control', NULL, NULL, 0.00, 0, 'atendida', 3, NULL, '2026-11-07 05:37:49'),
(11, 3, 4, '2026-11-04', '10:00:00', 'Control', NULL, NULL, 0.00, 0, 'atendida', 4, NULL, '2026-11-07 05:37:49'),
(12, 12, 7, '2026-11-04', '13:00:00', 'Consulta', NULL, NULL, 0.00, 0, 'atendida', 7, NULL, '2026-11-07 05:37:49'),
(13, 9, 2, '2026-11-05', '09:00:00', 'Control', NULL, NULL, 0.00, 0, 'atendida', 2, NULL, '2026-11-07 05:37:49'),
(14, 1, 5, '2026-11-05', '11:00:00', 'Control', NULL, NULL, 0.00, 0, 'atendida', 5, NULL, '2026-11-07 05:37:49'),
(15, 3, 6, '2026-11-05', '08:00:00', 'Control', NULL, NULL, 0.00, 0, 'atendida', 6, NULL, '2026-11-07 05:37:49'),
(16, 11, 4, '2026-11-05', '08:30:00', 'Consulta', NULL, NULL, 0.00, 0, 'cancelada', 1, NULL, '2026-11-07 05:37:49'),
(17, 7, 4, '2026-11-06', '09:00:00', 'Control', NULL, NULL, 0.00, 0, 'atendida', 4, NULL, '2026-11-07 05:37:49'),
(18, 2, 3, '2026-11-06', '16:00:00', 'Consulta', NULL, NULL, 0.00, 0, 'atendida', 3, NULL, '2026-11-07 05:37:49'),
(19, 8, 7, '2026-11-06', '14:00:00', 'Control', NULL, NULL, 0.00, 0, 'atendida', 7, NULL, '2026-11-07 05:37:49'),
(20, 5, 3, '2026-11-06', '15:30:00', 'Control', NULL, NULL, 0.00, 0, 'cancelada', 1, NULL, '2026-11-07 05:37:49'),
(21, 4, 2, '2026-11-09', '09:00:00', 'Control', NULL, NULL, 0.00, 0, 'atendida', 2, '2026-11-26 16:46:25', '2026-11-07 05:37:49'),
(22, 6, 5, '2026-11-09', '11:00:00', 'Consulta', NULL, NULL, 0.00, 0, 'pendiente', NULL, NULL, '2026-11-07 05:37:49'),
(23, 10, 4, '2026-11-10', '10:00:00', 'Control', NULL, NULL, 0.00, 0, 'confirmada', 1, NULL, '2026-11-07 05:37:49'),
(24, 12, 3, '2026-11-11', '15:00:00', 'Control', NULL, NULL, 0.00, 0, 'pendiente', NULL, NULL, '2026-11-07 05:37:49'),
(25, 7, 7, '2026-11-13', '14:30:00', 'Consulta', NULL, NULL, 0.00, 0, 'confirmada', 1, NULL, '2026-11-07 05:37:49'),
(26, 7, 2, '2026-11-26', '09:00:00', 'Consulta', NULL, NULL, 0.00, 0, 'pendiente', 2, NULL, '2026-11-27 01:48:03'),
(27, 14, 3, '2026-11-29', '10:00:00', 'consulta', 1, 2, 35.00, 1, 'confirmada', NULL, NULL, '2026-11-28 05:12:04'),
(28, 14, 3, '2026-11-29', '09:00:00', 'examen', 4, 2, 45.00, 1, 'confirmada', NULL, NULL, '2026-11-28 05:12:04'),
(29, 15, 6, '2026-11-30', '12:00:00', 'consulta', 1, 3, 35.00, 1, 'confirmada', NULL, NULL, '2026-11-28 06:29:25');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `historias_clinicas`
--

CREATE TABLE `historias_clinicas` (
  `id` int(11) NOT NULL,
  `paciente_id` int(11) NOT NULL,
  `medico_id` int(11) NOT NULL,
  `cita_id` int(11) DEFAULT NULL,
  `fecha` date NOT NULL,
  `motivo` varchar(255) NOT NULL,
  `av_od` varchar(20) DEFAULT NULL,
  `av_oi` varchar(20) DEFAULT NULL,
  `pio_od` decimal(4,1) DEFAULT NULL,
  `pio_oi` decimal(4,1) DEFAULT NULL,
  `esf_od` decimal(5,2) DEFAULT NULL,
  `cil_od` decimal(5,2) DEFAULT NULL,
  `eje_od` smallint(6) DEFAULT NULL,
  `esf_oi` decimal(5,2) DEFAULT NULL,
  `cil_oi` decimal(5,2) DEFAULT NULL,
  `eje_oi` smallint(6) DEFAULT NULL,
  `diagnostico` varchar(255) NOT NULL,
  `tratamiento` text DEFAULT NULL,
  `creado_en` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `historias_clinicas`
--

INSERT INTO `historias_clinicas` (`id`, `paciente_id`, `medico_id`, `cita_id`, `fecha`, `motivo`, `av_od`, `av_oi`, `pio_od`, `pio_oi`, `esf_od`, `cil_od`, `eje_od`, `esf_oi`, `cil_oi`, `eje_oi`, `diagnostico`, `tratamiento`, `creado_en`) VALUES
(1, 1, 2, 1, '2026-11-02', 'Control de mácula', '20/40', '20/40', 15.0, 15.0, NULL, NULL, NULL, NULL, NULL, NULL, 'Degeneración macular, forma seca', 'Suplemento AREDS2, control en 6 meses', '2026-11-07 05:38:01'),
(2, 12, 2, 2, '2026-11-02', 'Revisión de fondo de ojo', '20/20', '20/20', 14.0, 14.0, NULL, NULL, NULL, NULL, NULL, NULL, 'Retina sin alteraciones', 'Control anual', '2026-11-07 05:38:01'),
(3, 2, 3, 4, '2026-11-02', 'Control de presión intraocular', '20/30', '20/30', 21.0, 19.0, NULL, NULL, NULL, NULL, NULL, NULL, 'Glaucoma de ángulo abierto, estable', 'Continuar hipotensor tópico', '2026-11-07 05:38:01'),
(4, 5, 5, 5, '2026-11-02', 'Control refractivo pre-cirugía', '20/40', '20/30', 13.0, 13.0, NULL, NULL, NULL, NULL, NULL, NULL, 'Miopía -3.50, candidata a LASIK', 'Programar cirugía refractiva', '2026-11-07 05:38:01'),
(5, 4, 4, 6, '2026-11-03', 'Ardor y sensación de cuerpo extraño', '20/25', '20/25', 14.0, 15.0, NULL, NULL, NULL, NULL, NULL, NULL, 'Ojo seco moderado', 'Lágrimas artificiales cada 6 horas', '2026-11-07 05:38:01'),
(6, 10, 6, 7, '2026-11-03', 'Control de terapia de oclusión', '20/20', '20/40', 13.0, 13.0, NULL, NULL, NULL, NULL, NULL, NULL, 'Ambliopía ojo izquierdo en mejoría', 'Reducir oclusión a 1 h/día', '2026-11-07 05:38:01'),
(7, 6, 2, 9, '2026-11-04', 'Control de fondo de ojo', '20/25', '20/25', 15.0, 14.0, NULL, NULL, NULL, NULL, NULL, NULL, 'Retinopatía diabética leve sin edema', 'Control en 6 meses', '2026-11-07 05:38:01'),
(8, 8, 3, 10, '2026-11-04', 'Seguimiento hipertensión ocular', '20/20', '20/25', 22.0, 23.0, NULL, NULL, NULL, NULL, NULL, NULL, 'Hipertensión ocular bilateral', 'Iniciar hipotensor, control en 1 mes', '2026-11-07 05:38:01'),
(9, 3, 4, 11, '2026-11-04', 'Ojo rojo y molestia', '20/20', '20/50', 12.0, 12.0, NULL, NULL, NULL, NULL, NULL, NULL, 'Conjuntivitis alérgica', 'Gotas antialérgicas por 2 semanas', '2026-11-07 05:38:01'),
(10, 12, 7, 12, '2026-11-04', 'Control oculoplástico', '20/20', '20/20', 14.0, 14.0, NULL, NULL, NULL, NULL, NULL, NULL, 'Ptosis palpebral leve, en observación', 'Control en 6 meses', '2026-11-07 05:38:01'),
(11, 9, 2, 13, '2026-11-05', 'Visión borrosa', '20/30', '20/30', 14.0, 14.0, NULL, NULL, NULL, NULL, NULL, NULL, 'Retinopatía hipertensiva leve', 'Control en 6 meses', '2026-11-07 05:38:01'),
(12, 1, 5, 14, '2026-11-05', 'Visión borrosa de lejos', '20/50', '20/60', 15.0, 14.0, NULL, NULL, NULL, NULL, NULL, NULL, 'Astigmatismo mixto', 'Corrección óptica, control en 3 meses', '2026-11-07 05:38:01'),
(13, 3, 6, 15, '2026-11-05', 'Control de parche oclusor', '20/20', '20/50', 12.0, 12.0, NULL, NULL, NULL, NULL, NULL, NULL, 'Ambliopía leve', 'Continuar oclusión 2 h/día', '2026-11-07 05:38:01'),
(14, 7, 4, 17, '2026-11-06', 'Sensación de cuerpo extraño', '20/25', '20/25', 15.0, 14.0, NULL, NULL, NULL, NULL, NULL, NULL, 'Blefaritis', 'Higiene palpebral diaria', '2026-11-07 05:38:01'),
(15, 2, 3, 18, '2026-11-06', 'Control de presión intraocular', '20/30', '20/30', 20.0, 19.0, NULL, NULL, NULL, NULL, NULL, NULL, 'Glaucoma de ángulo abierto, en mejoría', 'Mantener hipotensor, control en 3 meses', '2026-11-07 05:38:01'),
(16, 8, 7, 19, '2026-11-06', 'Control de párpado', '20/25', '20/30', 13.0, 13.0, NULL, NULL, NULL, NULL, NULL, NULL, 'Chalazión recurrente', 'Compresas tibias; valorar cirugía menor', '2026-11-07 05:38:01'),
(17, 11, 2, NULL, '2026-11-03', 'Control de seguimiento DMAE', '20/70', '20/100', 16.0, 16.0, NULL, NULL, NULL, NULL, NULL, NULL, 'Degeneración macular, forma seca', 'Suplemento AREDS2, control en 6 meses', '2026-11-07 05:38:01'),
(18, 9, 5, NULL, '2026-11-04', 'Control refractivo', '20/25', '20/25', 13.0, 13.0, NULL, NULL, NULL, NULL, NULL, NULL, 'Miopía -2.00', 'Lentes correctivos', '2026-11-07 05:38:01'),
(19, 10, 7, NULL, '2026-11-05', 'Chequeo de párpado', '20/20', '20/20', 13.0, 13.0, NULL, NULL, NULL, NULL, NULL, NULL, 'Blefaritis leve', 'Higiene palpebral', '2026-11-07 05:38:01'),
(20, 6, 3, NULL, '2026-11-06', 'Control de PIO', '20/20', '20/20', 18.0, 17.0, NULL, NULL, NULL, NULL, NULL, NULL, 'Sospecha de glaucoma', 'Campo visual y OCT en 2 semanas', '2026-11-07 05:38:01');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `horarios_medico`
--

CREATE TABLE `horarios_medico` (
  `id` int(11) NOT NULL,
  `medico_id` int(11) NOT NULL,
  `dia_semana` enum('Lunes','Martes','Miércoles','Jueves','Viernes','Sábado') NOT NULL,
  `hora_inicio` time NOT NULL,
  `hora_fin` time NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `horarios_medico`
--

INSERT INTO `horarios_medico` (`id`, `medico_id`, `dia_semana`, `hora_inicio`, `hora_fin`) VALUES
(1, 2, 'Lunes', '08:00:00', '13:00:00'),
(2, 2, 'Martes', '08:00:00', '13:00:00'),
(3, 2, 'Miércoles', '08:00:00', '13:00:00'),
(4, 2, 'Jueves', '08:00:00', '13:00:00'),
(5, 3, 'Lunes', '14:00:00', '18:00:00'),
(6, 3, 'Miércoles', '14:00:00', '18:00:00'),
(7, 3, 'Viernes', '14:00:00', '18:00:00'),
(8, 4, 'Martes', '08:00:00', '13:00:00'),
(9, 4, 'Miércoles', '08:00:00', '13:00:00'),
(10, 4, 'Jueves', '08:00:00', '13:00:00'),
(11, 4, 'Viernes', '08:00:00', '13:00:00'),
(12, 5, 'Lunes', '09:00:00', '17:00:00'),
(13, 5, 'Jueves', '09:00:00', '17:00:00'),
(14, 6, 'Martes', '08:00:00', '12:00:00'),
(15, 6, 'Jueves', '08:00:00', '12:00:00'),
(16, 6, 'Sábado', '08:00:00', '12:00:00'),
(17, 7, 'Miércoles', '13:00:00', '17:00:00'),
(18, 7, 'Viernes', '13:00:00', '17:00:00');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `ordenes`
--

CREATE TABLE `ordenes` (
  `id` int(11) NOT NULL,
  `codigo` varchar(20) NOT NULL,
  `paciente_id` int(11) NOT NULL,
  `cliente_nombre` varchar(120) NOT NULL,
  `cliente_cedula` varchar(20) NOT NULL,
  `cliente_telefono` varchar(30) NOT NULL,
  `cliente_email` varchar(120) DEFAULT NULL,
  `metodo_pago` enum('tarjeta','transferencia') NOT NULL DEFAULT 'tarjeta',
  `total` decimal(8,2) NOT NULL,
  `estado_pago` enum('pagado','pendiente','reembolsado') NOT NULL DEFAULT 'pagado',
  `creado_en` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `ordenes`
--

INSERT INTO `ordenes` (`id`, `codigo`, `paciente_id`, `cliente_nombre`, `cliente_cedula`, `cliente_telefono`, `cliente_email`, `metodo_pago`, `total`, `estado_pago`, `creado_en`) VALUES
(2, 'ORD-4B6465', 14, 'Daniela Isabel Zambrano Quiroz', '0910254578', '0987653489', 'dani3456@gmail.com', 'tarjeta', 80.00, 'pagado', '2026-11-28 05:12:04'),
(3, 'ORD-5A91CC', 15, 'Rosa Valencia Vera', '0947829019', '0933328192', 'inf23@gmail.com', 'transferencia', 35.00, 'pagado', '2026-11-28 06:29:25');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `pacientes`
--

CREATE TABLE `pacientes` (
  `id` int(11) NOT NULL,
  `nombre` varchar(150) NOT NULL,
  `cedula` varchar(10) NOT NULL,
  `fecha_nacimiento` date NOT NULL,
  `sexo` enum('F','M') NOT NULL,
  `telefono` varchar(30) DEFAULT NULL,
  `creado_en` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `pacientes`
--

INSERT INTO `pacientes` (`id`, `nombre`, `cedula`, `fecha_nacimiento`, `sexo`, `telefono`, `creado_en`) VALUES
(1, 'Rosa Elena Macías', '0900001389', '1959-03-14', 'F', '0991234567', '2026-10-27 02:23:35'),
(2, 'Jonathan Briones', '1700002759', '1997-05-02', 'M', '0987654321', '2026-10-27 02:23:35'),
(3, 'Valentina Torres', '1300004122', '2018-06-20', 'F', '0996541230', '2026-10-27 02:23:35'),
(4, 'Marco Antonio Vélez', '0100005495', '1954-01-10', 'M', '0981122334', '2026-10-27 02:23:35'),
(5, 'Gabriela Intriago', '0600006860', '1981-04-22', 'F', '0975566778', '2026-10-27 02:23:35'),
(6, 'Carlos Zambrano P.', '1000008233', '1968-09-11', 'M', '0968899001', '2026-10-27 02:23:35'),
(7, 'Ana Lucía Moreira', '2400009607', '1992-02-17', 'F', '0952233445', '2026-10-27 02:23:35'),
(8, 'Fernando Quiroz', '1700010976', '1965-07-08', 'M', '0943344556', '2026-10-27 02:23:35'),
(9, 'Isabel Cedeño', '0900012345', '1976-03-30', 'F', '0934455667', '2026-10-27 02:23:35'),
(10, 'Samuel Pico', '0400013710', '2012-05-19', 'M', '0925566778', '2026-10-27 02:23:35'),
(11, 'Teresa Alcívar', '1300015086', '1946-01-02', 'F', '0916677889', '2026-10-27 02:23:35'),
(12, 'Diego Armando Solís', '0900016452', '2004-08-15', 'M', '0907788990', '2026-10-27 02:23:35'),
(14, 'Daniela Isabel Zambrano Quiroz', '0910254578', '2002-11-07', 'F', '0987653489', '2026-11-28 05:12:04'),
(15, 'Rosa Valencia Vera', '0947829019', '1988-12-08', 'F', '0933328192', '2026-11-28 06:29:25');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `servicios`
--

CREATE TABLE `servicios` (
  `id` int(11) NOT NULL,
  `codigo` varchar(20) NOT NULL,
  `nombre` varchar(140) NOT NULL,
  `categoria` enum('consulta','examen') NOT NULL,
  `descripcion` text DEFAULT NULL,
  `duracion_min` int(11) NOT NULL DEFAULT 30,
  `precio` decimal(8,2) NOT NULL,
  `activo` tinyint(1) NOT NULL DEFAULT 1,
  `creado_en` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `servicios`
--

INSERT INTO `servicios` (`id`, `codigo`, `nombre`, `categoria`, `descripcion`, `duracion_min`, `precio`, `activo`, `creado_en`) VALUES
(1, 'CON-01', 'Consulta Oftalmológica Integral', 'consulta', 'Evaluación completa de agudeza visual, refracción, tonometría y fondo de ojo.', 30, 35.00, 1, '2026-11-27 02:27:32'),
(2, 'CON-02', 'Control y Seguimiento Post-Operatorio', 'consulta', 'Revisión clínica de evolución tras cirugía de catarata o segmento anterior.', 20, 25.00, 1, '2026-11-27 02:27:32'),
(3, 'EXA-01', 'Tomografía de Coherencia Óptica (OCT)', 'examen', 'Escáner de alta resolución de retina y nervio óptico sin contacto.', 30, 65.00, 1, '2026-11-27 02:27:32'),
(4, 'EXA-02', 'Campimetría Visual Computarizada', 'examen', 'Evaluación funcional del campo visual para diagnóstico y control de glaucoma.', 30, 45.00, 1, '2026-11-27 02:27:32'),
(5, 'EXA-03', 'Topografía Corneal', 'examen', 'Mapa tridimensional de curvatura corneal previo a cirugía refractiva o lentes.', 20, 50.00, 1, '2026-11-27 02:27:32'),
(6, 'EXA-04', 'Biometría Ocular y Cálculo de Lente', 'examen', 'Medición ultrasónica/óptica precisa para implantación de lente intraocular.', 30, 55.00, 1, '2026-11-27 02:27:32'),
(7, 'CON-03', 'CONTROL Y REVISION DE EXAMENES', 'consulta', 'Revision de examenes especializados para diagnóstico específico', 30, 10.00, 1, '2026-11-28 18:01:48'),
(8, 'EXA-05', 'MICROSCOPIA ESPECULAR', 'examen', 'EVALUACION DE CELULAS ENDOTELIALES', 20, 30.00, 1, '2026-11-28 18:03:27');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `usuarios`
--

CREATE TABLE `usuarios` (
  `id` int(11) NOT NULL,
  `nombre` varchar(120) NOT NULL,
  `usuario` varchar(60) NOT NULL,
  `email` varchar(120) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `rol` enum('admin','medico') NOT NULL DEFAULT 'medico',
  `especialidad` varchar(120) DEFAULT NULL,
  `activo` tinyint(1) NOT NULL DEFAULT 1,
  `creado_en` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `usuarios`
--

INSERT INTO `usuarios` (`id`, `nombre`, `usuario`, `email`, `password_hash`, `rol`, `especialidad`, `activo`, `creado_en`) VALUES
(1, 'Administrador General', 'admin', 'admin@oftalmovision.ec', '$2y$10$QiVVhZs6UTTuBVUcCOK3a.0/4pS6GQwuY9qOBjHKtvvaWrtp5uZe6', 'admin', NULL, 1, '2026-10-27 02:23:35'),
(2, 'Dra. Mariana Suárez', 'msuarez', 'msuarez@oftalmovision.ec', '$2y$10$QiVVhZs6UTTuBVUcCOK3a.0/4pS6GQwuY9qOBjHKtvvaWrtp5uZe6', 'medico', 'Retina y Vítreo', 1, '2026-10-27 02:23:35'),
(3, 'Dr. Andrés Palacios', 'apalacios', 'apalacios@oftalmovision.ec', '$2y$10$QiVVhZs6UTTuBVUcCOK3a.0/4pS6GQwuY9qOBjHKtvvaWrtp5uZe6', 'medico', 'Glaucoma', 1, '2026-10-27 02:23:35'),
(4, 'Dra. Carolina Reyes', 'creyes', 'creyes@oftalmovision.ec', '$2y$10$QiVVhZs6UTTuBVUcCOK3a.0/4pS6GQwuY9qOBjHKtvvaWrtp5uZe6', 'medico', 'Córnea y Superficie Ocular', 1, '2026-10-27 02:23:35'),
(5, 'Dr. Iván Zambrano', 'izambrano', 'izambrano@oftalmovision.ec', '$2y$10$QiVVhZs6UTTuBVUcCOK3a.0/4pS6GQwuY9qOBjHKtvvaWrtp5uZe6', 'medico', 'Cirugía Refractiva', 1, '2026-10-27 02:23:35'),
(6, 'Dra. Paola Vera', 'pvera', 'pvera@oftalmovision.ec', '$2y$10$QiVVhZs6UTTuBVUcCOK3a.0/4pS6GQwuY9qOBjHKtvvaWrtp5uZe6', 'medico', 'Oftalmología Pediátrica', 1, '2026-10-27 02:23:35'),
(7, 'Dr. Luis Chávez', 'lchavez', 'lchavez@oftalmovision.ec', '$2y$10$QiVVhZs6UTTuBVUcCOK3a.0/4pS6GQwuY9qOBjHKtvvaWrtp5uZe6', 'medico', 'Oculoplástica', 1, '2026-10-27 02:23:35');

--
-- Índices para tablas volcadas
--

--
-- Indices de la tabla `citas`
--
ALTER TABLE `citas`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_slot_activo` (`slot_activo`),
  ADD KEY `paciente_id` (`paciente_id`),
  ADD KEY `actualizado_por` (`actualizado_por`),
  ADD KEY `idx_citas_medico` (`medico_id`),
  ADD KEY `fk_citas_servicio` (`servicio_id`),
  ADD KEY `fk_citas_orden` (`orden_id`);

--
-- Indices de la tabla `historias_clinicas`
--
ALTER TABLE `historias_clinicas`
  ADD PRIMARY KEY (`id`),
  ADD KEY `paciente_id` (`paciente_id`),
  ADD KEY `medico_id` (`medico_id`),
  ADD KEY `cita_id` (`cita_id`);

--
-- Indices de la tabla `horarios_medico`
--
ALTER TABLE `horarios_medico`
  ADD PRIMARY KEY (`id`),
  ADD KEY `medico_id` (`medico_id`);

--
-- Indices de la tabla `ordenes`
--
ALTER TABLE `ordenes`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `codigo` (`codigo`),
  ADD KEY `fk_ordenes_paciente` (`paciente_id`);

--
-- Indices de la tabla `pacientes`
--
ALTER TABLE `pacientes`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `cedula` (`cedula`);

--
-- Indices de la tabla `servicios`
--
ALTER TABLE `servicios`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `codigo` (`codigo`);

--
-- Indices de la tabla `usuarios`
--
ALTER TABLE `usuarios`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `usuario` (`usuario`);

--
-- AUTO_INCREMENT de las tablas volcadas
--

--
-- AUTO_INCREMENT de la tabla `citas`
--
ALTER TABLE `citas`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=30;

--
-- AUTO_INCREMENT de la tabla `historias_clinicas`
--
ALTER TABLE `historias_clinicas`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=21;

--
-- AUTO_INCREMENT de la tabla `horarios_medico`
--
ALTER TABLE `horarios_medico`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=19;

--
-- AUTO_INCREMENT de la tabla `ordenes`
--
ALTER TABLE `ordenes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT de la tabla `pacientes`
--
ALTER TABLE `pacientes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT de la tabla `servicios`
--
ALTER TABLE `servicios`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT de la tabla `usuarios`
--
ALTER TABLE `usuarios`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- Restricciones para tablas volcadas
--

--
-- Filtros para la tabla `citas`
--
ALTER TABLE `citas`
  ADD CONSTRAINT `citas_ibfk_1` FOREIGN KEY (`paciente_id`) REFERENCES `pacientes` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `citas_ibfk_2` FOREIGN KEY (`medico_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `citas_ibfk_3` FOREIGN KEY (`actualizado_por`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_citas_orden` FOREIGN KEY (`orden_id`) REFERENCES `ordenes` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_citas_servicio` FOREIGN KEY (`servicio_id`) REFERENCES `servicios` (`id`) ON DELETE SET NULL;

--
-- Filtros para la tabla `historias_clinicas`
--
ALTER TABLE `historias_clinicas`
  ADD CONSTRAINT `historias_clinicas_ibfk_1` FOREIGN KEY (`paciente_id`) REFERENCES `pacientes` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `historias_clinicas_ibfk_2` FOREIGN KEY (`medico_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `historias_clinicas_ibfk_3` FOREIGN KEY (`cita_id`) REFERENCES `citas` (`id`) ON DELETE SET NULL;

--
-- Filtros para la tabla `horarios_medico`
--
ALTER TABLE `horarios_medico`
  ADD CONSTRAINT `horarios_medico_ibfk_1` FOREIGN KEY (`medico_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE;

--
-- Filtros para la tabla `ordenes`
--
ALTER TABLE `ordenes`
  ADD CONSTRAINT `fk_ordenes_paciente` FOREIGN KEY (`paciente_id`) REFERENCES `pacientes` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
