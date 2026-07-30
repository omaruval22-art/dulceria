<?php
// Inicialización del búfer de salida para control anti-caché
ob_start();
//1: INICIALIZACIÓN Y CONFIGURACIÓN DE LA SESIÓN SERVIDOR
// 1.1 Comprueba si existe una sesión activa; si no hay ninguna, la inicia.
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
// 2: CONTROL DE ACCESO Y AUTENTICACIÓN DE USUARIO
// 2.1 Verifica que el usuario tenga el código de identificación en sesión y el rol de 'administrador'.
if (!isset($_SESSION['codigo_personal']) || $_SESSION['rol'] !== 'administrador') {
    // Redirección inmediata por reemplazo de ubicación para no dejar rastro
    echo "<!DOCTYPE html>
    <html lang='es'>
    <head>
        <meta charset='UTF-8'>
        <script>window.location.replace('../index.html');</script>
    </head>
    <body></body>
    </html>";
    exit();
}
// DESHABILITAR CACHÉ DEL NAVEGADOR
header("Cache-Control: no-cache, no-store, must-revalidate"); // HTTP 1.1
header("Pragma: no-cache"); // HTTP 1.0
header("Expires: 0"); // Proxies
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <!-- 4: METADATOS DEL DOCUMENTO Y RECURSOS EXTERNOS-->
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <!-- 4.1 Metaetiquetas HTTP-Equiv para reforzar las directivas anti-caché en el navegador -->
    <meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate">
    <meta http-equiv="Pragma" content="no-cache">
    <meta http-equiv="Expires" content="0">
    <title>Panel Administrador - HoneyDukes</title>
    <!-- 4.2 Carga de fuentes tipográficas (Google Fonts), hoja de iconos (FontAwesome) y estilos CSS locales -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link rel="stylesheet" href="../css/estilos.css">
    <!-- Estilos Internos Personalizados -->
    <style>
        .card-icon .fa-cash-register,
        .card-icon .fa-history,
        .card-icon .fa-users,
        .card-icon .fa-candy-cane { 
            color: #d63384; 
        }
    </style>
</head>
<body>
    <!-- 5: ESTRUCTURA DE LA INTERFAZ DE USUARIO (HTML) -->
    <div class="panel-wrapper">
        <div class="panel-container">
            <!-- 5.1 Logotipo principal del sistema (Integrado dentro del layer) -->
            <img src="../img/logo.png" alt="HoneyDukes Logo" class="logo">
            <!-- 5.2 Encabezado del panel y renderizado de la identidad del usuario logueado -->
            <div class="panel-header">
                <h2>Panel de Administración - HoneyDukes</h2>
                <p class="welcome-text">
                    Bienvenido(a), 
                    <span id="admin-name">
                        <?php echo htmlspecialchars($_SESSION['nombre'] ?? $_SESSION['nombre_usuario'] ?? 'Administrador'); ?>
                    </span>
                </p>
                <span class="badge badge-admin">Rol: Administrador</span>
            </div>
            <!-- 5.3 Menú de accesos directos a los módulos administrativos -->
            <div class="menu-grid">
                <!-- Tarjeta 1: Punto de Venta / Caja -->
                <a href="ventas.php" class="menu-card">
                    <div class="card-icon"><i class="fas fa-cash-register"></i></div>
                    <h3>Realizar Venta</h3>
                    <p>Módulo de caja y cobro a clientes</p>
                </a>
                <!-- Tarjeta 2: Historial y Gestión de Ventas -->
                <a href="gestion_ventas.php" class="menu-card">
                    <div class="card-icon"><i class="fas fa-history"></i></div>
                    <h3>Gestionar Ventas</h3>
                    <p>Historial, folios mensuales y tickets</p>
                </a>
                <!-- Tarjeta 3: Administración de Empleados -->
                <a href="gestion_personal.php" class="menu-card">
                    <div class="card-icon"><i class="fas fa-users"></i></div>
                    <h3>Gestionar Personal</h3>
                    <p>Altas, turnos y PINs de empleados</p>
                </a>
                <!-- Tarjeta 4: Catálogo e Inventarios -->
                <a href="gestion_productos.php" class="menu-card">
                    <div class="card-icon"><i class="fas fa-candy-cane"></i></div>
                    <h3>Gestionar Productos</h3>
                    <p>Precios, SKU, catálogo y stock</p>
                </a>
            </div>
            <!-- 5.4 Enlace para finalización de sesión (Integrado dentro del layer) -->
            <a href="../logout.php" class="btn-logout" id="logoutBtn" style="margin-top: 30px;">
                <i class="fas fa-sign-out-alt"></i> Cerrar Sesión
            </a>
        </div>
    </div>
    <!-- 6: MECANISMOS DE SEGURIDAD Y CONTROL DE NAVEGACIÓN (JAVASCRIPT) -->
    <script>
        (function () {
            // --- 6.1 BLOQUEO Y CONGELACIÓN DE HISTORIAL (FLECHAS ATRÁS / ADELANTE) ---
            function congelarHistorial() {
                window.history.pushState(null, "", window.location.href);
            }
            congelarHistorial();
            window.addEventListener('popstate', function () {
                congelarHistorial();
                window.location.reload(true);
            });
            // --- 6.2 PREVENCIÓN DE VISTAS CACHEADAS (BFCACHE / BACK-FORWARD CACHE) ---
            window.addEventListener('pageshow', function (event) {
                const navEntries = performance.getEntriesByType('navigation');
                const fueUsoDeFlechas = navEntries.length > 0 && navEntries[0].type === 'back_forward';
                if (event.persisted || fueUsoDeFlechas) {
                    window.location.replace(window.location.href);
                }
            });
            // --- 6.3 BLOQUEO DE ATAJOS DE TECLADO DE NAVEGACIÓN ---
            document.addEventListener('keydown', function (e) {
                if (e.altKey && (e.key === 'ArrowLeft' || e.key === 'ArrowRight')) {
                    e.preventDefault();
                }
                if (e.key === 'Backspace') {
                    const target = e.target;
                    const esCampoTexto = target.tagName === 'INPUT' || 
                                         target.tagName === 'TEXTAREA' || 
                                         target.isContentEditable;
                    if (!esCampoTexto) {
                        e.preventDefault();
                    }
                }
            });
            // --- 6.4 MANEJO DE CIERRE DE SESIÓN SEGURO ---
            const logoutBtn = document.getElementById('logoutBtn');
            if (logoutBtn) {
                logoutBtn.addEventListener('click', function(e) {
                    e.preventDefault(); 
                    if (confirm("¿Está seguro de que desea cerrar su sesión actual?")) {
                        window.location.replace("../logout.php");
                    }
                });
            }
        })();
    </script>
</body>
</html>
<?php
// Vaciado del búfer de salida al finalizar el renderizado
ob_end_flush();
?>