<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
requerir_rol('admin');

$pageTitle   = 'Órdenes y pagos';
$pageSub     = 'Transacciones generadas desde el carrito de citas en línea';
$activeRoute = 'ordenes';

// Actualizar estado de pago de una orden
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['accion'] ?? '') === 'actualizar_pago') {
    $ordenId     = (int)($_POST['orden_id'] ?? 0);
    $nuevoEstado = $_POST['estado_pago'] ?? 'pendiente';

    if (in_array($nuevoEstado, ['pagado', 'pendiente', 'reembolsado'], true)) {
        $stmt = $pdo->prepare('UPDATE ordenes SET estado_pago = ? WHERE id = ?');
        $stmt->execute([$nuevoEstado, $ordenId]);

        // Sincronizar bandera de pago en las citas vinculadas a esa orden
        $pagadoFlag = ($nuevoEstado === 'pagado') ? 1 : 0;
        $stmtCitas = $pdo->prepare('UPDATE citas SET pagado = ? WHERE orden_id = ?');
        $stmtCitas->execute([$pagadoFlag, $ordenId]);

        $_SESSION['flash'] = ['tipo' => 'ok', 'texto' => 'Estado de pago actualizado correctamente.'];
    }
    header('Location: ordenes.php');
    exit;
}

// Consultar órdenes junto con los servicios agendados en cada una
$ordenes = $pdo->query("
    SELECT o.*,
           GROUP_CONCAT(CONCAT(s.nombre, ' (', DATE_FORMAT(c.fecha, '%d/%m'), ' ', TIME_FORMAT(c.hora, '%H:%i'), ')') SEPARATOR ' · ') AS detalle_citas,
           COUNT(c.id) AS total_citas
    FROM ordenes o
    LEFT JOIN citas c ON c.orden_id = o.id
    LEFT JOIN servicios s ON s.id = c.servicio_id
    GROUP BY o.id
    ORDER BY o.creado_en DESC
")->fetchAll();

// Totales rápidos para KPIs superiores
$totalRecaudado = 0.0;
$ordenesPagadas = 0;
foreach ($ordenes as $ord) {
    if ($ord['estado_pago'] === 'pagado') {
        $totalRecaudado += (float)$ord['total'];
        $ordenesPagadas++;
    }
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="kpi-grid" style="grid-template-columns: repeat(3, 1fr); margin-bottom: 32px;">
  <div class="card kpi">
    <div class="label">Ingresos confirmados</div>
    <div class="value mono">$<?= number_format($totalRecaudado, 2) ?></div>
  </div>
  <div class="card kpi">
    <div class="label">Órdenes pagadas</div>
    <div class="value mono"><?= $ordenesPagadas ?></div>
  </div>
  <div class="card kpi">
    <div class="label">Total de órdenes</div>
    <div class="value mono"><?= count($ordenes) ?></div>
  </div>
</div>

<div class="section-head">
  <div>
    <h2>Historial de órdenes en línea</h2>
    <p>Cada orden pagada genera automáticamente sus citas confirmadas en la agenda médica</p>
  </div>
</div>

<div class="table-wrap">
  <table>
    <thead>
      <tr>
        <th>Código</th>
        <th>Fecha</th>
        <th>Paciente</th>
        <th>Cédula / Teléfono</th>
        <th>Citas incluidas</th>
        <th>Método</th>
        <th>Total</th>
        <th>Estado</th>
        <th style="text-align:right;">Cambiar estado</th>
      </tr>
    </thead>
    <tbody>
      <?php if (empty($ordenes)): ?>
        <tr>
          <td colspan="9" style="text-align:center; padding:36px; color:var(--color-silver-mist);">
            Aún no se han registrado órdenes desde el carrito web.
          </td>
        </tr>
      <?php endif; ?>

      <?php foreach ($ordenes as $o): ?>
        <tr>
          <td><span class="mono" style="font-weight:500; color:var(--color-platinum);"><?= esc($o['codigo']) ?></span></td>
          <td class="cell-muted mono"><?= date('d/m/Y H:i', strtotime($o['creado_en'])) ?></td>
          <td>
            <div class="cell-name"><?= esc($o['cliente_nombre']) ?></div>
            <?php if (!empty($o['cliente_email'])): ?>
              <div class="cell-muted"><?= esc($o['cliente_email']) ?></div>
            <?php endif; ?>
          </td>
          <td>
            <div class="mono" style="font-size:13px;"><?= esc($o['cliente_cedula']) ?></div>
            <div class="cell-muted"><?= esc($o['cliente_telefono']) ?></div>
          </td>
          <td style="max-width:260px;">
            <div style="font-size:13px; color:var(--color-liquid-mist);"><?= esc($o['detalle_citas'] ?: 'Sin citas vinculadas') ?></div>
          </td>
          <td><span class="chip chip-neutral"><?= esc($o['metodo_pago']) ?></span></td>
          <td class="mono" style="font-weight:500; color:var(--color-lavender-phosphor);">$<?= number_format((float)$o['total'], 2) ?></td>
          <td>
            <?php if ($o['estado_pago'] === 'pagado'): ?>
              <span class="chip chip-good">Pagado</span>
            <?php elseif ($o['estado_pago'] === 'pendiente'): ?>
              <span class="chip chip-warning">Pendiente</span>
            <?php else: ?>
              <span class="chip chip-critical">Reembolsado</span>
            <?php endif; ?>
          </td>
          <td style="text-align:right;">
            <form method="post" style="display:inline-flex; margin:0;">
              <input type="hidden" name="accion" value="actualizar_pago">
              <input type="hidden" name="orden_id" value="<?= (int)$o['id'] ?>">
              <select name="estado_pago" onchange="this.form.submit()" style="padding:7px 10px; font-size:12px; width:auto;">
                <option value="pagado" <?= $o['estado_pago'] === 'pagado' ? 'selected' : '' ?>>Pagado</option>
                <option value="pendiente" <?= $o['estado_pago'] === 'pendiente' ? 'selected' : '' ?>>Pendiente</option>
                <option value="reembolsado" <?= $o['estado_pago'] === 'reembolsado' ? 'selected' : '' ?>>Reembolsado</option>
              </select>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>