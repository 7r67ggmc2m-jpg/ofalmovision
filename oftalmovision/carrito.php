<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';

if (!isset($_SESSION['carrito'])) {
    $_SESSION['carrito'] = [];
}

define('CUPO_MAXIMO_RESERVA', 3);

$errores = [];
$total = 0.00;
$totalCupos = 0;

foreach ($_SESSION['carrito'] as &$itemRef) {
    if (!isset($itemRef['cantidad']) || (int)$itemRef['cantidad'] < 1) {
        $itemRef['cantidad'] = 1;
    }
    $total += (float)$itemRef['precio'] * (int)$itemRef['cantidad'];
    $totalCupos += (int)$itemRef['cantidad'];
}
unset($itemRef);

$medicos = $pdo->query("SELECT id, nombre, especialidad FROM usuarios WHERE rol = 'medico' ORDER BY nombre ASC")->fetchAll();

// 1. Acciones del carrito (eliminar servicio o actualizar cantidad/médico/fecha/hora)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? '';

    if ($accion === 'eliminar') {
        $uid = $_POST['uid'] ?? '';
        $_SESSION['carrito'] = array_values(array_filter($_SESSION['carrito'], function ($item) use ($uid) {
            return $item['uid'] !== $uid;
        }));
        header('Location: carrito.php');
        exit;
    }

    if ($accion === 'actualizar_agenda') {
        $uid = $_POST['uid'] ?? '';
        $nuevaCantidad = (int)($_POST['cantidad'] ?? 1);

        if ($nuevaCantidad < 1) {
            $errores[] = 'La cantidad mínima por servicio debe ser al menos 1 cupo.';
        } elseif ($nuevaCantidad > CUPO_MAXIMO_RESERVA) {
            $errores[] = 'Cupo insuficiente: el máximo permitido por reserva en línea es de ' . CUPO_MAXIMO_RESERVA . ' cupos por bloque horario.';
        } else {
            foreach ($_SESSION['carrito'] as &$item) {
                if ($item['uid'] === $uid) {
                    $item['cantidad']  = $nuevaCantidad;
                    $item['medico_id'] = (int)($_POST['medico_id'] ?? 0) ?: null;
                    $item['fecha']     = $_POST['fecha'] ?? '';
                    $item['hora']      = $_POST['hora'] ?? '';
                }
            }
            unset($item);
            header('Location: carrito.php');
            exit;
        }
    }

    // 2. Procesar pago simulado y confirmar citas
    if ($accion === 'procesar_checkout') {
        $nombre   = trim($_POST['cliente_nombre'] ?? '');
        $cedula   = trim($_POST['cliente_cedula'] ?? '');
        $fechaNac = trim($_POST['cliente_fecha_nacimiento'] ?? '');
        $telefono = trim($_POST['cliente_telefono'] ?? '');
        $email    = trim($_POST['cliente_email'] ?? '');
        $metodo   = $_POST['metodo_pago'] ?? 'tarjeta';

        if ($nombre === '')   $errores[] = 'El nombre del paciente es obligatorio.';
        if ($cedula === '')   $errores[] = 'El número de cédula es obligatorio.';
        if ($fechaNac === '') $errores[] = 'La fecha de nacimiento es obligatoria.';
        if ($telefono === '') $errores[] = 'El teléfono de contacto es obligatorio.';
        if (empty($_SESSION['carrito'])) $errores[] = 'No tienes servicios en el carrito.';

        // Validación básica de campos simulados según método de pago
        if ($metodo === 'tarjeta') {
            $numTarjeta = preg_replace('/\s+/', '', $_POST['card_number'] ?? '');
            $expTarjeta = trim($_POST['card_exp'] ?? '');
            $cvvTarjeta = trim($_POST['card_cvv'] ?? '');
            if (strlen($numTarjeta) < 13 || $expTarjeta === '' || strlen($cvvTarjeta) < 3) {
                $errores[] = 'Completa los datos de la tarjeta de prueba para simular el pago.';
            }
        } elseif ($metodo === 'transferencia') {
            $comprobante = trim($_POST['transfer_ref'] ?? '');
            if ($comprobante === '') {
                $errores[] = 'Ingresa el número de comprobante de transferencia de prueba.';
            }
        }

        // Validar cupos, especialista, fecha, hora y disponibilidad en agenda
        foreach ($_SESSION['carrito'] as $item) {
            $cant = (int)($item['cantidad'] ?? 1);
            if ($cant < 1 || $cant > CUPO_MAXIMO_RESERVA) {
                $errores[] = 'La cantidad solicitada para «' . $item['nombre'] . '» excede el cupo máximo disponible (' . CUPO_MAXIMO_RESERVA . ').';
                break;
            }
            if (empty($item['medico_id']) || empty($item['fecha']) || empty($item['hora'])) {
                $errores[] = 'Selecciona especialista, fecha y hora para «' . $item['nombre'] . '».';
                break;
            }

            $check = $pdo->prepare("SELECT COUNT(*) FROM citas WHERE medico_id = ? AND fecha = ? AND hora = ? AND estado != 'cancelada'");
            $check->execute([$item['medico_id'], $item['fecha'], $item['hora']]);
            if ((int)$check->fetchColumn() > 0) {
                $errores[] = 'El horario ' . $item['hora'] . ' del ' . $item['fecha'] . ' para «' . $item['nombre'] . '» ya está ocupado. Elige otra hora.';
                break;
            }
        }

        if (empty($errores)) {
            try {
                $pdo->beginTransaction();

                // Buscar paciente por cédula o registrarlo automáticamente
                $stmtPac = $pdo->prepare('SELECT id FROM pacientes WHERE cedula = ? LIMIT 1');
                $stmtPac->execute([$cedula]);
                $pacienteId = $stmtPac->fetchColumn();

                if (!$pacienteId) {
                    $stmtInsPac = $pdo->prepare('INSERT INTO pacientes (nombre, cedula, fecha_nacimiento, telefono) VALUES (?, ?, ?, ?)');
                    $stmtInsPac->execute([$nombre, $cedula, $fechaNac, $telefono]);
                    $pacienteId = $pdo->lastInsertId();
                }

                // Crear orden de pago simulado
                $codigoOrden = 'ORD-' . strtoupper(substr(uniqid(), -6));
                $stmtOrden = $pdo->prepare("
                    INSERT INTO ordenes (codigo, paciente_id, cliente_nombre, cliente_cedula, cliente_telefono, cliente_email, metodo_pago, total, estado_pago)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'pagado')
                ");
                $stmtOrden->execute([$codigoOrden, $pacienteId, $nombre, $cedula, $telefono, $email, $metodo, $total]);
                $ordenId = $pdo->lastInsertId();

                // Registrar cada servicio como cita confirmada
                $stmtCita = $pdo->prepare("
                    INSERT INTO citas (paciente_id, medico_id, servicio_id, orden_id, fecha, hora, tipo, precio, pagado, estado)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1, 'confirmada')
                ");

                foreach ($_SESSION['carrito'] as $item) {
                    $subtotalItem = (float)$item['precio'] * (int)$item['cantidad'];
                    $stmtCita->execute([
                        $pacienteId,
                        $item['medico_id'],
                        $item['servicio_id'],
                        $ordenId,
                        $item['fecha'],
                        $item['hora'],
                        $item['categoria'],
                        $subtotalItem,
                    ]);
                }

                $pdo->commit();
                $_SESSION['carrito'] = [];
                $_SESSION['flash_checkout_exito'] = 'Pedido SIMULADO registrado con éxito (no acredita cobro bancario real). Código de orden: ' . $codigoOrden . '.';
                header('Location: carrito.php?exito=1');
                exit;
            } catch (Exception $e) {
                $pdo->rollBack();
                $errores[] = 'No se pudo completar la reserva: ' . $e->getMessage();
            }
        }
    }
}

$flashExito = $_SESSION['flash_checkout_exito'] ?? null;
unset($_SESSION['flash_checkout_exito']);
$metodoActual = $_POST['metodo_pago'] ?? 'tarjeta';
$pastelClasses = ['pastel-mint', 'pastel-sky', 'pastel-cream', 'pastel-lilac', 'pastel-peach', 'pastel-sage'];
?>
<!doctype html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Carrito de Citas · OftalmoVisión</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:ital,opsz,wght@0,9..40,400..700;1,9..40,400..700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/css/style.css">
<style>
  .container-clinic {
    max-width: 1280px;
    margin: 0 auto;
    padding: 0 40px;
  }
  .clinic-nav {
    position: sticky;
    top: 0;
    z-index: 30;
    background-color: var(--color-paper-white);
    border-bottom: 1px solid var(--color-frost-gray);
    padding: 20px 0;
  }
  .checkout-grid {
    display: grid;
    grid-template-columns: 1.2fr 0.8fr;
    gap: 32px;
    margin-top: 32px;
    align-items: start;
  }
  .cart-item-card {
    border-radius: 24px;
    padding: 28px;
    margin-bottom: 20px;
    position: relative;
  }
  .item-meta {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 12px;
    padding-right: 40px;
    flex-wrap: wrap;
    gap: 8px;
  }
  .item-name {
    font-size: 22px;
    font-weight: 700;
    line-height: 1.25;
    color: var(--color-canopy-green);
    margin: 0 0 16px;
  }
  .inline-agenda-form {
    display: grid;
    grid-template-columns: 0.7fr 1.25fr 0.95fr 0.8fr;
    gap: 10px;
    margin-top: 16px;
    padding-top: 16px;
    border-top: 1px solid rgba(0, 0, 0, 0.12);
  }
  .summary-box {
    background-color: var(--color-paper-white);
    border-radius: 24px;
    padding: 32px;
    border: 1px solid var(--color-frost-gray);
  }
  .summary-row {
    display: flex;
    justify-content: space-between;
    font-size: 15px;
    color: var(--color-graphite);
    padding: 12px 0;
    border-bottom: 1px solid var(--color-frost-gray);
  }
  .summary-total {
    display: flex;
    justify-content: space-between;
    align-items: baseline;
    font-size: 30px;
    font-weight: 700;
    color: var(--color-canopy-green);
    padding-top: 16px;
  }
  .sim-notice {
    background-color: var(--color-cream);
    border: 1px solid #d97706;
    color: #78350f;
    border-radius: 12px;
    padding: 12px 14px;
    font-size: 12px;
    line-height: 1.45;
    margin-bottom: 16px;
  }
  .pay-panel {
    background-color: var(--color-sage-wash);
    border-radius: 16px;
    padding: 18px;
    margin-top: 14px;
  }
  .pay-badge {
    display: inline-block;
    font-size: 11px;
    font-weight: 700;
    letter-spacing: 0.04em;
    text-transform: uppercase;
    color: var(--color-canopy-green);
    margin-bottom: 12px;
  }
  .bank-list {
    list-style: none;
    margin: 0 0 14px;
    padding: 0;
    font-size: 13px;
    line-height: 1.7;
    color: var(--color-graphite);
  }
  .bank-list strong {
    color: var(--color-ink-black);
    font-weight: 600;
  }
  @media (max-width: 960px) {
    .container-clinic { padding: 0 20px; }
    .checkout-grid, .inline-agenda-form { grid-template-columns: 1fr; }
  }
</style>
</head>
<body>

<header class="clinic-nav">
  <div class="container-clinic" style="display:flex; justify-content:space-between; align-items:center; width:100%;">
    <a href="index.php" style="display:inline-flex; align-items:center; gap:10px;">
      <svg width="36" height="26" viewBox="0 0 64 44" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
        <path d="M12 19.5C18.5 11.2 28.5 9.2 39.5 13.8C47.5 17.1 54.2 18.2 59.5 13.5C55.5 21.8 47.8 23.2 38.2 19.2C27.5 14.8 18.8 15.2 12 19.5Z" fill="#0a3922"/>
        <path d="M4.5 28.5C10.5 22.8 18.2 23.5 27.5 27.2C36.8 30.8 45.2 29.2 51.5 22.8C45.8 32.5 36.2 35.2 25.5 31.2C16.8 27.9 10.2 26.8 4.5 28.5Z" fill="#0a3922"/>
        <path fill-rule="evenodd" clip-rule="evenodd" d="M31.5 16.5C35.6421 16.5 39 19.8579 39 24C39 28.1421 35.6421 31.5 31.5 31.5C27.3579 31.5 24 28.1421 24 24C24 22.45 24.47 21.01 25.28 19.81C25.1 20.25 25 20.73 25 21.25C25 23.3211 26.6789 25 28.75 25C30.8211 25 32.5 23.3211 32.5 21.25C32.5 19.42 31.19 17.89 29.45 17.56C30.1 17.2 30.78 16.5 31.5 16.5Z" fill="#1dbf73"/>
      </svg>
      <span style="font-size:20px; font-weight:700; letter-spacing:-0.02em; color:var(--color-canopy-green);">
        OftalmoVisión
      </span>
    </a>
    <a class="btn btn-nav-outline" href="index.php#catalogo">← Seguir explorando</a>
  </div>
</header>

<main class="container-clinic" style="padding-top: 48px; padding-bottom: 96px;">
  <div style="max-width: 760px;">
    <span class="chip" style="background-color:var(--color-paper-white); color:var(--color-indigo-bloom); margin-bottom:12px;">
      Agendamiento y checkout simulado
    </span>
    <h1 style="font-size: clamp(2rem, 4vw, 3rem); font-weight: 600; letter-spacing: -0.02em; margin-bottom: 10px;">
      Tu carrito de citas
    </h1>
    <p style="margin:0; font-size:17px;">
      Ajusta la cantidad de cupos (máx. <?= CUPO_MAXIMO_RESERVA ?> por turno), asigna especialista, fecha y hora, y genera tu orden simulada.
    </p>
  </div>

  <?php if ($flashExito): ?>
    <div class="card pastel-mint" style="margin-top:32px; padding:48px; text-align:center;">
      <div style="width:56px; height:56px; border-radius:9999px; background-color:var(--color-canopy-green); color:var(--color-paper-white); font-size:26px; display:inline-flex; align-items:center; justify-content:center; margin-bottom:16px;">✓</div>
      <span class="chip" style="background-color:var(--color-paper-white); color:var(--color-canopy-green); margin-bottom:12px;">TRANSACCIÓN SIMULADA</span>
      <h2 style="font-size:32px; font-weight:700; margin-bottom:12px;">Reserva confirmada</h2>
      <p style="font-size:17px; margin:0 auto 28px; max-width:580px; color:var(--color-canopy-green);"><?= esc($flashExito) ?></p>
      <a class="btn btn-primary" href="index.php">Volver al inicio</a>
    </div>
  <?php else: ?>

    <?php if (!empty($errores)): ?>
      <div class="flash flash-error" style="margin-top:24px;">
        <ul style="margin:0; padding-left:20px;">
          <?php foreach ($errores as $err): ?><li><?= esc($err) ?></li><?php endforeach; ?>
        </ul>
      </div>
    <?php endif; ?>

    <div class="checkout-grid">
      <!-- Columna izquierda: Servicios, cantidad de cupos y selección de horario -->
      <div>
        <div style="font-size:14px; font-weight:700; color:var(--color-indigo-bloom); margin-bottom:14px;">
          1. Cupos, horarios y especialistas
        </div>

        <?php if (empty($_SESSION['carrito'])): ?>
          <div class="card" style="padding:48px; text-align:center;">
            <p style="margin:0 0 24px; font-size:16px;">Aún no has agregado consultas ni exámenes a tu carrito.</p>
            <a class="btn btn-primary" href="index.php#catalogo">Ver catálogo de servicios</a>
          </div>
        <?php else: ?>
          <?php foreach ($_SESSION['carrito'] as $idx => $item): ?>
            <?php
              $pastel = $pastelClasses[$idx % count($pastelClasses)];
              $cantItem = (int)($item['cantidad'] ?? 1);
              $subtotalItem = (float)$item['precio'] * $cantItem;
            ?>
            <div class="cart-item-card <?= $pastel ?>">
              <form method="post" style="position:absolute; top:22px; right:22px; margin:0;">
                <input type="hidden" name="accion" value="eliminar">
                <input type="hidden" name="uid" value="<?= esc($item['uid']) ?>">
                <button type="submit" class="btn btn-sm" style="background:var(--color-paper-white); color:var(--status-critical); padding:6px 12px;" title="Quitar del carrito">✕</button>
              </form>

              <div class="item-meta">
                <span class="chip" style="background-color:var(--color-paper-white); color:var(--color-canopy-green);">
                  <?= $item['categoria'] === 'consulta' ? 'Consulta médica' : 'Examen diagnóstico' ?> · <?= (int)$item['duracion_min'] ?> min
                </span>
                <span class="mono" style="font-weight:700; font-size:17px; color:var(--color-canopy-green);">
                  $<?= number_format((float)$item['precio'], 2) ?> × <?= $cantItem ?> = $<?= number_format($subtotalItem, 2) ?>
                </span>
              </div>
              <h3 class="item-name"><?= esc($item['nombre']) ?></h3>

              <form method="post" action="carrito.php" style="margin:0;">
                <input type="hidden" name="accion" value="actualizar_agenda">
                <input type="hidden" name="uid" value="<?= esc($item['uid']) ?>">

                <div class="inline-agenda-form">
                  <div>
                    <label>Cupos (Máx. <?= CUPO_MAXIMO_RESERVA ?>)</label>
                    <input type="number" name="cantidad" value="<?= $cantItem ?>" onchange="this.form.submit()" required>
                  </div>

                  <div>
                    <label>Especialista</label>
                    <select name="medico_id" onchange="this.form.submit()" required>
                      <option value="">Seleccionar médico...</option>
                      <?php foreach ($medicos as $m): ?>
                        <option value="<?= (int)$m['id'] ?>" <?= $item['medico_id'] === (int)$m['id'] ? 'selected' : '' ?>>
                          <?= esc($m['nombre']) ?>
                        </option>
                      <?php endforeach; ?>
                    </select>
                  </div>

                  <div>
                    <label>Fecha</label>
                    <input type="date" name="fecha" value="<?= esc($item['fecha']) ?>" onchange="this.form.submit()" min="<?= date('Y-m-d') ?>" required>
                  </div>

                  <div>
                    <label>Hora</label>
                    <select name="hora" onchange="this.form.submit()" required>
                      <option value="">Hora...</option>
                      <?php
                        $horas = ['08:00','08:30','09:00','09:30','10:00','10:30','11:00','11:30','12:00','12:30','14:00','14:30','15:00','15:30','16:00','16:30','17:00','17:30'];
                        foreach ($horas as $h):
                      ?>
                        <option value="<?= $h ?>" <?= $item['hora'] === $h ? 'selected' : '' ?>><?= $h ?></option>
                      <?php endforeach; ?>
                    </select>
                  </div>
                </div>
              </form>
            </div>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>

      <!-- Columna derecha: Datos del paciente y pago simulado -->
      <div>
        <div style="font-size:14px; font-weight:700; color:var(--color-indigo-bloom); margin-bottom:14px;">
          2. Datos del paciente y pago simulado
        </div>
        <form method="post" action="carrito.php">
          <input type="hidden" name="accion" value="procesar_checkout">

          <div class="summary-box">
            <div class="sim-notice">
              <strong>Entorno de demostración (PAGO SIMULADO):</strong> Esta confirmación genera una orden de prueba en el sistema y no realiza cargos bancarios reales. Usa datos ficticios.
            </div>

            <div class="field">
              <label>Nombre completo del paciente</label>
              <input type="text" name="cliente_nombre" value="<?= esc($_POST['cliente_nombre'] ?? '') ?>" required placeholder="Ej. Rosa Elena Macías">
            </div>

            <div class="field-row">
              <div class="field">
                <label>Cédula de identidad (Ficticia)</label>
                <input type="text" name="cliente_cedula" value="<?= esc($_POST['cliente_cedula'] ?? '') ?>" required placeholder="Ej. 0999999991">
              </div>
              <div class="field">
                <label>Fecha de nacimiento</label>
                <input type="date" name="cliente_fecha_nacimiento" value="<?= esc($_POST['cliente_fecha_nacimiento'] ?? '') ?>" max="<?= date('Y-m-d') ?>" required>
              </div>
            </div>

            <div class="field-row">
              <div class="field">
                <label>Teléfono</label>
                <input type="tel" name="cliente_telefono" value="<?= esc($_POST['cliente_telefono'] ?? '') ?>" required placeholder="0990000001">
              </div>
              <div class="field">
                <label>Correo (Opcional)</label>
                <input type="email" name="cliente_email" value="<?= esc($_POST['cliente_email'] ?? '') ?>" placeholder="paciente.prueba@correo.com">
              </div>
            </div>

            <div class="field">
              <label>Método de pago simulado</label>
              <select name="metodo_pago" id="metodoPagoSelect" required>
                <option value="tarjeta" <?= $metodoActual === 'tarjeta' ? 'selected' : '' ?>>Tarjeta de Crédito / Débito (Simulado)</option>
                <option value="transferencia" <?= $metodoActual === 'transferencia' ? 'selected' : '' ?>>Transferencia Bancaria (Simulado)</option>
              </select>

              <!-- Panel dinámico: Tarjeta -->
              <div id="panelTarjeta" class="pay-panel" style="<?= $metodoActual === 'tarjeta' ? '' : 'display:none;' ?>">
                <div class="pay-badge">Pasarela de Prueba · Pago Simulado</div>
                <div class="field" style="margin-bottom:12px;">
                  <label>Número de tarjeta de prueba</label>
                  <input type="text" id="cardNumberInput" name="card_number" maxlength="19" class="mono" placeholder="4532 0000 0000 8910" value="<?= esc($_POST['card_number'] ?? '') ?>">
                </div>
                <div class="field-row">
                  <div class="field" style="margin-bottom:0;">
                    <label>Vencimiento (MM/AA)</label>
                    <input type="text" id="cardExpInput" name="card_exp" maxlength="5" class="mono" placeholder="08/29" value="<?= esc($_POST['card_exp'] ?? '') ?>">
                  </div>
                  <div class="field" style="margin-bottom:0;">
                    <label>Código CVV</label>
                    <input type="password" id="cardCvvInput" name="card_cvv" maxlength="4" class="mono" placeholder="123" value="<?= esc($_POST['card_cvv'] ?? '') ?>">
                  </div>
                </div>
              </div>

              <!-- Panel dinámico: Transferencia -->
              <div id="panelTransferencia" class="pay-panel" style="<?= $metodoActual === 'transferencia' ? '' : 'display:none;' ?>">
                <div class="pay-badge">Transferencia Simulada · Datos Referenciales</div>
                <ul class="bank-list">
                  <li><strong>Banco:</strong> Banco Pichincha (Demo)</li>
                  <li><strong>Tipo de cuenta:</strong> Corriente N.º <span class="mono">2100849312</span></li>
                  <li><strong>Beneficiario:</strong> Centro Oftalmológico OftalmoVisión S.A.</li>
                </ul>
                <div class="field" style="margin-bottom:0;">
                  <label>Número de comprobante simulado</label>
                  <input type="text" name="transfer_ref" class="mono" placeholder="Ej. TRF-984321" value="<?= esc($_POST['transfer_ref'] ?? '') ?>">
                </div>
              </div>
            </div>

            <div style="margin: 24px 0; border-top: 1px solid var(--color-frost-gray); padding-top: 12px;">
              <div class="summary-row">
                <span>Subtotal (<?= count($_SESSION['carrito']) ?> servicio<?= count($_SESSION['carrito']) === 1 ? '' : 's' ?>, <?= $totalCupos ?> cupo<?= $totalCupos === 1 ? '' : 's' ?>)</span>
                <span class="mono">$<?= number_format($total, 2) ?></span>
              </div>
              <div class="summary-total">
                <span>Total</span>
                <span class="mono">$<?= number_format($total, 2) ?></span>
              </div>
            </div>

            <button type="submit" class="btn btn-primary" style="width:100%; padding:16px; font-size:16px;" <?= empty($_SESSION['carrito']) ? 'disabled' : '' ?>>
              Confirmar pedido simulado
            </button>
          </div>
        </form>
      </div>
    </div>
  <?php endif; ?>
</main>

<script>
(function(){
  const sel = document.getElementById('metodoPagoSelect');
  const pTarjeta = document.getElementById('panelTarjeta');
  const pTransf  = document.getElementById('panelTransferencia');
  if (!sel || !pTarjeta || !pTransf) return;

  function togglePayPanel() {
    if (sel.value === 'transferencia') {
      pTarjeta.style.display = 'none';
      pTransf.style.display  = 'block';
    } else {
      pTarjeta.style.display = 'block';
      pTransf.style.display  = 'none';
    }
  }
  sel.addEventListener('change', togglePayPanel);

  const cardInput = document.getElementById('cardNumberInput');
  if (cardInput) {
    cardInput.addEventListener('input', function(e) {
      let v = e.target.value.replace(/\D/g, '').substring(0, 16);
      e.target.value = v.replace(/(\d{4})(?=\d)/g, '$1 ');
    });
  }

  const expInput = document.getElementById('cardExpInput');
  if (expInput) {
    expInput.addEventListener('input', function(e) {
      let v = e.target.value.replace(/\D/g, '').substring(0, 4);
      if (v.length >= 3) {
        v = v.substring(0, 2) + '/' + v.substring(2);
      }
      e.target.value = v;
    });
  }
})();
</script>

</body>
</html>