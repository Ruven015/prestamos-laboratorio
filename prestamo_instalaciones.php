<?php
session_start();
require "conexion.php";

$token_final = "";
$mensaje      = $_SESSION['flash_msg']  ?? "";
$tipo_mensaje = $_SESSION['flash_tipo'] ?? "";
unset($_SESSION['flash_msg'], $_SESSION['flash_tipo']);

if (isset($_POST['solicitar_instalacion'])) {
    $escuela    = $conn->real_escape_string($_POST['nombre_escuela']);
    $cct        = $conn->real_escape_string(strtoupper(trim($_POST['cct'])));
    $municipio  = $conn->real_escape_string($_POST['municipio']);
    $profesor   = $conn->real_escape_string($_POST['nombre_profesor']);
    $laboratorio= $conn->real_escape_string($_POST['laboratorio']);
    $fecha      = $conn->real_escape_string($_POST['fecha']);
    $hora_de    = $conn->real_escape_string($_POST['hora_de']);
    $hora_hasta = $conn->real_escape_string($_POST['hora_hasta']);
    $curso      = $conn->real_escape_string($_POST['curso']);
    $ciclo      = $conn->real_escape_string($_POST['ciclo']);

    if (!preg_match('/^[A-Z]{2,3}\d{7,10}$/', $cct)) {
        $_SESSION['flash_msg']  = "La CCT no tiene un formato válido. Ejemplo: GR0010001.";
        $_SESSION['flash_tipo'] = "error";
        header("Location: " . $_SERVER['PHP_SELF']);
        exit;
    }

    $token_final = strtoupper(substr(md5(uniqid()), 0, 6));
    $stmtI = $conn->prepare("INSERT INTO Solicitudes_Instalacion 
        (nombre_escuela, cct, municipio, nombre_profesor, laboratorio, fecha, hora_de, hora_hasta, curso, ciclo_escolar, token, estado)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pendiente')");
    $stmtI->bind_param("sssssssssss",
        $escuela, $cct, $municipio, $profesor,
        $laboratorio, $fecha, $hora_de, $hora_hasta,
        $curso, $ciclo, $token_final
    );
    $stmtI->execute();
}

$labs = $conn->query("SELECT nombre FROM Laboratorios ORDER BY nombre");
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Solicitud de Instalaciones - CREN Lab</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=DM+Serif+Display&family=DM+Sans:wght@400;500;600&display=swap" rel="stylesheet">
    <style>
        :root { --verde:#2E5A27; --verde-claro:#edf2ed; --verde-medio:#4a7c42; --gris:#f4f7f6; --borde:#d8e4d7; }
        * { box-sizing:border-box; margin:0; padding:0; }
        body { font-family:'DM Sans',sans-serif; background:var(--gris); min-height:100vh; padding:40px 20px; }

        .header-inst { max-width:720px; margin:0 auto 28px; background:white; border-radius:14px; border:1px solid var(--borde); padding:22px 28px; display:flex; align-items:center; gap:18px; }
        .logo-circle { width:54px; height:54px; min-width:54px; background:var(--verde); border-radius:50%; display:flex; align-items:center; justify-content:center; }
        .logo-circle i { color:white; font-size:22px; }
        .inst-text h1 { font-family:'DM Serif Display',serif; font-size:18px; color:var(--verde); }
        .inst-text span { display:block; font-size:13px; color:#555; margin-top:3px; }
        .inst-text p { font-size:12px; color:#999; margin-top:4px; }

        .msg-error { max-width:720px; margin:0 auto 20px; background:#E6F1FB; color:#185FA5; padding:12px 16px; border-radius:8px; font-size:14px; }

        .token-card { max-width:720px; margin:0 auto 24px; background:white; border:2px dashed var(--verde); border-radius:14px; padding:36px; text-align:center; }
        .token-card h2 { font-family:'DM Serif Display',serif; color:var(--verde); font-size:22px; margin-bottom:8px; }
        .token-card p  { color:#666; font-size:14px; margin-bottom:20px; }
        .token-display { font-family:monospace; font-size:52px; font-weight:700; letter-spacing:10px; color:var(--verde); background:var(--verde-claro); padding:16px 32px; border-radius:10px; display:inline-block; }
        .resumen { margin-top:24px; background:var(--gris); border-radius:10px; padding:16px 20px; text-align:left; font-size:13px; color:#555; line-height:2.2; display:grid; grid-template-columns:1fr 1fr; gap:0 20px; }
        .resumen b { color:#333; }
        .resumen-full { grid-column:1 / -1; }

        .form-card { max-width:720px; margin:0 auto; background:white; border-radius:14px; border:1px solid var(--borde); overflow:hidden; }
        .form-header { background:var(--verde); padding:22px 30px; color:white; }
        .form-header h2 { font-family:'DM Serif Display',serif; font-size:20px; }
        .form-header p  { font-size:13px; opacity:.8; margin-top:4px; }
        .form-body { padding:30px; }

        .seccion { margin-bottom:26px; }
        .seccion-titulo { font-size:11px; font-weight:600; text-transform:uppercase; letter-spacing:1.5px; color:var(--verde-medio); border-bottom:1px solid var(--borde); padding-bottom:6px; margin-bottom:14px; }
        .campo-grid { display:grid; gap:14px; }
        .campo-grid.dos  { grid-template-columns:1fr 1fr; }
        .campo-grid.tres { grid-template-columns:2fr 1fr 1fr; }

        label { font-size:12px; font-weight:500; color:#555; display:block; margin-bottom:5px; }
        .input-lab { width:100%; padding:11px 14px; border:1px solid var(--borde); border-radius:8px; font-size:14px; font-family:'DM Sans',sans-serif; color:#333; background:white; transition:border-color .2s; }
        .input-lab:focus { outline:none; border-color:var(--verde); box-shadow:0 0 0 3px rgba(46,90,39,.08); }
        select.input-lab { appearance:none; background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='8' viewBox='0 0 12 8'%3E%3Cpath d='M1 1l5 5 5-5' stroke='%23999' stroke-width='1.5' fill='none' stroke-linecap='round'/%3E%3C/svg%3E"); background-repeat:no-repeat; background-position:right 14px center; padding-right:36px; }

        .cct-hint { font-size:11px; color:#aaa; margin-top:4px; }
        .cct-valido   { color:#2E5A27; }
        .cct-invalido { color:#c0392b; }

        .hora-row { display:flex; align-items:center; gap:10px; }
        .hora-row span { font-size:13px; color:#888; white-space:nowrap; }
        .hora-row .input-lab { flex:1; }

        hr.sep { border:none; border-top:1px dashed var(--borde); margin:22px 0; }

        .btn-solicitar { width:100%; background:var(--verde); color:white; border:none; padding:15px; border-radius:8px; font-size:15px; font-weight:600; cursor:pointer; font-family:'DM Sans',sans-serif; letter-spacing:.5px; transition:background .2s; }
        .btn-solicitar:hover { background:var(--verde-medio); }

        .volver { display:block; text-align:center; margin-top:14px; font-size:13px; color:#aaa; text-decoration:none; }
        .volver:hover { color:var(--verde); }

        @media (max-width:600px) {
            .campo-grid.dos, .campo-grid.tres { grid-template-columns:1fr; }
            .resumen { grid-template-columns:1fr; }
            .header-inst { flex-direction:column; text-align:center; }
        }
    </style>
</head>
<body>

<div class="header-inst">
    <div class="logo-circle"><i class="fas fa-flask"></i></div>
    <div class="inst-text">
        <h1>Laboratorio "Marie Curie"</h1>
        <span>Responsable: Prof. Evaristo Ramos Barrera</span>
        <span>Auxiliar: Mtra. Leilani Zamilpa Picacho</span>
        <p>CREN Guerrero · Solicitud de instalaciones para planteles</p>
    </div>
</div>

<?php if ($mensaje): ?>
    <div class="msg-error"><i class="fas fa-info-circle"></i> <?php echo htmlspecialchars($mensaje); ?></div>
<?php endif; ?>

<?php if ($token_final): ?>
    <div class="token-card">
        <h2><i class="fas fa-check-circle" style="color:#2ecc71; margin-right:8px;"></i>Solicitud enviada</h2>
        <p>Presenta este token al responsable del laboratorio para confirmar la reservación:</p>
        <div class="token-display"><?php echo htmlspecialchars($token_final); ?></div>
        <div class="resumen">
            <div><b>Escuela:</b> <?php echo htmlspecialchars($_POST['nombre_escuela']); ?></div>
            <div><b>CCT:</b> <?php echo htmlspecialchars(strtoupper($_POST['cct'])); ?></div>
            <div><b>Municipio:</b> <?php echo htmlspecialchars($_POST['municipio']); ?></div>
            <div><b>Profesor:</b> <?php echo htmlspecialchars($_POST['nombre_profesor']); ?></div>
            <div><b>Laboratorio:</b> <?php echo htmlspecialchars($_POST['laboratorio']); ?></div>
            <div><b>Fecha:</b> <?php echo htmlspecialchars($_POST['fecha']); ?></div>
            <div><b>Horario:</b> <?php echo htmlspecialchars($_POST['hora_de']); ?> a las <?php echo htmlspecialchars($_POST['hora_hasta']); ?></div>
            <div><b>Ciclo escolar:</b> <?php echo htmlspecialchars($_POST['ciclo']); ?></div>
            <div class="resumen-full"><b>Curso / Materia:</b> <?php echo htmlspecialchars($_POST['curso']); ?></div>
        </div>
    </div>
    <div style="max-width:720px; margin:0 auto; text-align:center;">
        <a href="<?php echo $_SERVER['PHP_SELF']; ?>" class="volver"><i class="fas fa-plus"></i> Hacer otra solicitud</a>
    </div>

<?php else: ?>
    <div class="form-card">
        <div class="form-header">
            <h2><i class="fas fa-school"></i> Solicitud de uso de instalaciones</h2>
            <p>Para planteles externos — completa los datos del formulario oficial</p>
        </div>
        <div class="form-body">
            <form method="POST">

                <div class="seccion">
                    <div class="seccion-titulo"><i class="fas fa-school"></i> Datos del plantel solicitante</div>
                    <div class="campo-grid tres">
                        <div>
                            <label>Nombre de la escuela</label>
                            <input type="text" name="nombre_escuela" class="input-lab" placeholder="Ej: Esc. Sec. Técnica No. 12" required>
                        </div>
                        <div>
                            <label>CCT <span style="color:#bbb; font-weight:400;">(Clave de Centro de Trabajo)</span></label>
                            <input type="text" name="cct" id="cct" class="input-lab" placeholder="Ej: GR0010001" maxlength="15" style="text-transform:uppercase;" required>
                            <p class="cct-hint" id="cct-hint">Ingresa la CCT de tu plantel</p>
                        </div>
                        <div>
                            <label>Municipio</label>
                            <input type="text" name="municipio" class="input-lab" placeholder="Ej: Taxco de Alarcón" required>
                        </div>
                    </div>
                    <div class="campo-grid" style="margin-top:14px;">
                        <div>
                            <label>Nombre del profesor responsable</label>
                            <input type="text" name="nombre_profesor" class="input-lab" placeholder="Nombre completo del docente que usará el laboratorio" required>
                        </div>
                    </div>
                </div>

                <hr class="sep">

                <div class="seccion">
                    <div class="seccion-titulo"><i class="fas fa-building"></i> Laboratorio requerido</div>
                    <div class="campo-grid">
                        <div>
                            <label>Laboratorio</label>
                            <select name="laboratorio" class="input-lab" required>
                                <option value="" disabled selected>Selecciona un laboratorio...</option>
                                <?php
                                if ($labs && $labs->num_rows > 0):
                                    while ($lab = $labs->fetch_assoc()):
                                ?>
                                    <option value="<?php echo htmlspecialchars($lab['nombre']); ?>"><?php echo htmlspecialchars($lab['nombre']); ?></option>
                                <?php endwhile; else: ?>
                                    <option value="Laboratorio Marie Curie">Laboratorio Marie Curie</option>
                                    <option value="Laboratorio de Cómputo">Laboratorio de Cómputo</option>
                                    <option value="Laboratorio de Física">Laboratorio de Física</option>
                                <?php endif; ?>
                            </select>
                        </div>
                    </div>
                </div>

                <hr class="sep">

                <div class="seccion">
                    <div class="seccion-titulo"><i class="fas fa-calendar-alt"></i> Fecha y horario</div>
                    <div class="campo-grid dos">
                        <div>
                            <label>Fecha</label>
                            <input type="date" name="fecha" class="input-lab" required min="<?php echo date('Y-m-d'); ?>">
                        </div>
                        <div>
                            <label>Hora (De ___ a las ___)</label>
                            <div class="hora-row">
                                <input type="time" name="hora_de" class="input-lab" required>
                                <span>a las</span>
                                <input type="time" name="hora_hasta" class="input-lab" required>
                            </div>
                        </div>
                    </div>
                </div>

                <hr class="sep">

                <div class="seccion">
                    <div class="seccion-titulo"><i class="fas fa-graduation-cap"></i> Datos académicos</div>
                    <div class="campo-grid dos">
                        <div>
                            <label>Curso / Materia</label>
                            <input type="text" name="curso" class="input-lab" placeholder="Ej: Biología II" required>
                        </div>
                        <div>
                            <label>Ciclo escolar</label>
                            <input type="text" name="ciclo" class="input-lab" placeholder="Ej: 2025-2026" value="<?php echo date('Y') . '-' . (date('Y')+1); ?>">
                        </div>
                    </div>
                </div>

                <button type="submit" name="solicitar_instalacion" class="btn-solicitar">
                    <i class="fas fa-paper-plane"></i> ENVIAR SOLICITUD
                </button>
            </form>
            <a href="main_alumnos.php" class="volver"><i class="fas fa-home"></i> Volver al inicio</a>
        </div>
    </div>
<?php endif; ?>

<script>
    const cctInput = document.getElementById('cct');
    const cctHint  = document.getElementById('cct-hint');
    const cctRegex = /^[A-Z]{2,3}\d{7,10}$/;
    if (cctInput) {
        cctInput.addEventListener('input', function () {
            const val = this.value.toUpperCase();
            this.value = val;
            if (val.length === 0) {
                cctHint.textContent = 'Ingresa la CCT de tu plantel';
                cctHint.className = 'cct-hint';
            } else if (cctRegex.test(val)) {
                cctHint.textContent = '✓ Formato válido';
                cctHint.className = 'cct-hint cct-valido';
            } else {
                cctHint.textContent = 'Formato: 2-3 letras + 7-10 dígitos (ej: GR0010001)';
                cctHint.className = 'cct-hint cct-invalido';
            }
        });
    }
</script>
</body>
</html>