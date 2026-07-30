<?php
/* 1: VALIDACIÓN DE SESIÓN EN SERVIDOR Y CABECERAS ANTI-CACHÉ*/
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
// 1.1 Validar existencia de sesión activa y permisos correspondientes al rol
if (!isset($_SESSION['codigo_personal']) || ($_SESSION['rol'] !== 'empleado' && $_SESSION['rol'] !== 'operador')) {
    // Redirección inmediata mediante JavaScript para no dejar registro en el historial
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
    <!-- 2: METADATOS, RECURSOS EXTERNOS Y ESTILOS DEL PANEL-->
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <!-- Meta-tags anti-caché para cliente/navegador -->
    <meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate">
    <meta http-equiv="Pragma" content="no-cache">
    <meta http-equiv="Expires" content="0">
    <title>Panel Operador - HoneyDukes</title>
    <!-- Fuentes e Iconografía Externas -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <!-- Estilos Globales de la Aplicación -->
    <link rel="stylesheet" href="../css/estilos.css">
    <!-- Estilos Internos Personalizados (Unificados con Vista Admin) -->
    <style>
        /* Alineación de color con la vista de Admin (#d63384) */
        .card-icon .fa-cash-register,
        .card-icon .fa-boxes { 
            color: #d63384; 
        }
        .badge-operator {
            background-color: #d63384 !important; 
            color: #ffffff; 
            padding: 4px 10px; 
            border-radius: 12px; 
            font-size: 0.85rem;
        }
        .btn-logout i { 
            color: #dc3545; 
            margin-right: 8px; 
        }
        .menu-grid {
            display: grid; 
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); 
            gap: 20px;
        }
    </style>
</head>
<body>
    <!-- 3: ESTRUCTURA Y CONTENIDO PRINCIPAL DEL PANEL -->
    <div class="panel-wrapper">
        <div class="panel-container">
            <!-- Logotipo Corporativo (Integrado dentro del layer) -->
            <img src="../img/logo.png" alt="HoneyDukes Logo" class="logo">
            <!-- Encabezado del Panel e Información de Usuario -->
            <div class="panel-header">
                <h2>Panel de Operación - HoneyDukes</h2>
                <p class="welcome-text">
                    Bienvenido(a), 
                    <span id="operator-name">
                        <?php echo htmlspecialchars($_SESSION['nombre'] ?? $_SESSION['nombre_usuario'] ?? 'Operador / Empleado'); ?>
                    </span>
                </p>
                <span class="badge badge-operator">Rol: Operador</span>
            </div>
            <!-- Cuadrícula de Menú (Accesos Directos a Módulos Permitidos) -->
            <div class="menu-grid">
                <!-- Módulo 1: Ventas / Caja -->
                <a href="ventas.php" class="menu-card">
                    <div class="card-icon"><i class="fas fa-cash-register"></i></div>
                    <h3>Realizar Venta</h3>
                    <p>Módulo de caja y cobro rápido</p>
                </a>
                <!-- Módulo 2: Consulta de Catálogo e Inventario -->
                <a href="consulta_inventario.php" class="menu-card">
                    <div class="card-icon"><i class="fas fa-boxes"></i></div>
                    <h3>Consultar Inventario</h3>
                    <p>Ver precios, stock disponible y SKU</p>
                </a>
            </div>
            <!-- Botón de Cierre de Sesión (Integrado dentro del layer) -->
            <a href="../logout.php" class="btn-logout" id="logoutBtn" style="margin-top: 30px;">
                <i class="fas fa-sign-out-alt"></i> Cerrar Sesión
            </a>
        </div>
    </div>
    <!-- 4: CANDADOS DE SEGURIDAD Y BLOQUEO DE NAVEGACIÓN EN CLIENTE -->
    <script>
        (function () {
            // --- 4.1 BLOQUEO DE HISTORIAL (ATRAPA FLECHAS ATRÁS Y ADELANTE) ---
            function congelarHistorial() {
                window.history.pushState(null, "", window.location.href);
            }
            congelarHistorial();
            // Intercepta los eventos de navegación manual 
            window.addEventListener('popstate', function () {
                congelarHistorial();
                window.location.reload(true);
            });
            // --- 4.2 DETECTOR DE BFCACHE Y RECARGA FORZADA AL NAVEGAR ---
            window.addEventListener('pageshow', function (event) {
                const navEntries = performance.getEntriesByType('navigation');
                const fueUsoDeFlechas = navEntries.length > 0 && navEntries[0].type === 'back_forward';

                if (event.persisted || fueUsoDeFlechas) {
                    // Fuerza la reevaluación inmediata de la sesión PHP en el servidor sin usar caché
                    window.location.replace(window.location.href);
                }
            });
            // --- 4.3 BLOQUEO DE ATAJOS DE TECLADO ---
            document.addEventListener('keydown', function (e) {
                if (e.altKey && (e.key === 'ArrowLeft' || e.key === 'ArrowRight')) {
                    e.preventDefault();
                }
                if (e.key === 'Backspace') {
                    const target = e.target;
                    const esCampoTexto = target.tagName === 'INPUT' || target.tagName === 'TEXTAREA' || target.isContentEditable;
                    if (!esCampoTexto) {
                        e.preventDefault();
                    }
                }
            });
            // --- 4.4 CIERRE DE SESIÓN SEGURO Y LIMPIEZA DE RUTA ---
            const logoutBtn = document.getElementById('logoutBtn');
            if (logoutBtn) {
                logoutBtn.addEventListener('click', function(e) {
                    e.preventDefault(); 
                    if (confirm("¿Está seguro de que desea cerrar su sesión actual?")) {
                        // Reemplaza la entrada actual en la pila del historial impidiendo regresar
                        window.location.replace("../logout.php");
                    }
                });
            }
        })();
    </script>
</body>
</html>