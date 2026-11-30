<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/validaciones.php';
requerir_rol('admin');
$adminId = $_SESSION['usuario']['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? '';

    if ($accion === 'estado') {
        $pdo->prepare('UPDATE citas SET estado = ?, actualizado_por = ? WHERE id = ?')
            ->execute([$_POST['estado'], $adminId, (int)$_POST['id']]);
        header('Location: citas.php' . (isset($_GET['medico']) ? '?medico='.(int)$_GET['medico'] : ''));
        exit;
    }

    if ($accion === 'crear') {
        $medicoId = (int)$_POST['medico_id']; $fecha = $_POST['fecha']; $hora = $_POST['hora'];
        $error = validarCita($pdo, $medicoId, $fecha, $hora);
        if ($error !== '') {
            $_SESSION['flash'] = ['tipo'=>'error','texto'=>$error];
        } else {
            $stmt = $pdo->prepare('INSERT INTO citas (paciente_id, medico_id, fecha, hora, tipo, estado, actualizado_por) VALUES (?,?,?,?,?,"pendiente",?)');
            $stmt->execute([(int)$_POST['paciente_id'], $medicoId, $fecha, $hora, $_POST['tipo'], $adminId]);
            $_SESSION['flash'] = ['tipo'=>'ok','texto'=>'Cita agendada.'];
        }
        header('Location: citas.php');
        exit;
    }
}

$medicos = $pdo->query("SELECT id, nombre FROM usuarios WHERE rol='medico' AND activo=1 ORDER BY nombre")->fetchAll();
$pacientes = $pdo->query('SELECT id, nombre, cedula FROM pacientes ORDER BY nombre')->fetchAll();
$medicoFiltro = isset($_GET['medico']) && $_GET['medico'] !== '' ? (int)$_GET['medico'] : null;

$sql = "SELECT c.*, p.nombre AS paciente, u.nombre AS medico, a.nombre AS actualizado_por_nombre
        FROM citas c
        JOIN pacientes p ON p.id=c.paciente_id
        JOIN usuarios u ON u.id=c.medico_id
        LEFT JOIN usuarios a ON a.id=c.actualizado_por";
$params = [];
if ($medicoFiltro) { $sql .= " WHERE c.medico_id = ?"; $params[] = $medicoFiltro; }
$sql .= " ORDER BY c.fecha, c.hora";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$citas = $stmt->fetchAll();

$chipClass = ['confirmada'=>'chip-good','pendiente'=>'chip-warning','atendida'=>'chip-neutral','cancelada'=>'chip-critical'];
$estados = ['pendiente','confirmada','atendida','cancelada'];

$pageTitle = 'Todas las citas';
$pageSub = 'Agenda completa de la clínica, por médico';
$activeRoute = 'citas';
require __DIR__ . '/../includes/header.php';
?>

<div class="toolbar" style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px; flex-wrap:wrap; gap:10px;">
  <form method="get" style="display:flex; gap:10px; align-items:center;">
    <label style="margin:0">Filtrar por médico</label>
    <select name="medico" onchange="this.form.submit()" style="width:auto">
      <option value="">Todos</option>
      <?php foreach ($medicos as $m): ?>
        <option value="<?= $m['id'] ?>" <?= $medicoFiltro===(int)$m['id']?'selected':'' ?>><?= esc($m['nombre']) ?></option>
      <?php endforeach; ?>
    </select>
    <span class="cell-muted"><?= count($citas) ?> citas</span>
  </form>
  <button class="btn btn-primary btn-sm" onclick="document.getElementById('formNueva').style.display='block'; this.style.display='none';">+ Nueva cita</button>
</div>

<div class="card" id="formNueva" style="display:none; margin-bottom:20px">
  <form method="post">
    <input type="hidden" name="accion" value="crear">
    <div class="field-row">
      <div class="field"><label>Paciente</label>
        <select required name="paciente_id">
          <?php foreach ($pacientes as $p): ?><option value="<?= $p['id'] ?>"><?= esc($p['nombre']) ?> — <?= esc($p['cedula']) ?></option><?php endforeach; ?>
        </select>
      </div>
      <div class="field"><label>Médico</label>
        <select required name="medico_id">
          <?php foreach ($medicos as $m): ?><option value="<?= $m['id'] ?>"><?= esc($m['nombre']) ?></option><?php endforeach; ?>
        </select>
      </div>
    </div>
    <div class="field-row">
      <div class="field"><label>Fecha</label><input required type="date" name="fecha" value="<?= date('Y-m-d') ?>"></div>
      <div class="field"><label>Hora</label><input required type="time" name="hora" value="09:00"></div>
    </div>
    <div class="field"><label>Tipo de cita</label>
      <select name="tipo"><option>Consulta</option><option>Control</option><option>Pre-quirúrgico</option><option>Cirugía</option></select>
    </div>
    <p class="cell-muted" style="margin:0 0 12px">Se valida contra el horario del médico y contra sus citas ya agendadas.</p>
    <button class="btn btn-primary" type="submit">Agendar</button>
  </form>
</div>

<div class="table-wrap">
  <table>
    <thead><tr><th>Fecha</th><th>Hora</th><th>Paciente</th><th>Médico</th><th>Tipo</th><th>Estado</th><th>Últ. cambio por</th></tr></thead>
    <tbody>
    <?php foreach ($citas as $c): ?>
      <tr>
        <td class="cell-muted mono"><?= date('d/m/Y', strtotime($c['fecha'])) ?></td>
        <td class="mono"><?= substr($c['hora'],0,5) ?></td>
        <td class="cell-name"><?= esc($c['paciente']) ?></td>
        <td><?= esc($c['medico']) ?></td>
        <td class="cell-muted"><?= esc($c['tipo']) ?></td>
        <td>
          <form method="post" style="display:inline">
            <input type="hidden" name="accion" value="estado">
            <input type="hidden" name="id" value="<?= $c['id'] ?>">
            <select name="estado" onchange="this.form.submit()" class="chip <?= $chipClass[$c['estado']] ?? '' ?>" style="width:auto; border:none; padding:3px 8px;">
              <?php foreach ($estados as $e): ?><option value="<?= $e ?>" <?= $e===$c['estado']?'selected':'' ?>><?= ucfirst($e) ?></option><?php endforeach; ?>
            </select>
          </form>
        </td>
        <td class="cell-muted"><?= esc($c['actualizado_por_nombre'] ?? '—') ?></td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$citas): ?><tr><td colspan="7" class="cell-muted">No hay citas registradas.</td></tr><?php endif; ?>
    </tbody>
  </table>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
