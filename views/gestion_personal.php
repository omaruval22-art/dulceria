<?php
// 1: CONFIGURACIÓN Y REPORTE DE ERRORES (ENTORNO DE DESARROLLO)
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
// 2: GESTIÓN Y CONTROL DE SESIÓN DE USUARIO
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
// 3: DESHABILITAR CACHÉ DEL NAVEGADOR
header("Cache-Control: no-cache, no-store, must-revalidate"); // HTTP 1.1
header("Pragma: no-cache"); // HTTP 1.0
header("Expires: 0"); // Proxies
// 4: CONEXIÓN A LA BASE DE DATOS Y DEPENDENCIAS
require_once dirname(__DIR__) . "/conexion.php";
// 5: PROCESAMIENTO DE FORMULARIOS POST (CREACIÓN, EDICIÓN, ELIMINACIÓN)
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $accion    = $_POST['accion'] ?? '';
    $nombre    = trim($_POST['nombre'] ?? '');
    $apellido  = trim($_POST['apellido'] ?? '');
    $rol       = trim($_POST['rol'] ?? '');
    $turno     = trim($_POST['turno'] ?? '');
    $direccion = trim($_POST['direccion'] ?? '');
    $telefono  = trim($_POST['telefono'] ?? '');
    $email     = trim($_POST['email'] ?? '');
    $pin       = trim($_POST['pin'] ?? '');

    if ($accion === 'crear') {
        $pin_hashed = !empty($pin) ? password_hash($pin, PASSWORD_DEFAULT) : '';
        $stmt = $conexion->prepare("INSERT INTO personal (nombre, apellido, rol, turno, direccion, telefono, email, pin) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("ssssssss", $nombre, $apellido, $rol, $turno, $direccion, $telefono, $email, $pin_hashed);
        $stmt->execute();
        $stmt->close();
    } elseif ($accion === 'editar') {
        $codigo_personal = (int)($_POST['codigo_personal'] ?? 0);
        if (!empty($pin)) {
            $pin_hashed = password_hash($pin, PASSWORD_DEFAULT);
            $stmt = $conexion->prepare("UPDATE personal SET nombre=?, apellido=?, rol=?, turno=?, direccion=?, telefono=?, email=?, pin=? WHERE codigo_personal=?");
            $stmt->bind_param("ssssssssi", $nombre, $apellido, $rol, $turno, $direccion, $telefono, $email, $pin_hashed, $codigo_personal);
        } else {
            $stmt = $conexion->prepare("UPDATE personal SET nombre=?, apellido=?, rol=?, turno=?, direccion=?, telefono=?, email=? WHERE codigo_personal=?");
            $stmt->bind_param("sssssssi", $nombre, $apellido, $rol, $turno, $direccion, $telefono, $email, $codigo_personal);
        }
        $stmt->execute();
        $stmt->close();
    } elseif ($accion === 'eliminar') {
        $codigo_personal = (int)($_POST['codigo_personal'] ?? 0);
        $stmt = $conexion->prepare("DELETE FROM personal WHERE codigo_personal = ?");
        $stmt->bind_param("i", $codigo_personal);
        $stmt->execute();
        $stmt->close();
    }
    header("Location: gestion_personal.php");
    exit();
}
// 6: CONSULTAS SQL PARA OBTENER EL LISTADO DE PERSONAL
$query_admins    = "SELECT * FROM personal WHERE rol = 'administrador'";
$query_empleados = "SELECT * FROM personal WHERE rol = 'empleado'";
$result_admins    = $conexion->query($query_admins);
$result_empleados = $conexion->query($query_empleados);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <!-- 7: METADATOS Y RECURSOS EXTERNOS (CSS) -->
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <!-- Metaetiquetas HTTP-Equiv para reforzar las directivas anti-caché -->
    <meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate">
    <meta http-equiv="Pragma" content="no-cache">
    <meta http-equiv="Expires" content="0">
    <title>Gestión de Personal - HoneyDukes</title>
    <!-- Tipografía personalizada e Iconos -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <!-- Hoja de estilos principal (estilos.css) -->
    <link rel="stylesheet" href="../css/estilos.css">
</head>
<body>
    <!-- 8: ESTRUCTURA PRINCIPAL DE LA INTERFAZ (HTML) -->
    <div class="crud-wrapper">
        <div class="crud-container" style="max-width: 95%; margin: 0 auto;">
            <!-- Navegación y Logo integrados dentro del Layer (.crud-container) -->
            <div class="crud-navigation">
                <a href="admin.php" class="btn-back"><i class="fas fa-arrow-left"></i> Volver al Panel</a>
            </div>
            <!-- Encabezado y botón para abrir el Modal -->
            <div class="crud-header">
                <h2>Gestión de Personal</h2>
                <button class="btn-primary" onclick="openModal('crear')"><i class="fas fa-user-plus"></i> Registrar Personal</button>
            </div>
            <!-- Buscador en tiempo real -->
            <div class="search-container">
                <i class="fas fa-search search-icon-inside"></i>
                <input type="text" id="inputBuscar" class="search-input" placeholder="Buscar personal por nombre..." onkeyup="filtrarPersonal()">
            </div>
            <!-- Contenido por Pestañas (Administradores vs Empleados) -->
            <div class="tab-container">
                <button class="tab-button active" onclick="switchTab(event, 'tab-administradores')">Administradores</button>
                <button class="tab-button" onclick="switchTab(event, 'tab-empleados')">Operadores / Empleados</button>
            </div>
            <!-- Pestaña 1: Tabla de Administradores -->
            <div id="tab-administradores" class="tab-content active">
                <div style="overflow-x: auto;">
                    <table class="crud-table" id="tablaAdmins">
                        <thead>
                            <tr>
                                <th>Cód.</th><th>Nombre Completo</th><th>Rol</th><th>Turno</th><th>Dirección</th><th>Teléfono</th><th>Email</th><th>PIN</th><th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($result_admins && $result_admins->num_rows > 0): 
                                while($row = $result_admins->fetch_assoc()): 
                                    $json_data = htmlspecialchars(json_encode($row, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP), ENT_QUOTES, 'UTF-8');
                                    $nombre_completo = htmlspecialchars($row['nombre'] . ' ' . $row['apellido'], ENT_QUOTES, 'UTF-8');
                            ?>
                                <tr class="fila-personal">
                                    <td><strong><?php echo $row['codigo_personal']; ?></strong></td>
                                    <td class="nombre-personal"><?php echo $nombre_completo; ?></td>
                                    <td><span class="badge-admin">Admin</span></td>
                                    <td><?php echo htmlspecialchars($row['turno']); ?></td>
                                    <td><?php echo htmlspecialchars($row['direccion']); ?></td>
                                    <td><?php echo htmlspecialchars($row['telefono']); ?></td>
                                    <td><?php echo htmlspecialchars($row['email']); ?></td>
                                    <td><span class="pin-blur">••••••</span></td>
                                    <td>
                                        <button class="btn-action" onclick="event.stopPropagation(); openModal('editar', <?php echo $json_data; ?>)" title="Editar"><i class="fas fa-edit"></i></button>
                                        <button class="btn-action" onclick="event.stopPropagation(); eliminarPersonal(<?php echo $row['codigo_personal']; ?>, '<?php echo $nombre_completo; ?>')" title="Eliminar"><i class="fas fa-trash-alt"></i></button>
                                    </td>
                                </tr>
                            <?php endwhile; else: ?>
                                <tr><td colspan="9" style="text-align:center;">No hay administradores registrados.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <!-- Pestaña 2: Tabla de Operadores / Empleados -->
            <div id="tab-empleados" class="tab-content">
                <div style="overflow-x: auto;">
                    <table class="crud-table" id="tablaEmpleados">
                        <thead>
                            <tr>
                                <th>Cód.</th><th>Nombre Completo</th><th>Rol</th><th>Turno</th><th>Dirección</th><th>Teléfono</th><th>Email</th><th>PIN</th><th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($result_empleados && $result_empleados->num_rows > 0): 
                                while($row = $result_empleados->fetch_assoc()): 
                                    $json_data = htmlspecialchars(json_encode($row, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP), ENT_QUOTES, 'UTF-8');
                                    $nombre_completo = htmlspecialchars($row['nombre'] . ' ' . $row['apellido'], ENT_QUOTES, 'UTF-8');
                            ?>
                                <tr class="fila-personal">
                                    <td><strong><?php echo $row['codigo_personal']; ?></strong></td>
                                    <td class="nombre-personal"><?php echo $nombre_completo; ?></td>
                                    <td><span class="badge-operator">Operador</span></td>
                                    <td><?php echo htmlspecialchars($row['turno']); ?></td>
                                    <td><?php echo htmlspecialchars($row['direccion']); ?></td>
                                    <td><?php echo htmlspecialchars($row['telefono']); ?></td>
                                    <td><?php echo htmlspecialchars($row['email']); ?></td>
                                    <td><span class="pin-blur">••••••</span></td>
                                    <td>
                                        <button class="btn-action" onclick="event.stopPropagation(); openModal('editar', <?php echo $json_data; ?>)" title="Editar"><i class="fas fa-edit"></i></button>
                                        <button class="btn-action" onclick="event.stopPropagation(); eliminarPersonal(<?php echo $row['codigo_personal']; ?>, '<?php echo $nombre_completo; ?>')" title="Eliminar"><i class="fas fa-trash-alt"></i></button>
                                    </td>
                                </tr>
                            <?php endwhile; else: ?>
                                <tr><td colspan="9" style="text-align:center;">No hay empleados registrados.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    <!-- 9: FORMULARIO OCULTO PARA ELIMINACIÓN DE REGISTROS-->
    <form id="formEliminar" action="gestion_personal.php" method="POST" style="display:none;">
        <input type="hidden" name="accion" value="eliminar">
        <input type="hidden" name="codigo_personal" id="eliminarCodigo">
    </form>
    <!-- 10: MODAL PARA CREACIÓN Y EDICIÓN DE PERSONAL -->
    <div id="personalModal" class="modal-layer">
        <div class="modal-content">
            <div class="modal-header">
                <h3 id="modalTitle">Registrar Personal</h3>
                <button class="close-btn" onclick="closeModal()">&times;</button>
            </div>
            <form action="gestion_personal.php" method="POST">
                <input type="hidden" id="formAccion" name="accion" value="crear">
                <input type="hidden" id="formCodigo" name="codigo_personal" value="">
                <div class="form-grid">
                    <div class="form-group">
                        <label for="inputNombre">Nombre(s)</label>
                        <input type="text" id="inputNombre" name="nombre" required>
                    </div>
                    <div class="form-group">
                        <label for="inputApellido">Apellido(s)</label>
                        <input type="text" id="inputApellido" name="apellido" required>
                    </div>
                    <div class="form-group">
                        <label for="selectRol">Rol en Sistema</label>
                        <select id="selectRol" name="rol" required>
                            <option value="administrador">Administrador</option>
                            <option value="empleado">Operador</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="inputTurno">Turno asignado</label>
                        <input type="text" id="inputTurno" name="turno">
                    </div>
                    <div class="form-group full-width">
                        <label for="inputDireccion">Dirección Completa</label>
                        <input type="text" id="inputDireccion" name="direccion">
                    </div>
                    <div class="form-group">
                        <label for="inputTelefono">Teléfono de Contacto</label>
                        <input type="text" id="inputTelefono" name="telefono">
                    </div>
                    <div class="form-group">
                        <label for="inputEmail">Correo Electrónico</label>
                        <input type="email" id="inputEmail" name="email" required>
                    </div>
                    <div class="form-group full-width">
                        <label for="inputPin" id="labelPin">PIN de Acceso Seguro (6 dígitos)</label>
                        <input type="password" id="inputPin" name="pin" maxlength="6" placeholder="••••••" required>
                    </div>
                </div>
                <div class="modal-actions">
                    <button type="button" class="btn-cancel" onclick="closeModal()">Cancelar</button>
                    <button type="submit" class="btn-save"><i class="fas fa-save"></i> Guardar Cambios</button>
                </div>
            </form>
        </div>
    </div>
    <!-- 11: CONTROL DE INTERACTIVIDAD Y NAVEGACIÓN SEGURA (JAVASCRIPT) -->
    <script>
        (function () {
            // --- BLOQUEO DE HISTORIAL Y CACHÉ DEL NAVEGADOR ---
            function congelarHistorial() {
                window.history.pushState(null, null, window.location.href);
            }
            congelarHistorial();
            window.addEventListener('popstate', function () {
                congelarHistorial();
            });
            // Recarga la vista si se intenta acceder desde la memoria en caché (flechas)
            window.addEventListener('pageshow', function (event) {
                const navEntries = performance.getEntriesByType('navigation');
                const fueUsoDeFlechas = navEntries.length > 0 && navEntries[0].type === 'back_forward';
                if (event.persisted || fueUsoDeFlechas) {
                    window.location.reload(true);
                }
            });
            // Bloqueo de atajos del teclado para navegación tras/adelante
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
        })();
        const modal = document.getElementById('personalModal');
        function filtrarPersonal() {
            const textoBuscar = document.getElementById('inputBuscar').value.toLowerCase();
            const filas = document.getElementsByClassName('fila-personal');
            for (let i = 0; i < filas.length; i++) {
                const celdaNombre = filas[i].getElementsByClassName('nombre-personal')[0];
                if (celdaNombre) {
                    const nombreCompleto = celdaNombre.textContent || celdaNombre.innerText;
                    filas[i].style.display = (nombreCompleto.toLowerCase().indexOf(textoBuscar) > -1) ? "" : "none";
                }
            }
        }
        function eliminarPersonal(codigo, nombreCompleto) {
            if (confirm(`¿Estás completamente seguro de que deseas eliminar a "${nombreCompleto}" del sistema? Esta acción no se puede deshacer.`)) {
                document.getElementById('eliminarCodigo').value = codigo;
                document.getElementById('formEliminar').submit();
            }
        }
        function openModal(mode, data = null) {
            document.getElementById('formAccion').value = mode;
            const inputPin = document.getElementById('inputPin');
            const labelPin = document.getElementById('labelPin');   
            if (mode === 'crear') {
                document.getElementById('modalTitle').innerHTML = '<i class="fas fa-user-plus"></i> Registrar Personal';
                document.getElementById('formCodigo').value = "";
                document.getElementById('inputNombre').value = "";
                document.getElementById('inputApellido').value = "";
                document.getElementById('selectRol').value = "empleado";
                document.getElementById('inputTurno').value = "";
                document.getElementById('inputDireccion').value = "";
                document.getElementById('inputTelefono').value = "";
                document.getElementById('inputEmail').value = "";
                inputPin.value = "";
                inputPin.required = true;
                labelPin.textContent = "PIN de Acceso Seguro (6 dígitos)";
            } else if (mode === 'editar' && data) {
                document.getElementById('modalTitle').innerHTML = `<i class="fas fa-edit"></i> Editar Personal (Cód: ${data.codigo_personal})`;
                document.getElementById('formCodigo').value = data.codigo_personal;
                document.getElementById('inputNombre').value = data.nombre || '';
                document.getElementById('inputApellido').value = data.apellido || '';
                document.getElementById('selectRol').value = (data.rol || '').toLowerCase();
                document.getElementById('inputTurno').value = data.turno || '';
                document.getElementById('inputDireccion').value = data.direccion || '';
                document.getElementById('inputTelefono').value = data.telefono || '';
                document.getElementById('inputEmail').value = data.email || '';
                inputPin.value = ""; 
                inputPin.required = false;
                labelPin.textContent = "Nuevo PIN (Dejar en blanco para mantener actual)";
            }
            modal.style.display = 'flex';
        }
        function closeModal() { modal.style.display = 'none'; }
        window.onclick = function(event) { if (event.target == modal) closeModal(); }
        function switchTab(evt, tabId) {
            const tabContents = document.getElementsByClassName("tab-content");
            for (let i = 0; i < tabContents.length; i++) tabContents[i].classList.remove("active");
            const tabButtons = document.getElementsByClassName("tab-button");
            for (let i = 0; i < tabButtons.length; i++) tabButtons[i].classList.remove("active");
            document.getElementById(tabId).classList.add("active");
            evt.currentTarget.classList.add("active");
        }
    </script>
</body>
</html>
<?php 
if(isset($conexion)) { 
    $conexion->close(); 
} 
?>