<?php
/* 1. CONFIGURACIÓN INICIAL, CONTROL DE ERRORES Y BLOQUEO DE ACCESO */
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
// DESHABILITAR CACHÉ DEL NAVEGADOR
header("Cache-Control: no-cache, no-store, must-revalidate"); // HTTP 1.1
header("Pragma: no-cache"); // HTTP 1.0
header("Expires: 0"); // Proxies
session_start();
// BLOQUEO DE ACCESO: Si no hay una sesión activa, redirige al login de inmediato
if (!isset($_SESSION['rol'])) {
    header("Location: ../login.php");
    exit();
}
// Captura del rol del usuario autenticado
$rol_usuario = $_SESSION['rol']; 
// Carga de la conexión a la base de datos (subiendo un nivel desde /views/)
require_once dirname(__DIR__) . "/conexion.php";
/* 2. PROCESAMIENTO DE SOLICITUDES POST (SOLO ADMINISTRADORES) */
if ($_SERVER["REQUEST_METHOD"] === "POST" && $rol_usuario === 'administrador') {
    // Captura y sanitización/validación de datos del formulario
    $accion         = $_POST['accion'] ?? '';
    $sku            = trim($_POST['sku'] ?? '');
    $nombre         = trim($_POST['nombre'] ?? '');
    $descripcion    = trim($_POST['descripcion'] ?? ''); 
    $precio         = filter_var($_POST['precio'] ?? 0.00, FILTER_VALIDATE_FLOAT) ?: 0.00;
    
    // PREVENCIÓN DE STOCK NEGATIVO: Se asegura de que la cantidad nunca sea menor a 0
    $cantidad_input = filter_var($_POST['cantidad'] ?? 0, FILTER_VALIDATE_INT) ?: 0;
    $cantidad       = max(0, $cantidad_input);

    $tipo           = trim($_POST['tipo'] ?? 'productos'); 
    $nombre_imagen  = 'logo.png'; // Valor por defecto inicial
    /* --- LÓGICA SEGURA DE SUBIDA DE IMÁGENES --- */
    if (isset($_FILES['imagen_producto']) && $_FILES['imagen_producto']['error'] === UPLOAD_ERR_OK) {
        $file_tmp  = $_FILES['imagen_producto']['tmp_name'];
        $file_name = $_FILES['imagen_producto']['name'];
        $ext       = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
        // Validación 1: Extensión PNG
        if ($ext === 'png') {
            // Validación 2: Verificación real del tipo MIME del archivo
            // ALTERNATIVA SIN FINFO:
            $check_image = getimagesize($file_tmp);
            $mime_type = $check_image ? $check_image['mime'] : '';
            if ($mime_type === 'image/png') {
                $dir_subida = dirname(__DIR__) . "/img/productos/";
                // Crear carpeta con permisos adecuados (0775)
                if (!is_dir($dir_subida)) {
                    mkdir($dir_subida, 0775, true);
                }
                // Nombre único sanitizado para prevenir sobrescritura
                $sku_clean = preg_replace('/[^a-zA-Z0-9_\-]/', '', $sku);
                $nombre_imagen = "prod_" . $sku_clean . "_" . time() . ".png";
                move_uploaded_file($file_tmp, $dir_subida . $nombre_imagen);
            }
        }
    } elseif (!empty($_POST['imagen_actual'])) {
        // Preservar la imagen previa limpiando cualquier intento de Path Traversal
        $nombre_imagen = basename($_POST['imagen_actual']);
    }
    /* --- ACCIONES CRUD (Prepared Statements) --- */
    // A) CREAR PRODUCTO
    if ($accion === 'crear' && !empty($sku) && !empty($nombre)) {
        $stmt = $conexion->prepare("INSERT INTO productos (sku, nombre, descripcion, precio, cantidad, tipo, imagen) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("sssdiss", $sku, $nombre, $descripcion, $precio, $cantidad, $tipo, $nombre_imagen);
        $stmt->execute();
        $stmt->close();
    } 
    // B) EDITAR PRODUCTO
    elseif ($accion === 'editar') {
        $id_producto = filter_var($_POST['id_producto'] ?? 0, FILTER_VALIDATE_INT);
        if ($id_producto) {
            $stmt = $conexion->prepare("UPDATE productos SET sku=?, nombre=?, descripcion=?, precio=?, cantidad=?, tipo=?, imagen=? WHERE id_producto=?");
            $stmt->bind_param("sssdissi", $sku, $nombre, $descripcion, $precio, $cantidad, $tipo, $nombre_imagen, $id_producto);
            $stmt->execute();
            $stmt->close();
        }
    } 
    // C) ELIMINAR PRODUCTO
    elseif ($accion === 'eliminar') {
        $id_producto = filter_var($_POST['id_producto'] ?? 0, FILTER_VALIDATE_INT);
        if ($id_producto) {
            $stmt = $conexion->prepare("DELETE FROM productos WHERE id_producto = ?");
            $stmt->bind_param("i", $id_producto);
            $stmt->execute();
            $stmt->close();
        }
    }
    // Redirección para prevenir reenvío de formulario
    header("Location: gestion_productos.php");
    exit();
}
/* 3. CONSULTA DE DATOS DE PRODUCTOS */
$query_productos  = "SELECT * FROM productos";
$result_productos = $conexion->query($query_productos);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate" />
    <meta http-equiv="Pragma" content="no-cache" />
    <meta http-equiv="Expires" content="0" />
    <title>Gestión de Productos - HoneyDukes</title>
    <!-- Recursos Externos (Fuentes e Iconos) -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link rel="stylesheet" href="../css/estilos.css">
    <!-- 4. ESTILOS CSS ADICIONALES Y AJUSTES DE MODAL/ANIMACIÓN -->
    <style>
        @keyframes slideDown {
            from { opacity: 0; transform: translateY(-30px); }
            to { opacity: 1; transform: translateY(0); }
        }
    </style>
</head>
<body>
    <div class="crud-wrapper">
        <div class="crud-container">
            <!-- 5. INTERFAZ DE USUARIO: BARRA DE NAVEGACIÓN SUPERIOR-->
            <div class="crud-navigation">
                <a href="admin.php" class="btn-back"><i class="fas fa-arrow-left"></i> Volver al Panel</a>
            </div>
            <!-- Cabecera del Panel CRUD -->
            <div class="crud-header">
                <h2><i class="fas fa-boxes" style="color: #d63384; margin-right: 10px;"></i> Gestión de Productos</h2>
                <?php if ($rol_usuario === 'administrador'): ?>
                    <button class="btn-primary" onclick="openModal('crear')"><i class="fas fa-plus"></i> Registrar Producto</button>
                <?php endif; ?>
            </div>
            <!-- Filtro de Búsqueda -->
            <div class="search-container">
                <i class="fas fa-search search-icon-inside"></i>
                <input type="text" id="inputBuscar" class="search-input" placeholder="Buscar por nombre o SKU..." onkeyup="filtrarProductos()">
            </div>
            <!-- Disposición Principal: Tabla + Panel Previo -->
            <div class="modulo-layout">
                <!-- 6. VISTA DE DATOS: TABLA DE PRODUCTOS-->
                <div class="columna-tabla">
                    <table class="crud-table" id="tablaProductos">
                        <thead>
                            <tr>
                                <th>SKU</th>
                                <th>Nombre</th>
                                <th>Precio</th>
                                <th>Existencias</th>
                                <th>Estado</th>
                                <?php if ($rol_usuario === 'administrador'): ?><th>Acciones</th><?php endif; ?>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($result_productos && $result_productos->num_rows > 0): 
                                while($row = $result_productos->fetch_assoc()): 
                                    $cantidad = (int)$row['cantidad'];
                                    // Evaluación del nivel de stock para determinar estilos
                                    if ($cantidad <= 0) {
                                        $clase_stock = "stock-agotado";
                                        $texto_stock = "Agotado";
                                    } elseif ($cantidad <= 5) {
                                        $clase_stock = "stock-critico";
                                        $texto_stock = "Bajo Stock";
                                    } else {
                                        $clase_stock = "stock-disponible";
                                        $texto_stock = "Disponible";
                                    }
                                    $json_data = htmlspecialchars(json_encode($row, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP), ENT_QUOTES, 'UTF-8');
                                ?>
                                <tr class="fila-producto" onclick="mostrarVistaPrevia(<?php echo $json_data; ?>)">
                                    <td><strong><?php echo htmlspecialchars($row['sku'], ENT_QUOTES, 'UTF-8'); ?></strong></td>
                                    <td class="nombre-producto"><?php echo htmlspecialchars($row['nombre'], ENT_QUOTES, 'UTF-8'); ?></td>
                                    <td>$<?php echo number_format($row['precio'], 2); ?></td>
                                    <td><?php echo $cantidad; ?> uds.</td>
                                    <td>
                                        <span class="badge-stock <?php echo $clase_stock; ?>">
                                            <?php echo $texto_stock; ?>
                                        </span>
                                    </td>
                                    <?php if ($rol_usuario === 'administrador'): ?>
                                    <td>
                                        <button class="btn-action" onclick="event.stopPropagation(); openModal('editar', <?php echo $json_data; ?>)" title="Editar">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <button class="btn-action" onclick="event.stopPropagation(); eliminarProducto(<?php echo (int)$row['id_producto']; ?>, '<?php echo htmlspecialchars($row['nombre'], ENT_QUOTES, 'UTF-8'); ?>')" title="Eliminar">
                                            <i class="fas fa-trash-alt"></i>
                                        </button>
                                    </td>
                                    <?php endif; ?>
                                </tr>
                                <?php endwhile; 
                            else: ?>
                                <tr>
                                    <td colspan="<?php echo ($rol_usuario === 'administrador') ? '6' : '5'; ?>" style="text-align:center;">
                                        No hay productos en el catálogo.
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
                <!-- 7. VISTA PREVIA LATERAL (SELECCIÓN DINÁMICA) -->
                <div class="columna-previa">
                    <h3>Vista Previa del Producto</h3>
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
    <?php if ($rol_usuario === 'administrador'): ?>
    <!-- 8. FORMULARIO OCULTO PARA ELIMINACIÓN DE REGISTROS -->
    <form id="formEliminar" action="gestion_productos.php" method="POST" style="display:none;">
        <input type="hidden" name="accion" value="eliminar">
        <input type="hidden" name="id_producto" id="eliminarId">
    </form>
    <!-- 9. VENTANA MODAL (REGISTRO Y EDICIÓN DE PRODUCTOS) -->
    <div id="productoModal" class="modal-layer">
        <div class="modal-content">
            <div class="modal-header">
                <h3 id="modalTitle">Registrar Producto</h3>
                <button class="close-btn" onclick="closeModal()">&times;</button>
            </div>
            <form action="gestion_productos.php" method="POST" enctype="multipart/form-data">
                <!-- Control de Estado del Formulario -->
                <input type="hidden" id="formAccion" name="accion" value="crear">
                <input type="hidden" id="formId" name="id_producto" value="">
                <input type="hidden" id="imagenActual" name="imagen_actual" value="">
                <div class="form-grid">
                    <div class="form-group">
                        <label for="inputSKU">Código SKU</label>
                        <input type="text" id="inputSKU" name="sku" required placeholder="Ej. HD-401">
                    </div>
                    <div class="form-group">
                        <label for="inputNombre">Nombre</label>
                        <input type="text" id="inputNombre" name="nombre" required placeholder="Ej. Varitas de Regaliz">
                    </div>
                    <div class="form-group full-width">
                        <label for="inputDescripcion">Descripción del Producto</label>
                        <input type="text" id="inputDescripcion" name="descripcion" placeholder="Ej. Deliciosas varitas sabor regaliz...">
                    </div>
                    <div class="form-group">
                        <label for="inputPrecio">Precio ($)</label>
                        <input type="number" step="0.01" id="inputPrecio" name="precio" required placeholder="0.00">
                    </div>
                    <div class="form-group">
                        <label for="inputStock">Cantidad (Stock)</label>
                        <input type="number" id="inputStock" name="cantidad" min="0" required placeholder="0">
                    </div>
                    <!-- Campo Tipo -->
                    <div class="form-group full-width">
                        <label for="inputTipo">Tipo de Producto</label>
                        <input type="text" id="inputTipo" name="tipo" placeholder="Ej. dulce, bebida, paquete..." required>
                    </div>
                    <!-- Componente Drag & Drop para Imágenes -->
                    <div class="form-group full-width">
                        <label>Imagen del Producto (PNG)</label>
                        <div class="drag-area" id="dragArea" onclick="document.getElementById('fileInput').click()">
                            <i class="fas fa-cloud-upload-alt"></i>
                            <p id="dragText">Arrastra tu imagen PNG aquí o haz clic para buscar</p>
                            <input type="file" id="fileInput" name="imagen_producto" accept="image/png" style="display:none">
                        </div>
                    </div>
                </div>
                <div class="modal-actions">
                    <button type="button" class="btn-cancel" onclick="closeModal()">Cancelar</button>
                    <button type="submit" class="btn-save"><i class="fas fa-save"></i> Guardar Cambios</button>
                </div>
            </form>
        </div>
    </div>
    <?php endif; ?>
    <!-- 10. LÓGICA JAVASCRIPT (INTERACTIVIDAD Y CONTROL NAVEGACIÓN) -->
    <script>
        // Bloqueo de navegación por historial
        history.pushState(null, null, location.href);
        window.onpopstate = function () {
            history.go(1);
        };
        const modal = document.getElementById('productoModal');
        function filtrarProductos() {
            const textoBuscar = document.getElementById('inputBuscar').value.toLowerCase();
            const filas = document.getElementsByClassName('fila-producto');
            for (let i = 0; i < filas.length; i++) {
                const celdaNombre = filas[i].getElementsByClassName('nombre-producto')[0];
                const celdaSKU = filas[i].getElementsByTagName('td')[0];
                if (celdaNombre) {
                    const textoFila = celdaNombre.innerText.toLowerCase() + " " + celdaSKU.innerText.toLowerCase();
                    filas[i].style.display = (textoFila.indexOf(textoBuscar) > -1) ? "" : "none";
                }
            }
        }
        /*Renderiza la información del producto seleccionado en el panel lateral.*/
        function mostrarVistaPrevia(prod) {
            document.getElementById('prevSKU').innerText = prod.sku;
            document.getElementById('prevNombre').innerText = prod.nombre;
            document.getElementById('prevDescripcion').innerText = prod.descripcion || 'Sin descripción disponible.';
            document.getElementById('prevPrecio').innerText = `$${parseFloat(prod.precio).toFixed(2)}`;
            document.getElementById('prevStock').innerText = `${prod.cantidad} unidades`;
            document.getElementById('prevTipo').innerText = (prod.tipo || 'General').toUpperCase();
            const prevImg = document.getElementById('prevImg');
            prevImg.src = (prod.imagen && prod.imagen !== 'logo.png') ? `../img/productos/${prod.imagen}` : `../img/logo.png`;
        }
        <?php if ($rol_usuario === 'administrador'): ?>
        /*Envía la confirmación para eliminar un producto seleccionando su ID.*/
        function eliminarProducto(id, nombre) {
            if (confirm(`¿Estás completamente seguro de que deseas eliminar el producto "${nombre}"? Esta acción no se puede deshacer.`)) {
                document.getElementById('eliminarId').value = id;
                document.getElementById('formEliminar').submit();
            }
        }
        /* Abre la ventana flotante (Modal) configurándola para 'crear' o 'editar'.*/
        function openModal(mode, data = null) {
            document.getElementById('formAccion').value = mode;
            document.getElementById('dragText').innerText = "Arrastra tu imagen PNG aquí o haz clic para buscar";
            document.getElementById('fileInput').value = "";
            if (mode === 'crear') {
                document.getElementById('modalTitle').innerHTML = '<i class="fas fa-plus" style="color:#d63384;"></i> Registrar Producto';
                document.getElementById('formId').value = "";
                document.getElementById('imagenActual').value = "";
                document.getElementById('inputSKU').value = "";
                document.getElementById('inputNombre').value = "";
                document.getElementById('inputDescripcion').value = "";
                document.getElementById('inputPrecio').value = "";
                document.getElementById('inputStock').value = "";
                document.getElementById('inputTipo').value = "";
            } else if (mode === 'editar' && data) {
                document.getElementById('modalTitle').innerHTML = `<i class="fas fa-edit" style="color:#d63384;"></i> Editar Producto`;
                document.getElementById('formId').value = data.id_producto;
                document.getElementById('imagenActual').value = data.imagen;
                document.getElementById('inputSKU').value = data.sku;
                document.getElementById('inputNombre').value = data.nombre;
                document.getElementById('inputDescripcion').value = data.descripcion || '';
                document.getElementById('inputPrecio').value = data.precio;
                document.getElementById('inputStock').value = data.cantidad;
                document.getElementById('inputTipo').value = data.tipo || '';
                if(data.imagen && data.imagen !== 'logo.png'){
                    document.getElementById('dragText').innerText = `Imagen cargada: ${data.imagen}`;
                }
            }
            modal.style.display = 'flex';
        }
        /* Cierra la ventana flotante del modal.*/
        function closeModal() { 
            modal.style.display = 'none'; 
        }
        // Cerrar modal al hacer clic fuera del contenedor principal
        window.onclick = function(event) { 
            if (event.target == modal) closeModal(); 
        }
        /* --- CONTROLADORES DEL ÁREA DRAG & DROP PARA ARCHIVOS --- */
        const dragArea = document.getElementById('dragArea');
        const fileInput = document.getElementById('fileInput');
        dragArea.addEventListener('dragover', (e) => { 
            e.preventDefault(); 
            dragArea.classList.add('active'); 
        });
        dragArea.addEventListener('dragleave', () => { 
            dragArea.classList.remove('active'); 
        });
        dragArea.addEventListener('drop', (e) => {
            e.preventDefault();
            dragArea.classList.remove('active');
            const file = e.dataTransfer.files[0];
            if (file && file.type === "image/png") {
                fileInput.files = e.dataTransfer.files;
                document.getElementById('dragText').innerText = `✓ ${file.name}`;
            } else { 
                alert("Solo se permite el formato de imagen PNG."); 
            }
        });
        fileInput.addEventListener('change', () => {
            const file = fileInput.files[0];
            if (file && file.type === "image/png") { 
                document.getElementById('dragText').innerText = `✓ ${file.name}`; 
            } else { 
                alert("Solo se permite el formato de imagen PNG."); 
                fileInput.value = ""; 
            }
        });
        <?php endif; ?>
    </script>
</body>
</html>
<?php 
/* 11. CIERRE DE CONEXIÓN A LA BASE DE DATOS */
if (isset($conexion)) {
    $conexion->close();
}
?>