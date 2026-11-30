<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
requerir_rol('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? '';

    if ($accion === 'crear') {
        $stmt = $pdo->prepare('INSERT INTO horarios_medico (medico_id, dia_semana, hora_inicio, hora_fin) VALUES (?,?,?,?)');
        $stmt->execute([
            (int)$_POST['medico_id'],
            $_POST['dia_semana'],
            $_POST['hora_inicio'],
            $_POST['hora_fin'],
        ]);
        $_SESSION['flash'] = ['tipo'=>'ok','texto'=>'Horario agregado.'];
    }

    if ($accion === 'eliminar') {
        $pdo->prepare('DELETE FROM horarios_medico WHERE id = ?')->execute([(int)$_POST['id']]);
        $_SESSION['flash'] = ['tipo'=>'ok','texto'=>'Horario eliminado.'];
    }

    header('Location: horarios.php');
    exit;
}

$medicos = $pdo->query("SELECT id, nombre, especialidad FROM usuarios WHERE rol='medico' AND activo=1 ORDER BY nombre")->fetchAll();

$stmt = $pdo->query("
  SELECT h.*, u.nombre AS medico
  FROM horarios_medico h JOIN usuarios u ON u.id = h.medico_id
  ORDER BY u.nombre, FIELD(h.dia_semana,'Lunes','Martes','Miércoles','Jueves','Viernes','Sábado')
");
$horarios = $stmt->fetchAll();
$porMedico = [];
foreach ($horarios as $h) { $porMedico[$h['medico']][] = $h; }

$dias = ['Lunes','Martes','Miércoles','Jueves','Viernes','Sábado'];

$pageTitle = 'Horarios de atención';
$pageSub = 'Días y horas en que cada médico atiende';
$activeRoute = 'horarios';
require __DIR__ . '/../includes/header.php';
?>

<div class="card" style="margin-bottom:26px">
  <div class="section-head" style="margin-top:0"><div><h2>Agregar horario</h2></div></div>
  <form method="post" class="field-row" style="align-items:flex-end; display:grid; grid-template-columns:2fr 1fr 1fr 1fr auto; gap:12px;">
    <input type="hidden" name="accion" value="crear">
    <div class="field" style="margin:0"><label>Médico</label>
      <select name="medico_id" required>
        <?php foreach ($medicos as $m): ?><option value="<?= $m['id'] ?>"><?= esc($m['nombre']) ?> — <?= esc($m['especialidad']) ?></option><?php endforeach; ?>
      </select>
    </div>
    <div class="field" style="margin:0"><label>Día</label>
      <select name="dia_semana" required><?php foreach ($dias as $d): ?><option><?= $d ?></option><?php endforeach; ?></select>
    </div>
    <div class="field" style="margin:0"><label>Hora inicio</label><input type="time" name="hora_inicio" required value="08:00"></div>
    <div class="field" style="margin:0"><label>Hora fin</label><input type="time" name="hora_fin" required value="13:00"></div>
    <button class="btn btn-primary" type="submit">Agregar</button>
  </form>
</div>

<?php if (!$porMedico): ?>
  <p class="cell-muted">Todavía no hay horarios registrados.</p>
<?php endif; ?>

<?php foreach ($porMedico as $medico => $items): ?>
  <div class="section-head"><div><h2><?= esc($medico) ?></h2></div></div>
  <div class="table-wrap" style="margin-bottom:20px">
    <table>
      <thead><tr><th>Día</th><th>Desde</th><th>Hasta</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($items as $h): ?>
        <tr>
          <td><?= esc($h['dia_semana']) ?></td>
          <td class="mono"><?= substr($h['hora_inicio'],0,5) ?></td>
          <td class="mono"><?= substr($h['hora_fin'],0,5) ?></td>
          <td class="row-actions">
            <form method="post"><input type="hidden" name="accion" value="eliminar"><input type="hidden" name="id" value="<?= $h['id'] ?>">
              <button class="btn btn-sm btn-danger" type="submit" onclick="return confirm('¿Eliminar este horario?')">Eliminar</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
<?php endforeach; ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>
