<?php
/**
 * Funciones de validación agregadas a partir de la Tarea 1
 * (Análisis de fuentes de datos organizacionales):
 *   - R1: agenda (horario del médico + choques de hora)
 *   - R2: cédula ecuatoriana (identificador único de paciente)
 *
 * Incluir después de config/db.php cuando se necesite acceso a $pdo.
 */

/**
 * Valida una cédula ecuatoriana de persona natural con el algoritmo
 * oficial de módulo 10 (los dos primeros dígitos son la provincia,
 * 01-24, o 30 para extranjeros residentes).
 */
function cedulaValidaEcuador(string $cedula): bool {
    if (!preg_match('/^\d{10}$/', $cedula)) {
        return false;
    }
    $provincia = (int)substr($cedula, 0, 2);
    if (($provincia < 1 || $provincia > 24) && $provincia !== 30) {
        return false;
    }
    $tercerDigito = (int)$cedula[2];
    if ($tercerDigito > 6) { // 0-5 natural, 6 "régimen especial"; 7-9 son otros tipos de RUC
        return false;
    }
    $coef = [2,1,2,1,2,1,2,1,2];
    $total = 0;
    for ($i = 0; $i < 9; $i++) {
        $p = (int)$cedula[$i] * $coef[$i];
        if ($p >= 10) $p -= 9;
        $total += $p;
    }
    $residuo = $total % 10;
    $verificador = $residuo === 0 ? 0 : 10 - $residuo;
    return $verificador === (int)$cedula[9];
}

/** Edad en años a partir de una fecha de nacimiento ISO (YYYY-MM-DD). */
function edadDesde(string $fechaNacimientoIso): int {
    $hoy = new DateTime('today');
    $nac = new DateTime($fechaNacimientoIso);
    return $hoy->diff($nac)->y;
}

/** Nombre del día de la semana en español, tal como está en horarios_medico.dia_semana. */
function diaSemanaEs(string $fechaIso): string {
    $dias = ['Domingo','Lunes','Martes','Miércoles','Jueves','Viernes','Sábado'];
    return $dias[(int)date('w', strtotime($fechaIso))];
}

/**
 * Valida que una cita (nueva o editada) sea agendable:
 *  1. Debe caer dentro de algún horario de atención del médico ese día.
 *  2. No debe chocar con otra cita activa del mismo médico a la misma hora.
 *
 * Devuelve '' si todo está bien, o un mensaje de error listo para mostrar.
 */
function validarCita(PDO $pdo, int $medicoId, string $fecha, string $hora, ?int $citaIdExcluir = null): string {
    $dia = diaSemanaEs($fecha);
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM horarios_medico WHERE medico_id = ? AND dia_semana = ? AND ? >= hora_inicio AND ? < hora_fin');
    $stmt->execute([$medicoId, $dia, $hora, $hora]);
    if ((int)$stmt->fetchColumn() === 0) {
        return "El médico no atiende los {$dia} a esa hora, según su horario registrado.";
    }

    $sql = "SELECT COUNT(*) FROM citas WHERE medico_id = ? AND fecha = ? AND hora = ? AND estado <> 'cancelada'";
    $params = [$medicoId, $fecha, $hora];
    if ($citaIdExcluir !== null) {
        $sql .= ' AND id <> ?';
        $params[] = $citaIdExcluir;
    }
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    if ((int)$stmt->fetchColumn() > 0) {
        return 'Ya existe una cita de este médico a esa fecha y hora. Elige otro horario.';
    }

    return '';
}
