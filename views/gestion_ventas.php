<?php
/* 1: CONFIGURACIÓN DE ERRORES, SESIÓN Y BLOQUEO DE SEGURIDAD */
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
session_start();
// DESHABILITAR CACHÉ DEL NAVEGADOR
header("Cache-Control: no-cache, no-store, must-revalidate"); // HTTP 1.1
header("Pragma: no-cache"); // HTTP 1.0
header("Expires: 0"); // Proxies
// --- BLOQUEO DE SEGURIDAD ---
// Verificar si existe una sesión activa. Si no, redirigir al login.
if (!isset($_SESSION['codigo_personal'])) {
    header("Location: ../login.php?error=sesion_requerida");
    exit();
}
// Variables de sesión del usuario autenticado
$codigo_personal = (int)$_SESSION['codigo_personal']; 
$rol_usuario     = $_SESSION['rol'] ?? 'empleado'; 
/* 2: CONEXIÓN A LA BASE DE DATOS */
require_once dirname(__DIR__) . "/conexion.php";
/* 3: PROCESAMIENTO DE TRANSACCIÓN DE VENTA (POST) */
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['accion']) && $_POST['accion'] === 'crear_venta') { 
    $id_producto     = (int)($_POST['id_producto'] ?? 0);
    $cantidad_venta = (int)($_POST['cantidad'] ?? 0);
    if ($id_producto > 0 && $cantidad_venta > 0) {
        // 1. Obtener datos actuales del producto para validación de stock y precios
        $stmt_prod = $conexion->prepare("SELECT cantidad, precio, nombre FROM productos WHERE id_producto = ?");
        $stmt_prod->bind_param("i", $id_producto);
        $stmt_prod->execute();
        $res_prod_data = $stmt_prod->get_result()->fetch_assoc();
        $stmt_prod->close();
        if ($res_prod_data) {
            $stock_actual    = (int)$res_prod_data['cantidad'];
            $precio_unitario = (float)$res_prod_data['precio'];
            // Cálculos financieros e impuestos
            $monto_total   = $precio_unitario * $cantidad_venta;
            $subtotal_neto = $monto_total / 1.16;
            $iva_calculado = $monto_total - $subtotal_neto;
            // Generación de Folio Único
            $folio_unico = "FL-" . date('Ymd') . "-" . strtoupper(substr(md5(uniqid(mt_rand(), true)), 0, 5));
            // Validar que exista inventario suficiente
            if ($stock_actual >= $cantidad_venta) {
                // Iniciar transacción ACID
                $conexion->begin_transaction();
                try {
                    // A) Inserción en la cabecera de la venta (Tabla: ventas)
                    $stmt_v = $conexion->prepare("INSERT INTO ventas (folio, cantidad, precio, iva, monto_total, codigo_personal) VALUES (?, ?, ?, ?, ?, ?)");
                    $stmt_v->bind_param("sidddi", $folio_unico, $cantidad_venta, $subtotal_neto, $iva_calculado, $monto_total, $codigo_personal);
                    $stmt_v->execute();
                    $id_venta_generada = $conexion->insert_id;
                    $stmt_v->close();
                    // B) Inserción en el desglose del producto (Tabla: detalle_venta)
                    $stmt_d = $conexion->prepare("INSERT INTO detalle_venta (id_venta, id_producto, cantidad, precio_unitario, subtotal) VALUES (?, ?, ?, ?, ?)");
                    $stmt_d->bind_param("iiidd", $id_venta_generada, $id_producto, $cantidad_venta, $precio_unitario, $monto_total);
                    $stmt_d->execute();
                    $stmt_d->close();
                    // C) Descuento del stock en el inventario (Tabla: productos)
                    $nuevo_stock = $stock_actual - $cantidad_venta;
                    $stmt_u = $conexion->prepare("UPDATE productos SET cantidad = ? WHERE id_producto = ?");
                    $stmt_u->bind_param("ii", $nuevo_stock, $id_producto);
                    $stmt_u->execute();
                    $stmt_u->close();
                    // Confirmar todos los cambios si no hubo errores
                    $conexion->commit();
                } catch (Exception $e) {
                    // Revertir cambios en caso de fallo
                    $conexion->rollback();
                }
            }
        }
    }
    // Redirección Patrón PRG (Post/Redirect/Get) para evitar reenvíos de formulario
    header("Location: gestion_ventas.php");
    exit();
}
/* 4: CONSULTAS DE DATOS PARA LA INTERFAZ*/
// 1. Cargar productos activos con inventario disponible
$productos_select = [];
$res_prod = $conexion->query("SELECT id_producto, sku, nombre, precio, cantidad FROM productos WHERE cantidad > 0");
if ($res_prod) {
    while ($p = $res_prod->fetch_assoc()) {
        $productos_select[] = $p;
    }
}
// 2. Consulta histórica de ventas integrando tablas relacionales
$query_ventas = "SELECT 
                    v.id_venta, v.folio, v.fecha, v.monto_total, v.iva, v.precio AS subtotal_cabecera,
                    dv.cantidad, dv.precio_unitario,
                    p.sku, p.nombre, p.descripcion, p.imagen,
                    per.nombre AS nombre_empleado, per.apellido AS apellido_empleado
                 FROM ventas v
                 JOIN detalle_venta dv ON v.id_venta = dv.id_venta
                 JOIN productos p ON dv.id_producto = p.id_producto
                 JOIN personal per ON v.codigo_personal = per.codigo_personal
                 ORDER BY v.fecha DESC";
$result_ventas = $conexion->query($query_ventas);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <!-- 5: CABECERA HTML Y VÍNCULO A ESTILOS GLOBALES -->
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <!-- ETIQUETAS META PARA PREVENIR EL ALMACENAMIENTO EN CACHÉ -->
    <meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate">
    <meta http-equiv="Pragma" content="no-cache">
    <meta http-equiv="Expires" content="0">
    <title>Módulo de Ventas - HoneyDukes</title>
    <!-- FUENTES Y FUENTE DE ICONOS -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <!-- HOJA DE ESTILOS EXTERNA PRINCIPAL -->
    <link rel="stylesheet" href="../css/estilos.css">
</head>
<body>
    <div class="crud-wrapper">
        <div class="crud-container">
            <!-- ENCABEZADO SUPERIOR CON LOGO Y NAVEGACIÓN UNIFICADA -->
            <div class="crud-header-top">
                <a href="admin.php" class="btn-back"><i class="fas fa-arrow-left"></i> Volver al Panel</a>
            </div>
            <div class="crud-header">
                <h2><i class="fas fa-shopping-bag" style="color: #d63384; margin-right: 10px;"></i> Historial de Ventas</h2>
            </div>
            <!-- FILTRO DE BÚSQUEDA DINÁMICO -->
            <div class="search-container">
                <i class="fas fa-search search-icon-inside"></i>
                <input type="text" id="inputBuscar" class="search-input" placeholder="Buscar por Folio o Nombre..." onkeyup="filtrarVentas()">
            </div>
            <div class="modulo-layout">
                <!-- 6: TABLA DE HISTORIAL DE VENTAS -->
                <div class="columna-tabla">
                    <table class="crud-table" id="tablaVentas">
                        <thead>
                            <tr>
                                <th>Folio / Ticket</th>
                                <th>Fecha y Hora</th>
                                <th>Dulce Vendido</th>
                                <th>Cantidad</th>
                                <th>Total (c/IVA)</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($result_ventas && $result_ventas->num_rows > 0): 
                                while($row = $result_ventas->fetch_assoc()): ?>
                                <tr class="fila-venta" onclick='mostrarDetalleVenta(<?php echo json_encode($row, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>)'>
                                    <td><strong><?php echo htmlspecialchars($row['folio']); ?></strong></td>
                                    <td><?php echo date('d/m/Y h:i A', strtotime($row['fecha'])); ?></td>
                                    <td class="nombre-articulo"><?php echo htmlspecialchars($row['nombre']); ?></td>
                                    <td><?php echo $row['cantidad']; ?> pzas.</td>
                                    <td><strong>$<?php echo number_format($row['monto_total'], 2); ?></strong></td>
                                </tr>
                                <?php endwhile; else: ?>
                                <tr>
                                    <td colspan="5" style="text-align:center;">No hay registros de ventas en la base de datos.</td>
                                </tr>
                                <?php endif; ?>
                        </tbody>
                    </table>
                </div>
                <!-- 7: PANEL LATERAL DE DETALLE -->
                <div class="columna-previa">
                    <h3>Detalle de Venta</h3>
                    <div class="preview-box">
                        <img id="detImg" src="../img/logo.png" alt="Miniatura">
                    </div>
                    <div class="preview-info">
                        <p><strong>Folio:</strong> <span id="detFolio">---</span></p>
                        <p><strong>Fecha:</strong> <span id="detFecha">---</span></p>
                        <p><strong>Atendió:</strong> <span id="detAtendio">---</span></p>
                        <p><strong>SKU:</strong> <span id="detSKU">---</span></p>
                        <p><strong>Descripción:</strong> <span id="detDesc">Selecciona una fila para desplegar el desglose fiscal.</span></p>
                        <p><strong>Precio U.:</strong> <span id="detPrecioU">---</span></p>
                        <p><strong>Subtotal:</strong> <span id="detSubtotal">---</span></p>
                        <p><strong>IVA (16%):</strong> <span id="detIva">---</span></p>
                        <div class="ticket-total">Total: <span id="detTotal">$0.00</span></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <!-- 8: MODAL PARA REGISTRO DE NUEVA VENTA-->
    <div id="ventaModal" class="modal-layer">
        <div class="modal-content">
            <div class="modal-header">
                <h3><i class="fas fa-cart-plus" style="color:#d63384;"></i> Registrar Venta Directa</h3>
                <button class="close-btn" onclick="closeModal()">&times;</button>
            </div>
            <form action="gestion_ventas.php" method="POST">
                <input type="hidden" name="accion" value="crear_venta">
                <div class="form-group">
                    <label for="selectProducto">Seleccionar Producto</label>
                    <select id="selectProducto" name="id_producto" required onchange="actualizarInfoProducto()">
                        <option value="" data-precio="0" data-stock="0">-- Selecciona un Dulce --</option>
                        <?php foreach($productos_select as $prod): ?>
                            <option value="<?php echo $prod['id_producto']; ?>" 
                                    data-precio="<?php echo $prod['precio']; ?>" 
                                    data-stock="<?php echo $prod['cantidad']; ?>">
                                <?php echo htmlspecialchars($prod['nombre']) . " (Stock: " . $prod['cantidad'] . " - $" . number_format($prod['precio'], 2) . ")"; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="inputCantidad">Cantidad a Vender</label>
                    <input type="number" id="inputCantidad" name="cantidad" min="1" required placeholder="0" oninput="calcularTotalVenta()">
                    <div id="infoStock" class="info-calculo" style="display:none;"></div>
                </div>
                <div class="form-group" style="margin-top: 10px;">
                    <label style="color:#212529;">Monto Total a Cobrar (IVA Inc.)</label>
                    <div style="font-size: 26px; font-weight: 700; color: #d63384;" id="boxTotalVenta">$0.00</div>
                </div>
                <div class="modal-actions">
                    <button type="button" class="btn-cancel" onclick="closeModal()">Cancelar</button>
                    <button type="submit" class="btn-save" id="btnSubmitVenta" disabled><i class="fas fa-check"></i> Concluir Venta</button>
                </div>
            </form>
        </div>
    </div>
    <!-- 9: SCRIPTS JAVASCRIPT-->
    <script>
        // DESHABILITAR Y BLOQUEAR LA NAVEGACIÓN MEDIANTE FLECHAS DEL NAVEGADOR
        history.pushState(null, null, location.href);
        window.onpopstate = function () {
            history.go(1);
        };
        const modal = document.getElementById('ventaModal');
        // Filtrado dinámico en la tabla de ventas
        function filtrarVentas() {
            const textoBuscar = document.getElementById('inputBuscar').value.toLowerCase();
            const filas = document.getElementsByClassName('fila-venta');
            for (let i = 0; i < filas.length; i++) {
                const celdaFolio = filas[i].getElementsByTagName('td')[0];
                const celdaNombre = filas[i].getElementsByClassName('nombre-articulo')[0];
                if (celdaFolio && celdaNombre) {
                    const stringFila = celdaFolio.innerText.toLowerCase() + " " + celdaNombre.innerText.toLowerCase();
                    filas[i].style.display = (stringFila.indexOf(textoBuscar) > -1) ? "" : "none";
                }
            }
        }
        // Renderizar desglose de la venta seleccionada en el panel lateral
        function mostrarDetalleVenta(v) {
            document.getElementById('detFolio').innerText = v.folio || '---';
            document.getElementById('detFecha').innerText = v.fecha || '---';
            document.getElementById('detAtendio').innerText = `${v.nombre_empleado || ''} ${v.apellido_empleado || ''}`.trim() || '---';
            document.getElementById('detSKU').innerText = v.sku || '---';
            document.getElementById('detDesc').innerText = v.descripcion || 'Sin descripción.';
            document.getElementById('detPrecioU').innerText = `$${parseFloat(v.precio_unitario || 0).toFixed(2)}`;
            document.getElementById('detSubtotal').innerText = `$${parseFloat(v.subtotal_cabecera || 0).toFixed(2)}`;
            document.getElementById('detIva').innerText = `$${parseFloat(v.iva || 0).toFixed(2)}`;
            document.getElementById('detTotal').innerText = `$${parseFloat(v.monto_total || 0).toFixed(2)}`;
            const detImg = document.getElementById('detImg');
            detImg.src = (v.imagen && v.imagen !== 'logo.png') ? `../img/productos/${v.imagen}` : `../img/logo.png`;
        }
        // Actualizar información de stock en el modal al elegir producto
        function actualizarInfoProducto() {
            const select = document.getElementById('selectProducto');
            const option = select.options[select.selectedIndex];
            const stock = parseInt(option.getAttribute('data-stock')) || 0;
            const infoStock = document.getElementById('infoStock');
            const inputCantidad = document.getElementById('inputCantidad');
            if (select.value !== "") {
                infoStock.style.display = "block";
                infoStock.innerText = `Inventario disponible: ${stock} pzas.`;
                inputCantidad.max = stock;
            } else {
                infoStock.style.display = "none";
            }
            calcularTotalVenta();
        }
        // Cálculo dinámico del total
        function calcularTotalVenta() {
            const select = document.getElementById('selectProducto');
            const option = select.options[select.selectedIndex];
            const precio = parseFloat(option.getAttribute('data-precio')) || 0;
            const stock = parseInt(option.getAttribute('data-stock')) || 0;
            const inputCant = document.getElementById('inputCantidad');
            let cantidad = parseInt(inputCant.value) || 0;
            const btn = document.getElementById('btnSubmitVenta');
            if (cantidad > stock) {
                alert("La cantidad ingresada supera las piezas en stock.");
                inputCant.value = stock;
                cantidad = stock;
            }
            const total = precio * cantidad;
            document.getElementById('boxTotalVenta').innerText = `$${total.toFixed(2)}`;
            btn.disabled = (cantidad <= 0 || select.value === "");
        }
        // Control del Modal (Abrir/Cerrar)
        function openModal() {
            document.getElementById('selectProducto').selectedIndex = 0;
            document.getElementById('inputCantidad').value = "";
            document.getElementById('boxTotalVenta').innerText = "$0.00";
            document.getElementById('infoStock').style.display = "none";
            document.getElementById('btnSubmitVenta').disabled = true;
            modal.style.display = 'flex';
        }
        function closeModal() { 
            modal.style.display = 'none'; 
        }
        window.onclick = function(event) { 
            if (event.target == modal) closeModal(); 
        }
    </script>
</body>
</html>
<?php 
/* 10: CIERRE DE CONEXIÓN */
if (isset($conexion)) { 
    $conexion->close(); 
} 
?>