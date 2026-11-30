<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
requerir_rol('medico');
$medicoId = $_SESSION['usuario']['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['accion'] ?? '') === 'crear') {
    $citaId = $_POST['cita_id'] !== '' ? (int)$_POST['cita_id'] : null;
    $pacienteId = (int)$_POST['paciente_id'];
    $fecha = $_POST['fecha'];

    // R3: si la historia viene de una cita, la cita manda sobre paciente y fecha
    if ($citaId !== null) {
        $stmt = $pdo->prepare("SELECT * FROM citas WHERE id = ? AND medico_id = ?");
        $stmt->execute([$citaId, $medicoId]);
        $cita = $stmt->fetch();
        if (!$cita) {
            $_SESSION['flash'] = ['tipo'=>'error','texto'=>'La cita seleccionada no es válida.'];
            header('Location: historias.php');
            exit;
        }
        $pacienteId = (int)$cita['paciente_id'];
        $fecha = $cita['fecha'];
    }

    $numOrNull = static fn(string $k) => (isset($_POST[$k]) && $_POST[$k] !== '') ? $_POST[$k] : null;

    try {
        $pdo->beginTransaction();
        $stmt = $pdo->prepare('INSERT INTO historias_clinicas
            (paciente_id, medico_id, cita_id, fecha, motivo, av_od, av_oi, pio_od, pio_oi,
             esf_od, cil_od, eje_od, esf_oi, cil_oi, eje_oi, diagnostico, tratamiento)
            VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)');
        $stmt->execute([
            $pacienteId, $medicoId, $citaId, $fecha, trim($_POST['motivo']),
            trim($_POST['av_od']), trim($_POST['av_oi']),
            $numOrNull('pio_od'), $numOrNull('pio_oi'),
            $numOrNull('esf_od'), $numOrNull('cil_od'), $numOrNull('eje_od'),
            $numOrNull('esf_oi'), $numOrNull('cil_oi'), $numOrNull('eje_oi'),
            trim($_POST['diagnostico']), trim($_POST['tratamiento']),
        ]);

        if ($citaId !== null) {
            $pdo->prepare("UPDATE citas SET estado = 'atendida', actualizado_por = ? WHERE id = ?")
                ->execute([$medicoId, $citaId]);
        }
        $pdo->commit();
        $_SESSION['flash'] = ['tipo'=>'ok','texto'=>'Historia clínica registrada.'];
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $_SESSION['flash'] = ['tipo'=>'error','texto'=>'No se pudo guardar la historia clínica: ' . $e->getMessage()];
    }

    header('Location: historias.php');
    exit;
}

$pacientes = $pdo->query('SELECT id, nombre, cedula FROM pacientes ORDER BY nombre')->fetchAll();
$pacienteFiltro = isset($_GET['paciente']) ? (int)$_GET['paciente'] : null;
$citaPreseleccionada = isset($_GET['cita_id']) ? (int)$_GET['cita_id'] : null;

// Citas de este médico que todavía no tienen una historia vinculada
$stmt = $pdo->prepare("
  SELECT c.id, c.fecha, c.hora, c.estado, p.nombre AS paciente, c.paciente_id
  FROM citas c JOIN pacientes p ON p.id = c.paciente_id
  WHERE c.medico_id = ? AND c.estado <> 'cancelada'
    AND NOT EXISTS (SELECT 1 FROM historias_clinicas h WHERE h.cita_id = c.id)
  ORDER BY c.fecha DESC, c.hora DESC
");
$stmt->execute([$medicoId]);
$citasDisponibles = $stmt->fetchAll();

// Verificar si el cita_id recibido por URL corresponde a una cita disponible válida
$abrirFormulario = false;
if ($citaPreseleccionada) {
    foreach ($citasDisponibles as $cd) {
        if ((int)$cd['id'] === $citaPreseleccionada) {
            $abrirFormulario = true;
            break;
        }
    }
}

$sql = "SELECT h.*, p.nombre AS paciente,
               c.fecha AS cita_fecha, c.hora AS cita_hora
        FROM historias_clinicas h
        JOIN pacientes p ON p.id=h.paciente_id
        LEFT JOIN citas c ON c.id = h.cita_id
        WHERE h.medico_id=?";
$params = [$medicoId];
if ($pacienteFiltro) { $sql .= " AND h.paciente_id=?"; $params[] = $pacienteFiltro; }
$sql .= " ORDER BY h.fecha DESC, h.id DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$historias = $stmt->fetchAll();

$fmtDioptria = static function ($v): string {
    if ($v === null) return '—';
    $f = (float)$v;
    return ($f > 0 ? '+' : '') . number_format($f, 2);
};

$pageTitle = 'Historias clínicas';
$pageSub = 'Exámenes registrados por ti';
$activeRoute = 'historias';
require __DIR__ . '/../includes/header.php';
?>

<div class="toolbar" style="display:flex; justify-content:flex-end; margin-bottom:16px;">
  <button class="btn btn-primary btn-sm" id="btnNuevaHistoria" style="<?= $abrirFormulario ? 'display:none;' : '' ?>" onclick="document.getElementById('formNueva').style.display='block'; this.style.display='none';">+ Nueva historia clínica</button>
</div>

<div class="card" id="formNueva" style="display:<?= $abrirFormulario ? 'block' : 'none' ?>; margin-bottom:20px">
  <form method="post" id="formHistoria">
    <input type="hidden" name="accion" value="crear">
    <div class="field">
      <label>Cita asociada</label>
      <select id="citaSelect" name="cita_id">
        <option value="">— Consulta espontánea, sin cita previa —</option>
        <?php foreach ($citasDisponibles as $c): ?>
          <option value="<?= $c['id'] ?>" data-paciente="<?= $c['paciente_id'] ?>" <?= ($abrirFormulario && (int)$c['id'] === $citaPreseleccionada) ? 'selected' : '' ?>>
            <?= date('d/m', strtotime($c['fecha'])) ?> <?= substr($c['hora'],0,5) ?> — <?= esc($c['paciente']) ?> (<?= esc($c['estado']) ?>)
          </option>
        <?php endforeach; ?>
      </select>
      <p class="cell-muted" style="margin:6px 0 0">Al elegir una cita, el paciente y la fecha quedan fijados por esa cita, y la cita pasa a "atendida" al guardar.</p>
    </div>
    <div id="camposManuales" class="field-row">
      <div class="field"><label>Paciente</label>
        <select id="pacienteSelect" name="paciente_id">
          <?php foreach ($pacientes as $p): ?><option value="<?= $p['id'] ?>" <?= $pacienteFiltro===(int)$p['id']?'selected':'' ?>><?= esc($p['nombre']) ?> — <?= esc($p['cedula']) ?></option><?php endforeach; ?>
        </select>
      </div>
      <div class="field"><label>Fecha</label><input id="fechaInput" type="date" name="fecha" value="<?= date('Y-m-d') ?>"></div>
    </div>
    <div class="field"><label>Motivo de consulta</label><input required name="motivo" placeholder="Ej. Visión borrosa de lejos"></div>
    <div class="field-row">
      <div class="field"><label>Agudeza visual OD</label><input name="av_od" placeholder="20/20"></div>
      <div class="field"><label>Agudeza visual OI</label><input name="av_oi" placeholder="20/20"></div>
    </div>
    <div class="field-row">
      <div class="field"><label>PIO OD (mmHg)</label><input type="number" step="0.1" name="pio_od" placeholder="14.0"></div>
      <div class="field"><label>PIO OI (mmHg)</label><input type="number" step="0.1" name="pio_oi" placeholder="14.0"></div>
    </div>

    <div style="margin:12px 0 6px; font-size:13px; font-weight:600;">Receta refractiva (opcional — conecta con Óptica)</div>
    <div class="field-row">
      <div class="field"><label>Esfera OD</label><input type="number" step="0.25" min="-25" max="25" name="esf_od" placeholder="-1.50"></div>
      <div class="field"><label>Cilindro OD</label><input type="number" step="0.25" min="-12" max="12" name="cil_od" placeholder="-0.75"></div>
      <div class="field"><label>Eje OD (0–180°)</label><input type="number" step="1" min="0" max="180" name="eje_od" placeholder="90"></div>
    </div>
    <div class="field-row">
      <div class="field"><label>Esfera OI</label><input type="number" step="0.25" min="-25" max="25" name="esf_oi" placeholder="-1.25"></div>
      <div class="field"><label>Cilindro OI</label><input type="number" step="0.25" min="-12" max="12" name="cil_oi" placeholder="-0.50"></div>
      <div class="field"><label>Eje OI (0–180°)</label><input type="number" step="1" min="0" max="180" name="eje_oi" placeholder="85"></div>
    </div>

    <div class="field"><label>Diagnóstico</label><input required name="diagnostico" placeholder="Ej. Miopía -2.50"></div>
    <div class="field"><label>Plan / tratamiento</label><textarea name="tratamiento" rows="2"></textarea></div>
    <button class="btn btn-primary" type="submit">Guardar historia</button>
  </form>
</div>

<script>
(function(){
  var citaSelect = document.getElementById('citaSelect');
  var camposManuales = document.getElementById('camposManuales');
  var pacienteSelect = document.getElementById('pacienteSelect');
  var fechaInput = document.getElementById('fechaInput');
  function actualizar(){
    var tieneCita = citaSelect.value !== '';
    camposManuales.style.display = tieneCita ? 'none' : '';
    pacienteSelect.required = !tieneCita;
    fechaInput.required = !tieneCita;
  }
  citaSelect.addEventListener('change', actualizar);
  actualizar();
})();
</script>

<?php if ($pacienteFiltro): ?>
  <p class="cell-muted">Mostrando historias de <b><?= esc($pacientes ? ($pacientes[array_search($pacienteFiltro, array_column($pacientes,'id'))]['nombre'] ?? '') : '') ?></b> — <a href="historias.php">ver todas</a></p>
<?php endif; ?>

<?php foreach ($historias as $h): ?>
  <?php
    $tieneRx = ($h['esf_od'] !== null || $h['cil_od'] !== null || $h['esf_oi'] !== null || $h['cil_oi'] !== null);
  ?>
  <div class="card" style="margin-bottom:14px">
    <div style="display:flex; justify-content:space-between; gap:10px; flex-wrap:wrap;">
      <div>
        <div class="cell-name"><?= esc($h['paciente']) ?></div>
        <div class="cell-muted"><?= esc($h['motivo']) ?></div>
      </div>
      <div class="cell-muted mono"><?= date('d/m/Y', strtotime($h['fecha'])) ?></div>
    </div>
    <div class="eyevals">
      <div class="eyeval"><div class="eo">AV OD</div><div class="ev"><?= esc($h['av_od'] ?: '—') ?></div></div>
      <div class="eyeval"><div class="eo">AV OI</div><div class="ev"><?= esc($h['av_oi'] ?: '—') ?></div></div>
      <div class="eyeval"><div class="eo">PIO OD</div><div class="ev"><?= $h['pio_od'] !== null ? $h['pio_od'].' mmHg' : '—' ?></div></div>
      <div class="eyeval"><div class="eo">PIO OI</div><div class="ev"><?= $h['pio_oi'] !== null ? $h['pio_oi'].' mmHg' : '—' ?></div></div>
    </div>
    <?php if ($tieneRx): ?>
      <div style="font-size:13px; margin-bottom:8px; padding:8px 10px; background:var(--bg); border-radius:6px;" class="mono">
        <b>Receta:</b>
        OD: Esf <?= $fmtDioptria($h['esf_od']) ?> / Cil <?= $fmtDioptria($h['cil_od']) ?> / Eje <?= $h['eje_od'] !== null ? $h['eje_od'].'°' : '—' ?>
        &nbsp;|&nbsp;
        OI: Esf <?= $fmtDioptria($h['esf_oi']) ?> / Cil <?= $fmtDioptria($h['cil_oi']) ?> / Eje <?= $h['eje_oi'] !== null ? $h['eje_oi'].'°' : '—' ?>
      </div>
    <?php endif; ?>
    <div style="font-size:13.5px"><b>Diagnóstico:</b> <?= esc($h['diagnostico']) ?></div>
    <?php if ($h['tratamiento']): ?><div style="font-size:13.5px; color:var(--muted); margin-top:4px"><b>Plan:</b> <?= esc($h['tratamiento']) ?></div><?php endif; ?>
    <div style="font-size:11.5px; color:var(--faint); margin-top:8px">
      <?= $h['cita_id'] ? 'Vinculada a la cita del ' . date('d/m/Y', strtotime($h['cita_fecha'])) . ' ' . substr($h['cita_hora'],0,5) : 'Sin cita asociada (consulta espontánea)' ?>
    </div>
  </div>
<?php endforeach; ?>
<?php if (!$historias): ?><p class="cell-muted">No hay historias clínicas registradas todavía.</p><?php endif; ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>