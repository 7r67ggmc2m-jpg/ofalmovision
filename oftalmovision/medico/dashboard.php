<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
requerir_rol('medico');
$medicoId = $_SESSION['usuario']['id'];

$citasHoy = $pdo->prepare("SELECT COUNT(*) FROM citas WHERE medico_id=? AND fecha=CURDATE() AND estado <> 'cancelada'");
$citasHoy->execute([$medicoId]);
$citasHoy = $citasHoy->fetchColumn();

// Cuenta cada cita marcada como 'atendida' en la agenda del médico
$citasAtendidas = $pdo->prepare("SELECT COUNT(*) FROM citas WHERE medico_id=? AND estado='atendida'");
$citasAtendidas->execute([$medicoId]);
$citasAtendidas = $citasAtendidas->fetchColumn();

$citasPendientes = $pdo->prepare("SELECT COUNT(*) FROM citas WHERE medico_id=? AND estado='pendiente'");
$citasPendientes->execute([$medicoId]);
$citasPendientes = $citasPendientes->fetchColumn();

$stmt = $pdo->prepare("
  SELECT c.hora, c.tipo, c.estado, p.nombre AS paciente
  FROM citas c JOIN pacientes p ON p.id=c.paciente_id
  WHERE c.medico_id=? AND c.fecha=CURDATE() ORDER BY c.hora
");
$stmt->execute([$medicoId]);
$agendaHoy = $stmt->fetchAll();

$chipClass = ['confirmada'=>'chip-good','pendiente'=>'chip-warning','atendida'=>'chip-neutral','cancelada'=>'chip-critical'];

$pageTitle = 'Panel general';
$pageSub = 'Hola, ' . $_SESSION['usuario']['nombre'];
$activeRoute = 'dashboard';
require __DIR__ . '/../includes/header.php';
?>

<div class="kpi-grid">
  <div class="card kpi"><div class="label">Citas hoy</div><div class="value mono"><?= $citasHoy ?></div></div>
  <div class="card kpi"><div class="label">Citas atendidas</div><div class="value mono"><?= $citasAtendidas ?></div></div>
  <div class="card kpi"><div class="label">Citas pendientes</div><div class="value mono"><?= $citasPendientes ?></div></div>
</div>

<div class="section-head">
  <div><h2>Tu agenda de hoy</h2><p><?= esc(fechaLarga(date('Y-m-d'))) ?></p></div>
  <a class="btn btn-sm" href="citas.php">Ver agenda completa →</a>
</div>
<div class="table-wrap">
  <table>
    <thead><tr><th>Hora</th><th>Paciente</th><th>Tipo</th><th>Estado</th></tr></thead>
    <tbody>
    <?php if (!$agendaHoy): ?><tr><td colspan="4" class="cell-muted">No tienes citas hoy.</td></tr><?php endif; ?>
    <?php foreach ($agendaHoy as $c): ?>
      <tr>
        <td class="mono"><?= substr($c['hora'],0,5) ?></td>
        <td class="cell-name"><?= esc($c['paciente']) ?></td>
        <td class="cell-muted"><?= esc($c['tipo']) ?></td>
        <td><span class="chip <?= $chipClass[$c['estado']] ?? '' ?>"><?= esc($c['estado']) ?></span></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>

<?php
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
requerir_rol('medico');
$medicoId = $_SESSION['usuario']['id'];