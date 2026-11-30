<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
requerir_rol('admin');

$totalMedicos = $pdo->query("SELECT COUNT(*) FROM usuarios WHERE rol='medico' AND activo=1")->fetchColumn();
$totalPacientes = $pdo->query("SELECT COUNT(*) FROM pacientes")->fetchColumn();
$citasHoy = $pdo->query("SELECT COUNT(*) FROM citas WHERE fecha = CURDATE()")->fetchColumn();
$citasPendientes = $pdo->query("SELECT COUNT(*) FROM citas WHERE estado='pendiente'")->fetchColumn();

$stmt = $pdo->query("
  SELECT c.hora, c.tipo, c.estado, p.nombre AS paciente, u.nombre AS medico
  FROM citas c
  JOIN pacientes p ON p.id = c.paciente_id
  JOIN usuarios u ON u.id = c.medico_id
  WHERE c.fecha = CURDATE()
  ORDER BY c.hora
");
$agendaHoy = $stmt->fetchAll();

$chipClass = ['confirmada'=>'chip-good','pendiente'=>'chip-warning','atendida'=>'chip-neutral','cancelada'=>'chip-critical'];

$pageTitle = 'Panel general';
$pageSub = 'Vista general de toda la clínica';
$activeRoute = 'dashboard';
require __DIR__ . '/../includes/header.php';
?>

<div class="kpi-grid">
  <div class="card kpi"><div class="label">Médicos activos</div><div class="value mono"><?= $totalMedicos ?></div></div>
  <div class="card kpi"><div class="label">Pacientes registrados</div><div class="value mono"><?= $totalPacientes ?></div></div>
  <div class="card kpi"><div class="label">Citas hoy</div><div class="value mono"><?= $citasHoy ?></div></div>
  <div class="card kpi"><div class="label">Citas pendientes</div><div class="value mono"><?= $citasPendientes ?></div></div>
</div>

<div class="section-head">
  <div><h2>Agenda de hoy — todos los médicos</h2><p><?= esc(fechaLarga(date('Y-m-d'))) ?></p></div>
  <a class="btn btn-sm" href="citas.php">Ver todas las citas →</a>
</div>

<div class="table-wrap">
  <table>
    <thead><tr><th>Hora</th><th>Paciente</th><th>Médico</th><th>Tipo</th><th>Estado</th></tr></thead>
    <tbody>
    <?php if (!$agendaHoy): ?>
      <tr><td colspan="5" class="cell-muted">No hay citas registradas para hoy.</td></tr>
    <?php endif; ?>
    <?php foreach ($agendaHoy as $c): ?>
      <tr>
        <td class="mono"><?= esc(substr($c['hora'],0,5)) ?></td>
        <td class="cell-name"><?= esc($c['paciente']) ?></td>
        <td><?= esc($c['medico']) ?></td>
        <td class="cell-muted"><?= esc($c['tipo']) ?></td>
        <td><span class="chip <?= $chipClass[$c['estado']] ?? 'chip-neutral' ?>"><?= esc($c['estado']) ?></span></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
