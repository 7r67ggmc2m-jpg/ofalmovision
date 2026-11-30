<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
requerir_rol('admin');

// ---- Acciones ----
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? '';

    if ($accion === 'crear') {
        $nombre = trim($_POST['nombre'] ?? '');
        $usuario = trim($_POST['usuario'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $rol = $_POST['rol'] ?? 'medico';
        $especialidad = trim($_POST['especialidad'] ?? '') ?: null;

        if ($nombre === '' || $usuario === '' || $password === '') {
            $_SESSION['flash'] = ['tipo'=>'error','texto'=>'Completa nombre, usuario y contraseña.'];
        } else {
            $existe = $pdo->prepare('SELECT id FROM usuarios WHERE usuario = ?');
            $existe->execute([$usuario]);
            if ($existe->fetch()) {
                $_SESSION['flash'] = ['tipo'=>'error','texto'=>'Ese nombre de usuario ya existe.'];
            } else {
                $hash = password_hash($password, PASSWORD_BCRYPT);
                $stmt = $pdo->prepare('INSERT INTO usuarios (nombre, usuario, email, password_hash, rol, especialidad) VALUES (?,?,?,?,?,?)');
                $stmt->execute([$nombre, $usuario, $email, $hash, $rol, $rol === 'medico' ? $especialidad : null]);
                $_SESSION['flash'] = ['tipo'=>'ok','texto'=>'Usuario creado correctamente.'];
            }
        }
    }

    if ($accion === 'toggle') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id !== (int)$_SESSION['usuario']['id']) { // no desactivarse a sí mismo
            $pdo->prepare('UPDATE usuarios SET activo = 1 - activo WHERE id = ?')->execute([$id]);
            $_SESSION['flash'] = ['tipo'=>'ok','texto'=>'Estado del usuario actualizado.'];
        }
    }

    if ($accion === 'reset') {
        $id = (int)($_POST['id'] ?? 0);
        $hash = password_hash('clinica2026', PASSWORD_BCRYPT);
        $pdo->prepare('UPDATE usuarios SET password_hash = ? WHERE id = ?')->execute([$hash, $id]);
        $_SESSION['flash'] = ['tipo'=>'ok','texto'=>'Contraseña restablecida a clinica2026.'];
    }

    header('Location: usuarios.php');
    exit;
}

$usuarios = $pdo->query("SELECT * FROM usuarios ORDER BY rol DESC, nombre")->fetchAll();

$pageTitle = 'Médicos y usuarios';
$pageSub = 'Crea cuentas de acceso para el personal médico';
$activeRoute = 'usuarios';
require __DIR__ . '/../includes/header.php';
?>

<div class="section-head">
  <div><h2>Nuevo usuario</h2><p>Los médicos acceden con estas credenciales a su propio panel</p></div>
</div>
<div class="card" style="margin-bottom:26px">
  <form method="post">
    <input type="hidden" name="accion" value="crear">
    <div class="field-row">
      <div class="field"><label>Nombre completo</label><input required name="nombre" placeholder="Dra. Ejemplo Ejemplo"></div>
      <div class="field"><label>Rol</label>
        <select name="rol" id="rolSelect">
          <option value="medico">Médico</option>
          <option value="admin">Administrador</option>
        </select>
      </div>
    </div>
    <div class="field-row">
      <div class="field"><label>Usuario (para iniciar sesión)</label><input required name="usuario" placeholder="jperez"></div>
      <div class="field"><label>Correo</label><input type="email" name="email" placeholder="jperez@oftalmovision.ec"></div>
    </div>
    <div class="field-row">
      <div class="field" id="especialidadField"><label>Especialidad</label><input name="especialidad" placeholder="Ej. Glaucoma"></div>
      <div class="field"><label>Contraseña inicial</label><input required name="password" placeholder="Mínimo 6 caracteres" minlength="6"></div>
    </div>
    <button type="submit" class="btn btn-primary">Crear usuario</button>
  </form>
</div>

<div class="section-head"><div><h2>Usuarios del sistema</h2><p><?= count($usuarios) ?> en total</p></div></div>
<div class="table-wrap">
  <table>
    <thead><tr><th>Nombre</th><th>Usuario</th><th>Rol</th><th>Especialidad</th><th>Estado</th><th>Acciones</th></tr></thead>
    <tbody>
    <?php foreach ($usuarios as $u): ?>
      <tr>
        <td class="cell-name"><?= esc($u['nombre']) ?></td>
        <td class="mono"><?= esc($u['usuario']) ?></td>
        <td><span class="chip <?= $u['rol']==='admin'?'chip-neutral':'chip-good' ?>"><?= $u['rol']==='admin'?'Administrador':'Médico' ?></span></td>
        <td class="cell-muted"><?= esc($u['especialidad'] ?? '—') ?></td>
        <td><span class="chip <?= $u['activo']?'chip-good':'chip-critical' ?>"><?= $u['activo']?'Activo':'Inactivo' ?></span></td>
        <td class="row-actions">
          <form method="post"><input type="hidden" name="accion" value="reset"><input type="hidden" name="id" value="<?= $u['id'] ?>">
            <button class="btn btn-sm" type="submit" onclick="return confirm('¿Restablecer la contraseña de <?= esc($u['nombre']) ?> a clinica2026?')">Restablecer clave</button>
          </form>
          <?php if ((int)$u['id'] !== (int)$_SESSION['usuario']['id']): ?>
          <form method="post"><input type="hidden" name="accion" value="toggle"><input type="hidden" name="id" value="<?= $u['id'] ?>">
            <button class="btn btn-sm <?= $u['activo']?'btn-danger':'' ?>" type="submit"><?= $u['activo']?'Desactivar':'Activar' ?></button>
          </form>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>

<script>
  document.getElementById('rolSelect').addEventListener('change', function(){
    document.getElementById('especialidadField').style.display = this.value === 'medico' ? '' : 'none';
  });
</script>

<?php require __DIR__ . '/../includes/footer.php'; ?>
