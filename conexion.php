<?php
// 1. CONFIGURACIÓN DE PARÁMETROS DE BASE DE DATOS
$host = "localhost";
$user = "dulceria_conx"; // El usuario de tu script SQL
$pass = "0000";          // La contraseña de tu script SQL
$db   = "dulceria_db";
// 2. INICIALIZACIÓN DE LA CONEXIÓN (MÉTODO MYSQLI)
$conexion = new mysqli($host, $user, $pass, $db);
// 3. VALIDACIÓN Y CONTROL DE ERRORES DE CONEXIÓN
if ($conexion->connect_error) {
    die("Error crítico de conexión a la base de datos: " . $conexion->connect_error);
}
// 4. CONFIGURACIÓN DEL JUEGO DE CARACTERES (SOPORTE UTF-8 ENRIQUECIDO)
$conexion->set_charset("utf8mb4");