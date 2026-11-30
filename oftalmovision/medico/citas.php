<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/validaciones.php';
requerir_rol('medico');
$medicoId = $_SESSION['usuario']['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? '';

    if ($accion === 'crear') {
        $fecha = $_POST['fecha']; $hora = $_POST['hora'];
        $error = validarCita($pdo, $medicoId, $fecha, $hora);
        if ($error !== '') {
            $_SESSION['flash'] = ['tipo'=>'error','texto'=>$error];
        } else {
            $stmt = $pdo->prepare('INSERT INTO citas (paciente_id, medico_id, fecha, hora, tipo, estado, actualizado_por) VALUES (?,?,?,?,?,"pendiente",?)');
            $stmt->execute([(int)$_POST['paciente_id'], $medicoId, $fecha, $hora, $_POST['tipo'], $medicoId]);
            $_SESSION['flash'] = ['tipo'=>'ok','texto'=>'Cita agendada.'];
        }
    }

    if ($accion === 'estado') {
        $stmt = $pdo->prepare('UPDATE citas SET estado = ?, actualizado_por = ? WHERE id = ? AND medico_id = ?');
        $stmt->execute([$_POST['estado'], $medicoId, (int)$_POST['id'], $medicoId]);
    }

    header('Location: citas.php');
    exit;
}

$pacientes = $pdo->query('SELECT id, nombre, cedula FROM pacientes ORDER BY nombre')->fetchAll();

$stmt = $pdo->prepare("
  SELECT c.*, p.nombre AS paciente,
         (SELECT COUNT(*) FROM historias_clinicas h WHERE h.cita_id = c.id) AS tiene_historia
  FROM citas c JOIN pacientes p ON p.id=c.paciente_id
  WHERE c.medico_id = ?
  ORDER BY c.fecha, c.hora
");
$stmt->execute([$medicoId]);
$citas = $stmt->fetchAll();
$porDia = [];
foreach ($citas as $c) { $porDia[$c['fecha']][] = $c; }

$estados = ['pendiente','confirmada','atendida','cancelada'];
$chipClass = ['confirmada'=>'chip-good','pendiente'=>'chip-warning','atendida'=>'chip-neutral','cancelada'=>'chip-critical'];

$pageTitle = 'Mi agenda';
$pageSub = 'Citas asignadas a tu consulta';
$activeRoute = 'citas';
require __DIR__ . '/../includes/header.php';
?>

<div class="toolbar" style="display:flex; justify-content:flex-end; margin-bottom:16px;">
  <button class="btn btn-primary btn-sm" onclick="document.getElementById('formNueva').style.display='block'; this.style.display='none';">+ Nueva cita</button>
</div>

<div class="card" id="formNueva" style="display:none; margin-bottom:20px">
  <form method="post">
    <input type="hidden" name="accion" value="crear">
    <div class="field"><label>Paciente</label>
      <select required name="paciente_id">
        <?php foreach ($pacientes as $p): ?><option value="<?= $p['id'] ?>"><?= esc($p['nombre']) ?> — <?= esc($p['cedula']) ?></option><?php endforeach; ?>
      </select>
    </div>
    <div class="field-row">
      <div class="field"><label>Fecha</label><input required type="date" name="fecha" value="<?= date('Y-m-d') ?>"></div>
      <div class="field"><label>Hora</label><input required type="time" name="hora" value="09:00"></div>
    </div>
    <div class="field"><label>Tipo de cita</label>
      <select name="tipo"><option>Consulta</option><option>Control</option><option>Pre-quirúrgico</option><option>Cirugía</option></select>
    </div>
    <p class="cell-muted" style="margin:0 0 12px">Se valida contra tu horario registrado y contra tus citas ya agendadas.</p>
    <button class="btn btn-primary" type="submit">Agendar</button>
  </form>
</div>

<?php if (!$porDia): ?><p class="cell-muted">No tienes citas registradas.</p><?php endif; ?>
<?php foreach ($porDia as $fecha => $items): ?>
  <div class="section-head"><div><h2><?= esc(fechaLarga($fecha)) ?></h2></div></div>
  <?php foreach ($items as $c): ?>
    <div class="card" style="display:flex; align-items:center; gap:14px; padding:12px 16px; margin-bottom:8px;">
      <div class="mono" style="font-weight:600; width:50px"><?= substr($c['hora'],0,5) ?></div>
      <div style="flex:1">
        <div class="cell-name"><?= esc($c['paciente']) ?></div>
        <div class="cell-muted"><?= esc($c['tipo']) ?><?= $c['tiene_historia'] ? ' · historia registrada' : '' ?></div>
      </div>
      <?php if (!$c['tiene_historia'] && in_array($c['estado'], ['pendiente', 'confirmada'], true)): ?>
        <a class="btn btn-sm" href="historias.php?cita_id=<?= $c['id'] ?>">Atender</a>
      <?php elseif (!$c['tiene_historia'] && $c['estado'] === 'atendida'): ?>
        <a class="btn btn-sm" href="historias.php?cita_id=<?= $c['id'] ?>">+ Historia</a>
      <?php endif; ?>
      <form method="post">
        <input type="hidden" name="accion" value="estado">
        <input type="hidden" name="id" value="<?= $c['id'] ?>">
        <select name="estado" onchange="this.form.submit()" class="chip <?= $chipClass[$c['estado']] ?? '' ?>" style="width:auto; border:none; padding:3px 8px;">
          <?php foreach ($estados as $e): ?><option value="<?= $e ?>" <?= $e===$c['estado']?'selected':'' ?>><?= ucfirst($e) ?></option><?php endforeach; ?>
        </select>
      </form>
    </div>
  <?php endforeach; ?>
<?php endforeach; ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>