<?php
// DESTRUCCIÓN COMPLETA DE SESIÓN EN EL SERVIDOR
session_start();
$_SESSION = array();
// Eliminamos la cookie de sesión del navegador
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(), 
        '', 
        time() - 42000,
        $params["path"], 
        $params["domain"],
        $params["secure"], 
        $params["httponly"]
    );
}
// Destrucción física de la sesión
session_destroy();
// DESHABILITAR CACHÉ DEL NAVEGADOR
header("Cache-Control: no-cache, no-store, must-revalidate"); // HTTP 1.1
header("Pragma: no-cache"); // HTTP 1.0
header("Expires: 0"); // Proxies
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Cerrando Sesión...</title>
    <script>
        // BORRADO DE PANELES EN EL HISTORIAL DEL NAVEGADOR
        // Reemplaza la vista del panel por el index, haciendo imposible regresar
        window.location.replace("index.html");
    </script>
</head>
<body></body>
</html>