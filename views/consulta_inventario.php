<?php
// Inicialización del búfer de salida para control anti-caché
ob_start();
//1: CONFIGURACIÓN Y REPORTE DE ERRORES
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
// 2: GESTIÓN DE SESIÓN
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$rol_usuario = $_SESSION['rol'] ?? 'empleado'; 
// 3: DESHABILITAR CACHÉ DEL NAVEGADOR
header("Cache-Control: no-cache, no-store, must-revalidate"); // HTTP 1.1
header("Pragma: no-cache"); // HTTP 1.0
header("Expires: 0"); // Proxies
// 4: CONEXIÓN A BASE DE DATOS
require_once dirname(__DIR__) . "/conexion.php";
// 5: CONSULTA DE PRODUCTOS
$query_productos = "SELECT sku, nombre, descripcion, precio, cantidad, tipo, imagen FROM productos";
$result_productos = $conexion->query($query_productos);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0"> 
    <meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate">
    <meta http-equiv="Pragma" content="no-cache">
    <meta http-equiv="Expires" content="0">
    <title>Consulta de Inventario - HoneyDukes</title>
    <!-- Fuentes e Iconos -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <!-- Hoja de estilos global (Ruta corregida subiendo un nivel) -->
    <link rel="stylesheet" href="../css/estilos.css"> 
</head>
<body class="crud-view-bg">
    <div class="crud-wrapper">
        <!-- Contenedor estilo Panel -->
        <div class="crud-container">
            <!-- Navegación superior (Integrada dentro del layer) -->
            <div class="crud-navigation">
                <a href="<?php echo ($rol_usuario === 'administrador') ? 'admin.php' : 'operador.php'; ?>" class="btn-back">
                    <i class="fas fa-arrow-left"></i> Volver al Panel
                </a>
            </div>
            <!-- Encabezado -->
            <div class="crud-header">
                <div>
                    <h2><i class="fas fa-boxes" style="color: #d63384; margin-right: 8px;"></i> Consulta de Inventario</h2>
                    <p class="welcome-text">Consulta las existencias y detalles del catálogo actual.</p>
                </div>
                <div>
                    <span class="badge <?php echo ($rol_usuario === 'administrador') ? 'badge-admin' : 'badge-operador'; ?>">
                        Rol: <?php echo ucfirst($rol_usuario); ?>
                    </span>
                </div>
            </div>
            <!-- Buscador en tiempo real -->
            <div class="search-container">
                <i class="fas fa-search search-icon-inside"></i>
                <input type="text" id="inputBuscar" class="search-input" placeholder="Buscar por nombre, SKU o tipo..." onkeyup="filtrarProductos()">
            </div>
            <!-- Distribución en 2 columnas -->
            <div class="modulo-layout">
                <!-- Columna Tabla -->
                <div class="columna-tabla">
                    <table class="crud-table" id="tablaProductos">
                        <thead>
                            <tr>
                                <th style="text-align: center;">Imagen</th>
                                <th>SKU</th>
                                <th>Nombre</th>
                                <th>Precio</th>
                                <th>Existencias</th>
                                <th>Estado</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($result_productos && $result_productos->num_rows > 0): 
                                while($row = $result_productos->fetch_assoc()): 
                                    // Evaluación de Stock
                                    $cantidad = (int)$row['cantidad'];
                                    if ($cantidad === 0) {
                                        $clase_stock = "stock-agotado";
                                        $texto_stock = "Agotado";
                                    } elseif ($cantidad <= 5) {
                                        $clase_stock = "stock-critico";
                                        $texto_stock = "Bajo Stock";
                                    } else {
                                        $clase_stock = "stock-disponible";
                                        $texto_stock = "Disponible";
                                    }
                                    $ruta_imagen = (!empty($row['imagen']) && $row['imagen'] !== 'logo.png') 
                                        ? "../img/productos/" . $row['imagen'] 
                                        : "../img/logo.png";
                                    // Codificación segura para HTML y JavaScript
                                    $json_producto = htmlspecialchars(json_encode($row, JSON_HEX_APOS | JSON_HEX_QUOT), ENT_QUOTES, 'UTF-8');
                                ?>
                                <!-- Fila interactiva con paso de datos mediante data-atributo -->
                                <tr class="fila-producto" data-producto='<?php echo $json_producto; ?>' onclick="mostrarVistaPrevia(this)">
                                    <td style="text-align: center;">
                                        <img src="<?php echo htmlspecialchars($ruta_imagen); ?>" alt="<?php echo htmlspecialchars($row['nombre']); ?>" class="img-tabla-producto">
                                    </td>
                                    <td><strong><?php echo htmlspecialchars($row['sku']); ?></strong></td>
                                    <td class="nombre-producto"><?php echo htmlspecialchars($row['nombre']); ?></td>
                                    <td>$<?php echo number_format($row['precio'], 2); ?></td>
                                    <td><?php echo $cantidad; ?> uds.</td>
                                    <td>
                                        <span class="badge-stock <?php echo $clase_stock; ?>">
                                            <?php echo $texto_stock; ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endwhile; else: ?>
                                <tr><td colspan="6" style="text-align:center;">No hay productos registrados en el inventario.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
                <!-- Columna Previsualización Lateral -->
                <div class="columna-previa">
                    <h3>Detalles del Producto</h3>
                    <div class="preview-box">
                        <img id="prevImg" src="../img/logo.png" alt="Logo de Dulcería">
                    </div>
                    <div class="preview-info">
                        <p><strong>SKU:</strong> <span id="prevSKU">---</span></p>
                        <p><strong>Nombre:</strong> <span id="prevNombre">Selecciona un producto</span></p>
                        <p><strong>Descripción:</strong> <span id="prevDescripcion">---</span></p>
                        <p><strong>Precio:</strong> <span id="prevPrecio">---</span></p>
                        <p><strong>Stock Actual:</strong> <span id="prevStock">---</span></p>
                        <p><strong>Tipo:</strong> <span id="prevTipo">---</span></p>
                    </div>
                </div>

            </div>
        </div>
    </div>
    <!-- Script de interactividad -->
    <script>
        (function () {
            // Anular navegación mediante historial y forzar recarga de página limpia
            function prevenirNavegacionHistorial() {
                window.history.pushState(null, "", window.location.href);
            }
            prevenirNavegacionHistorial();
            window.addEventListener('popstate', function () {
                prevenirNavegacionHistorial();
                window.location.reload(true);
            });
            // Refresco e invalidación de caché si se detecta acceso desde el historial (flechas)
            window.addEventListener('pageshow', function (event) {
                const navEntries = performance.getEntriesByType('navigation');
                if (event.persisted || (navEntries.length > 0 && navEntries[0].type === 'back_forward')) {
                    window.location.replace(window.location.href);
                }
            });
            // Bloqueo de atajos de teclado para navegación hacia atrás/adelante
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
        })();
        // Filtro en tiempo real por Nombre o SKU
        function filtrarProductos() {
            const textoBuscar = document.getElementById('inputBuscar').value.toLowerCase().trim();
            const filas = document.getElementsByClassName('fila-producto');
            for (let i = 0; i < filas.length; i++) {
                const celdaNombre = filas[i].getElementsByClassName('nombre-producto')[0];
                const celdaSKU = filas[i].getElementsByTagName('td')[1];
                if (celdaNombre && celdaSKU) {
                    const textoFila = (celdaNombre.innerText + " " + celdaSKU.innerText).toLowerCase();
                    filas[i].style.display = (textoFila.indexOf(textoBuscar) > -1) ? "" : "none";
                }
            }
        }
        // Mostrar previsualización del producto seleccionado
        function mostrarVistaPrevia(filaElemento) {
            try {
                const prod = JSON.parse(filaElemento.getAttribute('data-producto'));
                document.getElementById('prevSKU').innerText = prod.sku || '---';
                document.getElementById('prevNombre').innerText = prod.nombre || '---';
                document.getElementById('prevDescripcion').innerText = prod.descripcion || 'Sin descripción disponible.';
                document.getElementById('prevPrecio').innerText = `$${parseFloat(prod.precio || 0).toFixed(2)}`;
                document.getElementById('prevStock').innerText = `${prod.cantidad || 0} unidades`;
                document.getElementById('prevTipo').innerText = (prod.tipo || 'General').toUpperCase();
                const prevImg = document.getElementById('prevImg');
                prevImg.src = (prod.imagen && prod.imagen !== 'logo.png') 
                    ? `../img/productos/${prod.imagen}` 
                    : `../img/logo.png`;
            } catch (error) {
                console.error("Error al procesar la vista previa:", error);
            }
        }
    </script>
</body>
</html>
<?php 
if (isset($conexion)) { 
    $conexion->close(); 
} 
// Vaciado del búfer de salida al finalizar el renderizado
ob_end_flush();
?>