<?php
/**
 * Conexión a la base de datos (PDO + MySQL).
 */
date_default_timezone_set('America/Guayaquil');

$DB_HOST = 'localhost';
$DB_NAME = 'oftalmovision';
$DB_USER = 'root';
$DB_PASS = '';

try {
    $pdo = new PDO(
        "mysql:host={$DB_HOST};dbname={$DB_NAME};charset=utf8mb4",
        $DB_USER,
        $DB_PASS,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );
    $pdo->exec("SET time_zone = '-05:00'");
} catch (PDOException $e) {
    die('Error de conexión con la base de datos: ' . $e->getMessage());
}