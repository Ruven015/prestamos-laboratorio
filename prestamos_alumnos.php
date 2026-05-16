<?php
session_start();
require "conexion.php";

$token_final = "";
$tab_activo = "L";

// Leer y borrar el flash message de la sesión (se muestra solo una vez)
$mensaje = $_SESSION['flash_msg'] ?? "";
$tipo_mensaje = $_SESSION['flash_tipo'] ?? "";
$tab_activo = $_SESSION['flash_tab'] ?? "L";
unset($_SESSION['flash_msg'], $_SESSION['flash_tipo'], $_SESSION['flash_tab']);

// 1. Lógica de Carrito
if (isset($_POST['agregar'])) {
    $id = $_POST['idMaterial'];
    $nombre = $_POST['nombreMaterial'];
    if (!isset($_SESSION['carrito'])) { $_SESSION['carrito'] = []; }
    $_SESSION['carrito'][$id] = [
        'nombre' => $nombre,
        'cantidad' => ($_SESSION['carrito'][$id]['cantidad'] ?? 0) + 1
    ];
}

// 2. Lógica de Registro
if (isset($_POST['registrar_usuario'])) {
    $tab_activo = "R";
    $mat  = $_POST['reg_matricula'];
    $nom  = $_POST['reg_nombre'];
    $grup = $_POST['reg_grupo'];
    $pass = $_POST['reg_password'];

    $check = $conn->prepare("SELECT matricula FROM Alumnos WHERE matricula = ?");
    $check->bind_param("i", $mat);
    $check->execute();
    if ($check->get_result()->num_rows > 0) {
        $_SESSION['flash_msg']  = "Esta matrícula ya existe.";
        $_SESSION['flash_tipo'] = "error";
        $_SESSION['flash_tab']  = "R";
    } else {
        $hash = password_hash($pass, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("INSERT INTO Alumnos (matricula, nombre, grupo, password, estado) VALUES (?, ?, ?, ?, 'pendiente')");
        $stmt->bind_param("isss", $mat, $nom, $grup, $hash);
        $stmt->execute();
        $_SESSION['flash_msg']  = "Registro enviado. El administrador debe aprobarte.";
        $_SESSION['flash_tipo'] = "exito";
        $_SESSION['flash_tab']  = "R";
    }
    header("Location: " . $_SERVER['PHP_SELF']);
    exit;
}

// 3. Lógica de Login y Token
if (isset($_POST['login_y_solicitar'])) {
    $mat = $_POST['matricula'];
    $pass = $_POST['password'];

    $stmt = $conn->prepare("SELECT password, estado FROM Alumnos WHERE matricula = ?");
    $stmt->bind_param("i", $mat);
    $stmt->execute();
    $res = $stmt->get_result();

    if ($user = $res->fetch_assoc()) {
        if ($user['estado'] !== 'activo') {
            $_SESSION['flash_msg']  = "Usuario pendiente de aprobación por el ADM.";
            $_SESSION['flash_tipo'] = "error";
            $_SESSION['flash_tab']  = "L";
            header("Location: " . $_SERVER['PHP_SELF']);
            exit;
        } elseif (password_verify($pass, $user['password'])) {
            $token_final = strtoupper(substr(md5(uniqid()), 0, 6));
            $stmtP = $conn->prepare("INSERT INTO Prestamos (matricula_alumno, token, estado) VALUES (?, ?, 'pendiente')");
            $stmtP->bind_param("is", $mat, $token_final);
            $stmtP->execute();
            $idPre = $conn->insert_id;

            foreach ($_SESSION['carrito'] as $idM => $it) {
                $stmtD = $conn->prepare("INSERT INTO Detalle_Prestamo (idPrestamo, idMaterial, cantidad) VALUES (?, ?, ?)");
                $stmtD->bind_param("iii", $idPre, $idM, $it['cantidad']);
                $stmtD->execute();
            }
            unset($_SESSION['carrito']);
        } else {
            $_SESSION['flash_msg']  = "Contraseña incorrecta.";
            $_SESSION['flash_tipo'] = "error";
            $_SESSION['flash_tab']  = "L";
            header("Location: " . $_SERVER['PHP_SELF']);
            exit;
        }
    } else {
        $_SESSION['flash_msg']  = "Matrícula no encontrada.";
        $_SESSION['flash_tipo'] = "error";
        $_SESSION['flash_tab']  = "L";
        header("Location: " . $_SERVER['PHP_SELF']);
        exit;
    }
}

// FIX 2: el modal solo reabre si hay un error, no en éxito de registro
$abrir_modal = $mensaje && $tipo_mensaje === "error";
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Préstamos - CREN Lab</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root { --verde: #2E5A27; --verde-claro: #edf2ed; --gris: #f4f7f6; }
        body { margin: 0; font-family: 'Segoe UI', sans-serif; background: var(--gris); display: flex; }

        .catalogo { flex: 2; padding: 30px; }
        .header-cat { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; }
        .grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(220px, 1fr)); gap: 20px; }
        .card-mat { background: white; padding: 20px; border-radius: 12px; text-align: center; box-shadow: 0 4px 6px rgba(0,0,0,0.05); border-top: 4px solid var(--verde); }

        .carrito { flex: 1; background: white; height: 100vh; position: sticky; top: 0; padding: 30px; border-left: 1px solid #ddd; }
        .btn-pedir { width: 100%; background: var(--verde); color: white; padding: 15px; border: none; border-radius: 8px; font-weight: bold; cursor: pointer; }

        .modal { display: none; position: fixed; z-index: 1000; left: 0; top: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.6); }
        .modal-content { background: white; margin: 8% auto; padding: 0; border-radius: 15px; width: 400px; overflow: hidden; }
        .tabs { display: flex; }
        .tab { flex: 1; padding: 15px; text-align: center; cursor: pointer; background: #eee; font-weight: bold; }
        .tab.active { background: white; color: var(--verde); border-bottom: 3px solid var(--verde); }
        .form-container { padding: 30px; }
        .input-cren { width: 100%; padding: 12px; margin: 10px 0; border: 1px solid #ddd; border-radius: 6px; box-sizing: border-box; }

        .token-box { background: var(--verde-claro); border: 2px dashed var(--verde); padding: 20px; text-align: center; border-radius: 10px; margin-bottom: 20px; }
        
        /* FIX 3: estilos para mensajes */
        .msg-error  { color: #A32D2D; background: #FCEBEB; padding: 8px 12px; border-radius: 6px; font-size: 13px; text-align: center; margin-bottom: 10px; }
        .msg-exito  { color: #3B6D11; background: #EAF3DE; padding: 16px; border-radius: 8px; margin-bottom: 20px; font-size: 14px; }
    </style>
</head>
<body>

<div class="catalogo">
    <div class="header-cat">
        <h2 style="color:var(--verde)"><i class="fas fa-microscope"></i> Catálogo de Materiales</h2>
        <a href="main_alumnos.php" style="text-decoration:none; color:#666;"><i class="fas fa-home"></i> Inicio</a>
    </div>

    <?php if ($token_final): ?>
        <div class="token-box">
            <h3 style="color:var(--verde); margin:0;">SOLICITUD GENERADA</h3>
            <p>Entrega este token al administrador:</p>
            <h1 style="font-size: 40px; margin: 10px 0; letter-spacing: 4px;"><?php echo htmlspecialchars($token_final); ?></h1>
        </div>
    <?php endif; ?>

    <?php if ($mensaje && $tipo_mensaje === 'exito'): ?>
        <div class="msg-exito">
            <i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($mensaje); ?>
        </div>
    <?php endif; ?>

    <div class="grid">
        <?php
        $res = $conn->query("SELECT * FROM material WHERE cantidad > 0");
        while ($m = $res->fetch_assoc()): ?>
            <div class="card-mat">
                <i class="fas fa-box-open fa-3x" style="color:#ddd; margin-bottom:15px;"></i>
                <h4 style="margin:0;"><?php echo htmlspecialchars($m['nombre']); ?></h4>
                <p style="color:#888; font-size:14px;">Disponibles: <?php echo (int)$m['cantidad']; ?></p>
                <form method="POST">
                    <input type="hidden" name="idMaterial" value="<?php echo (int)$m['idMaterial']; ?>">
                    <input type="hidden" name="nombreMaterial" value="<?php echo htmlspecialchars($m['nombre']); ?>">
                    <button type="submit" name="agregar" style="background:var(--verde); color:white; border:none; padding:8px 15px; border-radius:5px; cursor:pointer;">Seleccionar</button>
                </form>
            </div>
        <?php endwhile; ?>
    </div>
</div>

<div class="carrito">
    <h3 style="border-bottom: 2px solid var(--verde); padding-bottom: 10px;"><i class="fas fa-shopping-cart"></i> Tu Pedido</h3>
    <?php if (!empty($_SESSION['carrito'])): ?>
        <div style="max-height: 400px; overflow-y: auto;">
            <?php foreach ($_SESSION['carrito'] as $id => $item): ?>
                <div style="padding:10px 0; border-bottom:1px solid #eee;">
                    <b><?php echo htmlspecialchars($item['nombre']); ?></b>
                    <span style="float:right">x<?php echo (int)$item['cantidad']; ?></span>
                </div>
            <?php endforeach; ?>
        </div>
        <button onclick="abrirModal()" class="btn-pedir" style="margin-top:20px;">GENERAR TOKEN</button>
    <?php else: ?>
        <p style="color:#999; text-align:center; margin-top:50px;">El carrito está vacío</p>
    <?php endif; ?>
</div>

<!-- FIX 2: modal solo abre si hay error -->
<div id="modalAuth" class="modal" <?php if ($abrir_modal) echo 'style="display:block"'; ?>>
    <div class="modal-content">
        <div class="tabs">
            <div id="tabL" class="tab active" onclick="cambiarTab('L')">Iniciar Sesión</div>
            <div id="tabR" class="tab" onclick="cambiarTab('R')">Registrarse</div>
        </div>

        <div class="form-container">
            <!-- FIX 3: mensaje de error solo dentro del modal, con color correcto -->
            <?php if ($mensaje && $tipo_mensaje === 'error'): ?>
                <p class="msg-error"><i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($mensaje); ?></p>
            <?php endif; ?>

            <div id="formL">
                <form method="POST">
                    <input type="number" name="matricula" placeholder="Matrícula" class="input-cren" required>
                    <input type="password" name="password" placeholder="Contraseña" class="input-cren" required>
                    <button type="submit" name="login_y_solicitar" class="btn-pedir">CONFIRMAR PEDIDO</button>
                </form>
            </div>

            <div id="formR" style="display:none;">
                <form method="POST">
                    <input type="number" name="reg_matricula" placeholder="Matrícula" class="input-cren" required>
                    <input type="text" name="reg_nombre" placeholder="Nombre completo" class="input-cren" required>
                    <input type="text" name="reg_grupo" placeholder="Grupo / Carrera (ej: 3°A Biología)" class="input-cren" required>
                    <input type="password" name="reg_password" placeholder="Crea una contraseña" class="input-cren" required>
                    <button type="submit" name="registrar_usuario" class="btn-pedir">ENVIAR REGISTRO</button>
                </form>
            </div>
            <button onclick="cerrarModal()" style="width:100%; background:none; border:none; margin-top:15px; color:#999; cursor:pointer;">Cancelar</button>
        </div>
    </div>
</div>

<script>
    function abrirModal() { document.getElementById('modalAuth').style.display = 'block'; }
    function cerrarModal() { document.getElementById('modalAuth').style.display = 'none'; }

    function cambiarTab(tipo) {
        const mostrarL = tipo === 'L';
        document.getElementById('formL').style.display = mostrarL ? 'block' : 'none';
        document.getElementById('formR').style.display = mostrarL ? 'none' : 'block';
        document.getElementById('tabL').classList.toggle('active', mostrarL);
        document.getElementById('tabR').classList.toggle('active', !mostrarL);
    }

    // FIX 5: si el modal abrió por error en registro, mostrar tab correcto
    if (document.getElementById('modalAuth').style.display === 'block') {
        cambiarTab('<?php echo $tab_activo; ?>');
    }
</script>

</body>
</html>