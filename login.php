<?php
// 1: CONFIGURACIÓN DE ERRORES Y DEPENDENCIAS
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
require_once __DIR__ . "/conexion.php";
// 2: PROCESAMIENTO Y VALIDACIÓN DE DATOS
if ($_SERVER["REQUEST_METHOD"] == "POST") { 
    $rol_seleccionado = $_POST['rol'] ?? '';
    $pin_ingresado    = $_POST['pin'] ?? '';
    // Consulta preparada contra la Base de Datos
    $stmt = $conexion->prepare("SELECT * FROM personal WHERE rol = ? AND pin = ?");
    $stmt->bind_param("ss", $rol_seleccionado, $pin_ingresado);
    $stmt->execute();
    $resultado = $stmt->get_result();
    // 3: AUTENTICACIÓN Y APERTURA DE SESIÓN
    if ($resultado->num_rows > 0) {
        $usuario = $resultado->fetch_assoc(); 
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        // Asignación de variables globales de sesión
        $_SESSION['codigo_personal'] = $usuario['codigo_personal'];
        $_SESSION['nombre_usuario']  = $usuario['nombre'] . ' ' . $usuario['apellido'];
        $_SESSION['rol']             = strtolower($usuario['rol']);
        // Determinación de la vista de destino según el rol
        $destino = ($_SESSION['rol'] == 'administrador') ? "views/admin.php" : "views/operador.php";
        // 4: REDIRECCIÓN POR REEMPLAZO (ELIMINA EL HISTORIAL)
        header("Cache-Control: no-cache, no-store, must-revalidate");
        header("Pragma: no-cache");
        header("Expires: Mon, 26 Jul 1997 05:00:00 GMT");
        echo "<!DOCTYPE html>
        <html lang='es'>
        <head>
            <meta charset='UTF-8'>
            <script>
                window.location.replace('{$destino}');
            </script>
        </head>
        <body></body>
        </html>";
        exit();
    } else {
        // 5: MANEJO DE CREDENCIALES INVÁLIDAS
        header("Cache-Control: no-cache, no-store, must-revalidate");
        echo "<!DOCTYPE html>
        <html lang='es'>
        <head>
            <meta charset='UTF-8'>
            <script>
                window.location.replace('index.html?error=1');
            </script>
        </head>
        <body></body>
        </html>";
        exit();
    }
}
?>