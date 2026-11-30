<?php
/**
 * Funciones de sesión y control de acceso.
 * Incluir SIEMPRE antes de imprimir cualquier HTML.
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function usuario_actual(): ?array {
    return $_SESSION['usuario'] ?? null;
}

function esta_autenticado(): bool {
    return isset($_SESSION['usuario']);
}

/** Corta la ejecución y redirige al login si no hay sesión. */
function requerir_login(): void {
    if (!esta_autenticado()) {
        header('Location: ' . url('login.php'));
        exit;
    }
}

/** Corta la ejecución si el rol de la sesión no está permitido. */
function requerir_rol(string ...$roles): void {
    requerir_login();
    if (!in_array($_SESSION['usuario']['rol'], $roles, true)) {
        http_response_code(403);
        die('No tienes permiso para ver esta página.');
    }
}

/** Calcula la ruta base (para que los enlaces funcionen entre /admin y /medico). */
function ruta_base(): string {
    return '/' . trim(dirname($_SERVER['SCRIPT_NAME'], 1), '/') . '/';
}

/** Igual que ruta_base() pero apuntando siempre a la raíz del proyecto. */
function url(string $path): string {
    // Sube un nivel desde /admin/ o /medico/ si hace falta
    $script = $_SERVER['SCRIPT_NAME'];
    $enSubcarpeta = (strpos($script, '/admin/') !== false || strpos($script, '/medico/') !== false);
    return ($enSubcarpeta ? '../' : '') . $path;
}

function esc(?string $s): string {
    return htmlspecialchars($s ?? '', ENT_QUOTES, 'UTF-8');
}

/** Formatea una fecha YYYY-MM-DD como "martes, 14 de octubre de 2026" sin depender de la extensión intl. */
function fechaLarga(string $fechaIso): string {
    $dias = ['Domingo','Lunes','Martes','Miércoles','Jueves','Viernes','Sábado'];
    $meses = ['','enero','febrero','marzo','abril','mayo','junio','julio','agosto','septiembre','octubre','noviembre','diciembre'];
    $ts = strtotime($fechaIso);
    return $dias[(int)date('w', $ts)] . ', ' . (int)date('j', $ts) . ' de ' . $meses[(int)date('n', $ts)] . ' de ' . date('Y', $ts);
}