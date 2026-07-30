<?php
/* 1: CONFIGURACIÓN INICIAL, CONTROL DE SESIÓN Y SEGURIDAD */
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
session_start();
if (!isset($_SESSION['codigo_personal'])) {
    header("Location: ../index.");
    exit();
}
$codigo_personal = (int)$_SESSION['codigo_personal'];
$rol_usuario     = $_SESSION['rol'] ?? 'empleado';
require_once dirname(__DIR__) . "/conexion.php";
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
if (!isset($_SESSION['turno_activo'])) {
    $_SESSION['turno_activo'] = false;
}
$mensaje_caja = "";
$tipo_alerta  = "info";
// DESHABILITAR CACHÉ DEL NAVEGADOR
header("Cache-Control: no-cache, no-store, must-revalidate"); // HTTP 1.1
header("Pragma: no-cache"); // HTTP 1.0
header("Expires: 0"); // Proxies
/* 2: PROCESAMIENTO DE ACCIONES POST (INICIO TURNO, CORTE Y VENTAS) */
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['accion'])) {
    $token_post = $_POST['csrf_token'] ?? '';
    if (!hash_equals($_SESSION['csrf_token'], $token_post)) {
        $mensaje_caja = "Error de validación de seguridad (CSRF Token inválido). Intente de nuevo.";
        $tipo_alerta  = "danger";
    } else {
        // 2.1 Iniciar Turno
        if ($_POST['accion'] === 'iniciar_turno') {
            $_SESSION['turno_activo'] = true;
            header("Location: ventas.php");
            exit();
        }
        // 2.2 Corte de Caja (Cerrar Turno)
        if ($_POST['accion'] === 'realizar_corte') {
            if ($_SESSION['turno_activo']) {
                $_SESSION['turno_activo'] = false;
                $mensaje_caja = "Corte de caja realizado con éxito. El turno ha sido cerrado correctamente.";
                $tipo_alerta  = "success";
            }
        }
        // 2.3 Procesar Venta POS con recálculo de precios SERVER-SIDE
        if ($_POST['accion'] === 'procesar_venta_pos' && $_SESSION['turno_activo']) {
            $carrito_json = $_POST['carrito_json'] ?? '[]';
            $items        = json_decode($carrito_json, true);
            if (json_last_error() !== JSON_ERROR_NONE) {
                $mensaje_caja = "Error al procesar la solicitud: La estructura del carrito no es válida.";
                $tipo_alerta  = "danger";
            } elseif (!empty($items) && is_array($items)) {
                $conexion->begin_transaction();
                $stmt_v = $stmt_check = $stmt_d = $stmt_u = null;  
                try {
                    $monto_total_venta     = 0.0;
                    $cantidad_total_items = 0;
                    $items_validados       = [];
                    $stmt_check = $conexion->prepare("SELECT id_producto, nombre, precio, cantidad FROM productos WHERE id_producto = ? FOR UPDATE");
                    foreach ($items as $it) {
                        $id_prod = (int)($it['id'] ?? 0);
                        $cant    = (int)($it['cantidad'] ?? 0);
                        if ($id_prod <= 0 || $cant <= 0) {
                            continue;
                        }
                        $stmt_check->bind_param("i", $id_prod);
                        $stmt_check->execute();
                        $res_check = $stmt_check->get_result()->fetch_assoc();
                        if (!$res_check) {
                            throw new Exception("El producto con ID {$id_prod} no existe en el catálogo.");
                        }
                        if ($res_check['cantidad'] < $cant) {
                            throw new Exception("Stock insuficiente para '{$res_check['nombre']}'. Disponible: {$res_check['cantidad']}");
                        }
                        $precio_real   = (float)$res_check['precio'];
                        $subtotal_item = round($precio_real * $cant, 2);
                        $monto_total_venta     += $subtotal_item;
                        $cantidad_total_items += $cant;
                        $items_validados[] = [
                            'id'       => $id_prod,
                            'cantidad' => $cant,
                            'precio'   => $precio_real,
                            'subtotal' => $subtotal_item
                        ];
                    }
                    if (empty($items_validados)) {
                        throw new Exception("No se enviaron productos válidos para procesar.");
                    }
                    $subtotal_neto = round($monto_total_venta / 1.16, 2);
                    $iva_calculado = round($monto_total_venta - $subtotal_neto, 2);
                    $folio_unico   = "FL-" . date('Ymd') . "-" . strtoupper(substr(md5(uniqid((string)mt_rand(), true)), 0, 5));
                    // Insertar Cabecera
                    $stmt_v = $conexion->prepare("INSERT INTO ventas (folio, cantidad, precio, iva, monto_total, codigo_personal) VALUES (?, ?, ?, ?, ?, ?)");
                    $stmt_v->bind_param("sidddi", $folio_unico, $cantidad_total_items, $subtotal_neto, $iva_calculado, $monto_total_venta, $codigo_personal);
                    $stmt_v->execute();
                    $id_venta_generada = $conexion->insert_id;
                    // Insertar Detalle y Actualizar Inventario
                    $stmt_d = $conexion->prepare("INSERT INTO detalle_venta (id_venta, id_producto, cantidad, precio_unitario, subtotal) VALUES (?, ?, ?, ?, ?)");
                    $stmt_u = $conexion->prepare("UPDATE productos SET cantidad = cantidad - ? WHERE id_producto = ?");
                    foreach ($items_validados as $it_v) {
                        $stmt_d->bind_param("iiidd", $id_venta_generada, $it_v['id'], $it_v['cantidad'], $it_v['precio'], $it_v['subtotal']);
                        $stmt_d->execute();
                        $stmt_u->bind_param("ii", $it_v['cantidad'], $it_v['id']);
                        $stmt_u->execute();
                    }
                    $stmt_check->close();
                    $stmt_v->close();
                    $stmt_d->close();
                    $stmt_u->close();
                    $conexion->commit();
                    $mensaje_caja = "Venta registrada con éxito. Folio: <strong>" . htmlspecialchars($folio_unico) . "</strong>";
                    $tipo_alerta  = "success";
                } catch (Exception $e) {
                    $conexion->rollback();
                    if ($stmt_check) $stmt_check->close();
                    if ($stmt_v) $stmt_v->close();
                    if ($stmt_d) $stmt_d->close();
                    if ($stmt_u) $stmt_u->close();
                    $mensaje_caja = "Ocurrió un error al procesar la venta: " . $e->getMessage();
                    $tipo_alerta  = "danger";
                }
            } else {
                $mensaje_caja = "El ticket no contiene productos válidos.";
                $tipo_alerta  = "warning";
            }
        }
    }
}
/* 3: CONSULTAS BD PARA CATÁLOGO, HISTORIAL Y MÉTRICAS */
$productos_catalogo = [];
$res_prod = $conexion->query("SELECT id_producto, sku, nombre, tipo, precio, cantidad FROM productos WHERE cantidad > 0 ORDER BY nombre ASC");
if ($res_prod) {
    while ($p = $res_prod->fetch_assoc()) { 
        $productos_catalogo[] = $p; 
    }
}
$query_ventas = "SELECT 
                    v.id_venta, v.folio, v.fecha, v.monto_total, v.iva, v.precio AS subtotal_cabecera,
                    per.nombre AS nombre_empleado, per.apellido AS apellido_empleado
                 FROM ventas v
                 JOIN personal per ON v.codigo_personal = per.codigo_personal
                 ORDER BY v.fecha DESC
                 LIMIT 100";
$result_ventas = $conexion->query($query_ventas);
$total_operaciones     = 0;
$monto_total_acumulado = 0.0;
$total_iva_acumulado   = 0.0;
$subtotal_acumulado    = 0.0;
if ($result_ventas) {
    $total_operaciones = $result_ventas->num_rows;
    while ($row_monto = $result_ventas->fetch_assoc()) {
        $monto_total_acumulado += (float)$row_monto['monto_total'];
        $total_iva_acumulado   += (float)$row_monto['iva'];
        $subtotal_acumulado    += (float)$row_monto['subtotal_cabecera'];
    }
    $result_ventas->data_seek(0);
}
$turno_activo = $_SESSION['turno_activo'];
// NORMALIZACIÓN Y CORRECCIÓN DEL ROL
$rol_evaluar = strtolower(trim((string)$rol_usuario));
if (in_array($rol_evaluar, ['admin', 'administrador', '1', 'gerente'], true)) {
    $destino_panel = 'admin.php';
} else {
    $destino_panel = 'operador.php';
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Punto de Venta y Caja - HoneyDukes</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link rel="stylesheet" href="../css/estilos.css">
    <style>
        .crud-container { background: #ffffff; border-radius: 12px; padding: 25px; box-shadow: 0 4px 15px rgba(0,0,0,0.05); border: 1px solid #e9ecef; }
        .crud-navigation { display: flex; justify-content: space-between; align-items: center; padding-bottom: 15px; margin-bottom: 20px; border-bottom: 1px solid #e9ecef; }
        .crud-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; }
        .crud-header h2 { font-weight: 600; color: #333; font-size: 22px; display: flex; align-items: center; gap: 10px; margin: 0; }
        .pos-grid { display: grid; grid-template-columns: 1.2fr 0.8fr; gap: 20px; margin-bottom: 25px; }
        @media (max-width: 992px) { .pos-grid { grid-template-columns: 1fr; } }
        .pos-card-box { background: #ffffff; border-radius: 12px; padding: 18px; border: 1px solid #e9ecef; box-shadow: 0 4px 10px rgba(0,0,0,0.03); }
        .pos-search-filters { display: flex; gap: 10px; margin-bottom: 15px; }
        .catalog-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(180px, 1fr)); gap: 12px; max-height: 420px; overflow-y: auto; padding-right: 5px; }
        .product-item-card { background: #f8f9fa; border: 1px solid #dee2e6; border-radius: 8px; padding: 12px; cursor: pointer; transition: all 0.2s ease; display: flex; flex-direction: column; justify-content: space-between; user-select: none; }
        .product-item-card:hover { border-color: #d63384; background: #fff; transform: translateY(-2px); box-shadow: 0 4px 8px rgba(214, 51, 132, 0.15); }
        .prod-type-tag { font-size: 10px; text-transform: uppercase; letter-spacing: 0.5px; background: #e9ecef; color: #495057; padding: 2px 6px; border-radius: 4px; align-self: flex-start; margin-bottom: 5px; }
        .ticket-table-wrapper { max-height: 250px; overflow-y: auto; margin-bottom: 15px; }
        .btn-cancel-item { background: #dc3545; color: white; border: none; border-radius: 4px; padding: 4px 8px; cursor: pointer; font-size: 12px; transition: background 0.2s ease; }
        .btn-cancel-item:hover { background: #bd2130; }
        .ticket-summary-box { background: #f8f9fa; border-radius: 8px; padding: 12px; margin-bottom: 15px; }
        .summary-row { display: flex; justify-content: space-between; margin-bottom: 6px; font-size: 14px; color: #495057; }
        .summary-row.total-row { font-size: 18px; font-weight: 700; color: #d63384; border-top: 1px solid #dee2e6; padding-top: 8px; margin-bottom: 0; }
        /* ALERTAS */
        .alert-box { padding: 12px 16px; border-radius: 8px; margin-bottom: 15px; font-size: 14px; display: flex; align-items: center; gap: 10px; }
        .alert-success { background-color: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .alert-danger  { background-color: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
        .alert-warning { background-color: #fff3cd; color: #856404; border: 1px solid #ffeeba; }
        .alert-info    { background-color: #d1ecf1; color: #0c5460; border: 1px solid #bee5eb; }
        /* ESTRUCTURA Y ESTILOS DEL MODAL */
        .modal-layer { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); justify-content: center; align-items: center; z-index: 1000; backdrop-filter: blur(2px); }
        .modal-layer.active { display: flex; }
        .modal-content { background: #fff; border-radius: 12px; width: 420px; max-width: 90%; padding: 24px; box-shadow: 0 10px 25px rgba(0,0,0,0.15); animation: fadeIn 0.2s ease-out; }
        .modal-header { display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid #e9ecef; padding-bottom: 12px; margin-bottom: 15px; }
        .modal-header h3 { font-size: 18px; margin: 0; color: #333; display: flex; align-items: center; gap: 8px; }
        .close-btn { background: transparent; border: none; font-size: 20px; color: #6c757d; cursor: pointer; transition: color 0.2s; }
        .close-btn:hover { color: #dc3545; }
        .form-group { margin-bottom: 15px; }
        .box-total-container { background: #f8f9fa; border: 1px dashed #ced4da; padding: 15px; border-radius: 8px; text-align: center; }
        .box-total-container label { font-size: 13px; color: #6c757d; text-transform: uppercase; letter-spacing: 0.5px; font-weight: 600; display: block; margin-bottom: 5px; }
        .box-total-text { font-size: 26px; font-weight: 700; color: #28a745; }
        /* BOTONES DEL MODAL Y VISTA POS */
        .btn-primary { background-color: #d63384; color: white; border: none; padding: 8px 16px; border-radius: 6px; font-weight: 500; cursor: pointer; display: inline-flex; align-items: center; gap: 8px; transition: background-color 0.2s; }
        .btn-primary:hover { background-color: #b8236b; }
        .btn-save { background-color: #28a745; color: white; border: none; padding: 8px 16px; border-radius: 6px; font-weight: 500; cursor: pointer; display: inline-flex; align-items: center; gap: 8px; transition: background-color 0.2s; }
        .btn-save:hover { background-color: #218838; }
        .btn-cancel { background-color: #6c757d; color: white; border: none; padding: 8px 16px; border-radius: 6px; font-weight: 500; cursor: pointer; transition: background-color 0.2s; }
        .btn-cancel:hover { background-color: #5a6268; }
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(-10px); }
            to { opacity: 1; transform: translateY(0); }
        }
    </style>
</head>
<body>
    <div class="crud-wrapper">
        <div class="crud-container">
            <!-- SECCIÓN DE NAVEGACIÓN -->
            <div class="crud-navigation">
                <a href="<?php echo htmlspecialchars($destino_panel); ?>" class="btn-back">
                    <i class="fas fa-arrow-left"></i> Volver al Panel
                </a>
            </div>
            <div class="crud-header">
                <h2><i class="fas fa-cash-register"></i> Punto de Venta y Caja</h2>
                <div>
                    <?php if (!$turno_activo): ?>
                        <form action="ventas.php" method="POST" style="margin:0;">
                            <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                            <input type="hidden" name="accion" value="iniciar_turno">
                            <button type="submit" class="btn-primary" style="background-color: #20c997; border-color: #20c997;">
                                <i class="fas fa-play-circle"></i> Iniciar Turno
                            </button>
                        </form>
                    <?php else: ?>
                        <button class="btn-primary" onclick="openModal('corteModal')">
                            <i class="fas fa-file-invoice-dollar"></i> Realizar Corte de Caja
                        </button>
                    <?php endif; ?>
                </div>
            </div>
            <?php if (!empty($mensaje_caja)): ?>
                <div class="alert-box alert-<?php echo $tipo_alerta; ?>">
                    <i class="fas <?php echo $tipo_alerta === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle'; ?>"></i>
                    <div><?php echo $mensaje_caja; ?></div>
                </div>
            <?php endif; ?>
            <!-- ESTADO 1: TURNO CERRADO -->
            <?php if (!$turno_activo): ?>
                <div class="alert-box alert-warning">
                    <i class="fas fa-exclamation-triangle"></i>
                    <div><strong>Turno Inactivo:</strong> Para comenzar a vender, haga clic en <strong>"Iniciar Turno"</strong>.</div>
                </div>
                <h3 style="margin-bottom: 12px; color: #495057;"><i class="fas fa-history"></i> Transacciones en Sistema</h3>
                <table class="crud-table">
                    <thead>
                        <tr>
                            <th>Folio / Ticket</th>
                            <th>Fecha y Hora</th>
                            <th>Atendió</th>
                            <th>Subtotal</th>
                            <th>IVA (16%)</th>
                            <th>Monto Total</th>
                            <th style="text-align: center;">Estado</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($result_ventas && $result_ventas->num_rows > 0): 
                            while ($row = $result_ventas->fetch_assoc()): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($row['folio']); ?></strong></td>
                                <td><?php echo date('d/m/Y h:i A', strtotime($row['fecha'])); ?></td>
                                <td><?php echo htmlspecialchars($row['nombre_empleado'] . ' ' . $row['apellido_empleado']); ?></td>
                                <td>$<?php echo number_format($row['subtotal_cabecera'], 2); ?></td>
                                <td>$<?php echo number_format($row['iva'], 2); ?></td>
                                <td><strong>$<?php echo number_format($row['monto_total'], 2); ?></strong></td>
                                <td style="text-align: center;">
                                    <span class="status-badge status-active">Cobrado</span>
                                </td>
                            </tr>
                            <?php endwhile; else: ?>
                            <tr><td colspan="7" style="text-align:center;">No hay registros de transacciones disponibles.</td></tr>
                            <?php endif; ?>
                    </tbody>
                </table>
            <!-- ESTADO 2: TURNO ACTIVO -->
            <?php else: ?>
                <div class="pos-grid">
                    <div class="pos-card-box">
                        <h3 style="margin-bottom: 12px; color: #495057;"><i class="fas fa-search"></i> Catálogo de Dulces</h3>
                        <div class="pos-search-filters">
                            <input type="text" id="inputBuscarNombre" class="search-input" placeholder="Buscar por nombre..." onkeyup="filtrarCatalogoPOS()">
                            <input type="text" id="inputBuscarTipo" class="search-input" placeholder="Buscar por tipo/categoría..." onkeyup="filtrarCatalogoPOS()">
                        </div>
                        <div class="catalog-grid" id="gridProductos">
                            <?php foreach ($productos_catalogo as $prod): ?>
                                <div class="product-item-card" 
                                     data-id="<?php echo $prod['id_producto']; ?>"
                                     data-nombre="<?php echo strtolower(htmlspecialchars($prod['nombre'])); ?>"
                                     data-tipo="<?php echo strtolower(htmlspecialchars($prod['tipo'] ?? 'general')); ?>"
                                     onclick="agregarAlTicketPorId(<?php echo $prod['id_producto']; ?>)">
                                    <div>
                                        <span class="prod-type-tag"><?php echo htmlspecialchars($prod['tipo'] ?? 'Dulces'); ?></span>
                                        <strong style="display:block; font-size:14px; color:#212529;"><?php echo htmlspecialchars($prod['nombre']); ?></strong>
                                    </div>
                                    <div style="margin-top: 10px; display:flex; justify-content:space-between; align-items:flex-end;">
                                        <span style="font-size:12px; color:#6c757d;">Stock: <?php echo $prod['cantidad']; ?></span>
                                        <strong style="font-size:15px; color:#d63384;">$<?php echo number_format($prod['precio'], 2); ?></strong>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <div class="pos-card-box">
                        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px;">
                            <h3 style="color: #495057; margin:0;"><i class="fas fa-receipt"></i> Ticket Actual</h3>
                            <button type="button" class="btn-cancel" onclick="vaciarTicket()" style="padding: 4px 8px; font-size: 12px;">
                                <i class="fas fa-trash-alt"></i> Limpiar Ticket
                            </button>
                        </div>
                        <div class="ticket-table-wrapper">
                            <table class="crud-table" style="font-size: 13px;">
                                <thead>
                                    <tr>
                                        <th>Producto</th>
                                        <th style="width: 70px;">Cant.</th>
                                        <th>Subtotal</th>
                                        <th style="text-align: center;">Quitar</th>
                                    </tr>
                                </thead>
                                <tbody id="bodyTicket">
                                    <tr><td colspan="4" style="text-align:center; color:#6c757d;">Selecciona productos del catálogo para vender.</td></tr>
                                </tbody>
                            </table>
                        </div>
                        <div class="ticket-summary-box">
                            <div class="summary-row">
                                <span>Subtotal:</span>
                                <span id="lblSubtotal">$0.00</span>
                            </div>
                            <div class="summary-row">
                                <span>IVA (16%):</span>
                                <span id="lblIva">$0.00</span>
                            </div>
                            <div class="summary-row total-row">
                                <span>TOTAL A COBRAR:</span>
                                <span id="lblTotal">$0.00</span>
                            </div>
                        </div>
                        <form action="ventas.php" method="POST" id="formProcesarVenta">
                            <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                            <input type="hidden" name="accion" value="procesar_venta_pos">
                            <input type="hidden" name="carrito_json" id="inputCarritoJson">
                            <button type="button" class="btn-save" style="width: 100%; justify-content: center; font-size: 16px; padding: 12px;" onclick="enviarVentaPOS()">
                                <i class="fas fa-cash-register"></i> Finalizar y Registrar Venta
                            </button>
                        </form>
                    </div>
                </div>
            <?php endif; ?>
            <div class="metrics-inline-container metrics-footer">
                <div class="metric-badge">
                    <i class="fas fa-receipt"></i>
                    <div class="metric-info">
                        <span class="metric-label">Tickets en Sistema</span>
                        <span class="metric-value"><?php echo $total_operaciones; ?></span>
                    </div>
                </div>
                <div class="metric-badge">
                    <i class="fas fa-file-invoice"></i>
                    <div class="metric-info">
                        <span class="metric-label">Subtotal Venta</span>
                        <span class="metric-value">$<?php echo number_format($subtotal_acumulado, 2); ?></span>
                    </div>
                </div>
                <div class="metric-badge">
                    <i class="fas fa-percentage"></i>
                    <div class="metric-info">
                        <span class="metric-label">IVA Recaudado</span>
                        <span class="metric-value">$<?php echo number_format($total_iva_acumulado, 2); ?></span>
                    </div>
                </div>
                <div class="metric-badge">
                    <i class="fas fa-piggy-bank"></i>
                    <div class="metric-info">
                        <span class="metric-label">Total Arqueo Día</span>
                        <span class="metric-value">$<?php echo number_format($monto_total_acumulado, 2); ?></span>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <!-- MODAL CORTE DE CAJA -->
    <div id="corteModal" class="modal-layer">
        <div class="modal-content">
            <div class="modal-header">
                <h3><i class="fas fa-calculator"></i> Confirmar Corte de Caja</h3>
                <button class="close-btn" onclick="closeModal('corteModal')">&times;</button>
            </div>
            <form action="ventas.php" method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                <input type="hidden" name="accion" value="realizar_corte">
                <div class="form-group">
                    <p style="font-size: 14px; color: #495057;">¿Deseas realizar el cierre de caja y finalizar el turno actual?</p>
                </div>
                <div class="form-group box-total-container">
                    <label>Total en Caja del Turno</label>
                    <div class="box-total-text">$<?php echo number_format($monto_total_acumulado, 2); ?></div>
                </div>
                <div class="modal-actions" style="display:flex; justify-content:flex-end; gap:10px; margin-top:15px;">
                    <button type="button" class="btn-cancel" onclick="closeModal('corteModal')">Cancelar</button>
                    <button type="submit" class="btn-save"><i class="fas fa-print"></i> Cerrar Turno</button>
                </div>
            </form>
        </div>
    </div>
    <script>
        const mapaProductos = <?php echo json_encode($productos_catalogo, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
        let ticketActual = [];
        function openModal(id) { document.getElementById(id).classList.add('active'); }
        function closeModal(id) { document.getElementById(id).classList.remove('active'); }
        function filtrarCatalogoPOS() {
            const filtroNombre = document.getElementById('inputBuscarNombre').value.toLowerCase().trim();
            const filtroTipo   = document.getElementById('inputBuscarTipo').value.toLowerCase().trim();
            const tarjetas     = document.querySelectorAll('#gridProductos .product-item-card');
            tarjetas.forEach(card => {
                const nombre = card.getAttribute('data-nombre') || '';
                const tipo   = card.getAttribute('data-tipo') || '';
                const cumpleNombre = nombre.indexOf(filtroNombre) > -1;
                const cumpleTipo   = tipo.indexOf(filtroTipo) > -1;
                card.style.display = (cumpleNombre && cumpleTipo) ? "flex" : "none";
            });
        }
        function agregarAlTicketPorId(idProd) {
            const prod = mapaProductos.find(p => parseInt(p.id_producto) === parseInt(idProd));
            if (!prod) return;
            const index = ticketActual.findIndex(item => item.id === prod.id_producto);
            if (index > -1) {
                if (ticketActual[index].cantidad + 1 > prod.cantidad) {
                    alert("No hay suficiente stock disponible.");
                    return;
                }
                ticketActual[index].cantidad++;
                ticketActual[index].subtotal = ticketActual[index].cantidad * ticketActual[index].precio;
            } else {
                ticketActual.push({
                    id: parseInt(prod.id_producto),
                    nombre: prod.nombre,
                    precio: parseFloat(prod.precio),
                    cantidad: 1,
                    stockMax: parseInt(prod.cantidad),
                    subtotal: parseFloat(prod.precio)
                });
            }
            renderizarTicket();
        }
        function cambiarCantidadTicket(index, nuevaCant) {
            let cant = parseInt(nuevaCant);
            if (isNaN(cant) || cant <= 0) cant = 1;
            if (cant > ticketActual[index].stockMax) {
                alert(`Stock máximo disponible: ${ticketActual[index].stockMax}`);
                cant = ticketActual[index].stockMax;
            }
            ticketActual[index].cantidad = cant;
            ticketActual[index].subtotal = cant * ticketActual[index].precio;
            renderizarTicket();
        }
        function eliminarDelTicket(index) {
            ticketActual.splice(index, 1);
            renderizarTicket();
        }
        function vaciarTicket() {
            ticketActual = [];
            renderizarTicket();
        }
        function renderizarTicket() {
            const tbody = document.getElementById('bodyTicket');
            if (!tbody) return;
            if (ticketActual.length === 0) {
                tbody.innerHTML = '<tr><td colspan="4" style="text-align:center; color:#6c757d;">Selecciona productos del catálogo para vender.</td></tr>';
                document.getElementById('lblSubtotal').innerText = '$0.00';
                document.getElementById('lblIva').innerText      = '$0.00';
                document.getElementById('lblTotal').innerText    = '$0.00';
                return;
            }
            let html = '';
            let totalVenta = 0;
            ticketActual.forEach((item, idx) => {
                totalVenta += item.subtotal;
                const nombreEscaped = item.nombre.replace(/</g, "&lt;").replace(/>/g, "&gt;");
                html += `
                    <tr>
                        <td><strong>${nombreEscaped}</strong><br><small style="color:#6c757d;">$${item.precio.toFixed(2)} c/u</small></td>
                        <td>
                            <input type="number" value="${item.cantidad}" min="1" max="${item.stockMax}" 
                                   style="width: 50px; text-align: center; border: 1px solid #ced4da; border-radius: 4px; padding: 2px;"
                                   onchange="cambiarCantidadTicket(${idx}, this.value)">
                        </td>
                        <td><strong>$${item.subtotal.toFixed(2)}</strong></td>
                        <td style="text-align: center;">
                            <button type="button" class="btn-cancel-item" onclick="eliminarDelTicket(${idx})">
                                <i class="fas fa-times"></i>
                            </button>
                        </td>
                    </tr>
                `;
            });
            tbody.innerHTML = html;
            const subtotalNeto = (totalVenta / 1.16);
            const ivaCalculado = totalVenta - subtotalNeto;
            document.getElementById('lblSubtotal').innerText = '$' + subtotalNeto.toFixed(2);
            document.getElementById('lblIva').innerText      = '$' + ivaCalculado.toFixed(2);
            document.getElementById('lblTotal').innerText    = '$' + totalVenta.toFixed(2);
        }
        function enviarVentaPOS() {
            if (ticketActual.length === 0) {
                alert("El ticket está vacío. Selecciona al menos un producto.");
                return;
            }
            const payload = ticketActual.map(item => ({
                id: item.id,
                cantidad: item.cantidad
            }));
            document.getElementById('inputCarritoJson').value = JSON.stringify(payload);
            document.getElementById('formProcesarVenta').submit();
        }
    </script>
</body>
</html>