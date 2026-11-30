<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/validaciones.php';
requerir_rol('medico');
$medicoId = $_SESSION['usuario']['id'];

$errorForm = '';
$valores = ['nombre'=>'','cedula'=>'','fecha_nacimiento'=>'','sexo'=>'F','telefono'=>''];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['accion'] ?? '') === 'crear') {
    $valores = [
        'nombre' => trim($_POST['nombre'] ?? ''),
        'cedula' => trim($_POST['cedula'] ?? ''),
        'fecha_nacimiento' => $_POST['fecha_nacimiento'] ?? '',
        'sexo' => $_POST['sexo'] ?? 'F',
        'telefono' => trim($_POST['telefono'] ?? ''),
    ];

    if (!cedulaValidaEcuador($valores['cedula'])) {
        $errorForm = 'La cédula no es válida. Verifica los 10 dígitos.';
    } elseif ($valores['fecha_nacimiento'] === '' || strtotime($valores['fecha_nacimiento']) > time()) {
        $errorForm = 'La fecha de nacimiento no es válida.';
    } else {
        $existe = $pdo->prepare('SELECT id FROM pacientes WHERE cedula = ?');
        $existe->execute([$valores['cedula']]);
        if ($existe->fetch()) {
            $errorForm = 'Ya existe un paciente registrado con esa cédula.';
        } else {
            $stmt = $pdo->prepare('INSERT INTO pacientes (nombre, cedula, fecha_nacimiento, sexo, telefono) VALUES (?,?,?,?,?)');
            $stmt->execute([$valores['nombre'], $valores['cedula'], $valores['fecha_nacimiento'], $valores['sexo'], $valores['telefono']]);
            $_SESSION['flash'] = ['tipo'=>'ok','texto'=>'Paciente registrado.'];
            header('Location: pacientes.php');
            exit;
        }
    }
}

$buscar = trim($_GET['q'] ?? '');
$sql = "SELECT * FROM pacientes" . ($buscar !== '' ? " WHERE nombre LIKE ? OR cedula LIKE ?" : "") . " ORDER BY nombre";
$stmt = $pdo->prepare($sql);
$stmt->execute($buscar !== '' ? ["%$buscar%", "%$buscar%"] : []);
$pacientes = $stmt->fetchAll();

$pageTitle = 'Pacientes';
$pageSub = 'Catálogo compartido de la clínica';
$activeRoute = 'pacientes';
require __DIR__ . '/../includes/header.php';
?>

<div class="toolbar" style="display:flex; gap:10px; align-items:center; margin-bottom:16px; flex-wrap:wrap;">
  <form method="get" style="flex:1; min-width:200px; max-width:320px">
    <input type="text" name="q" placeholder="Buscar por nombre o cédula…" value="<?= esc($buscar) ?>">
  </form>
  <span class="cell-muted"><?= count($pacientes) ?> pacientes</span>
  <button class="btn btn-primary btn-sm" style="margin-left:auto" id="btnMostrarForm" onclick="document.getElementById('formNuevo').style.display='block'; this.style.display='none';">+ Nuevo paciente</button>
</div>

<div class="card" id="formNuevo" style="<?= $errorForm ? '' : 'display:none;' ?> margin-bottom:20px">
  <?php if ($errorForm): ?><div class="flash flash-error"><?= esc($errorForm) ?></div><?php endif; ?>
  <form method="post">
    <input type="hidden" name="accion" value="crear">
    <div class="field-row">
      <div class="field"><label>Nombre completo</label><input required name="nombre" value="<?= esc($valores['nombre']) ?>"></div>
      <div class="field"><label>Cédula</label><input required name="cedula" maxlength="10" pattern="\d{10}" value="<?= esc($valores['cedula']) ?>" placeholder="10 dígitos"></div>
    </div>
    <div class="field-row">
      <div class="field"><label>Fecha de nacimiento</label><input required type="date" name="fecha_nacimiento" value="<?= esc($valores['fecha_nacimiento']) ?>"></div>
      <div class="field"><label>Sexo</label><select name="sexo"><option value="F" <?= $valores['sexo']==='F'?'selected':'' ?>>Femenino</option><option value="M" <?= $valores['sexo']==='M'?'selected':'' ?>>Masculino</option></select></div>
    </div>
    <div class="field"><label>Teléfono</label><input name="telefono" value="<?= esc($valores['telefono']) ?>"></div>
    <button class="btn btn-primary" type="submit">Registrar</button>
  </form>
</div>

<div class="table-wrap">
  <table>
    <thead><tr><th>Nombre</th><th>Cédula</th><th>Edad</th><th>Sexo</th><th>Teléfono</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($pacientes as $p): ?>
      <tr>
        <td class="cell-name"><?= esc($p['nombre']) ?></td>
        <td class="mono"><?= esc($p['cedula']) ?></td>
        <td class="mono"><?= edadDesde($p['fecha_nacimiento']) ?></td>
        <td><?= $p['sexo']==='F'?'Femenino':'Masculino' ?></td>
        <td class="cell-muted"><?= esc($p['telefono'] ?: '—') ?></td>
        <td><a class="btn btn-sm" href="historias.php?paciente=<?= $p['id'] ?>">Ver historia</a></td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$pacientes): ?><tr><td colspan="6" class="cell-muted">Sin resultados.</td></tr><?php endif; ?>
    </tbody>
  </table>
</div>

<script>
  <?php if ($errorForm): ?>document.getElementById('btnMostrarForm').style.display='none';<?php endif; ?>
</script>

<?php require __DIR__ . '/../includes/footer.php'; ?>
