<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
requerir_rol('admin');

$pageTitle   = 'Servicios y exámenes';
$pageSub     = 'Catálogo de consultas médicas y exámenes diagnósticos publicados en la web';
$activeRoute = 'servicios';

$errores = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? '';

    // 1. Crear nuevo servicio o examen
    if ($accion === 'guardar') {
        $codigo    = strtoupper(trim($_POST['codigo'] ?? ''));
        $nombre    = trim($_POST['nombre'] ?? '');
        $categoria = $_POST['categoria'] ?? 'consulta';
        $duracion  = (int)($_POST['duracion_min'] ?? 30);
        $precio    = (float)($_POST['precio'] ?? 0);
        $desc      = trim($_POST['descripcion'] ?? '');

        if ($codigo === '') $errores[] = 'El código es obligatorio.';
        if ($nombre === '') $errores[] = 'El nombre del servicio es obligatorio.';
        if (!in_array($categoria, ['consulta', 'examen'], true)) $errores[] = 'Categoría no válida.';
        if ($precio <= 0) $errores[] = 'El precio debe ser mayor a $0.00.';

        $chk = $pdo->prepare('SELECT COUNT(*) FROM servicios WHERE codigo = ?');
        $chk->execute([$codigo]);
        if ((int)$chk->fetchColumn() > 0) {
            $errores[] = "El código «{$codigo}» ya existe en el catálogo.";
        }

        if (empty($errores)) {
            $stmt = $pdo->prepare('INSERT INTO servicios (codigo, nombre, categoria, descripcion, duracion_min, precio, activo) VALUES (?, ?, ?, ?, ?, ?, 1)');
            $stmt->execute([$codigo, $nombre, $categoria, $desc, $duracion, $precio]);
            $_SESSION['flash'] = ['tipo' => 'ok', 'texto' => 'Servicio agregado y publicado en el sitio web.'];
            header('Location: servicios.php');
            exit;
        }
    }

    // 2. Actualizar precio o duración
    if ($accion === 'actualizar_precio') {
        $id       = (int)($_POST['id'] ?? 0);
        $precio   = (float)($_POST['precio'] ?? 0);
        $duracion = (int)($_POST['duracion_min'] ?? 30);

        if ($id > 0 && $precio > 0 && $duracion >= 5) {
            $stmt = $pdo->prepare('UPDATE servicios SET precio = ?, duracion_min = ? WHERE id = ?');
            $stmt->execute([$precio, $duracion, $id]);
            $_SESSION['flash'] = ['tipo' => 'ok', 'texto' => 'Tarifa y duración actualizadas.'];
        }
        header('Location: servicios.php');
        exit;
    }

    // 3. Activar / desactivar visibilidad en la landing page
    if ($accion === 'toggle_activo') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0) {
            $pdo->prepare('UPDATE servicios SET activo = 1 - activo WHERE id = ?')->execute([$id]);
            $_SESSION['flash'] = ['tipo' => 'ok', 'texto' => 'Visibilidad del servicio actualizada.'];
        }
        header('Location: servicios.php');
        exit;
    }
}

$servicios = $pdo->query('SELECT * FROM servicios ORDER BY categoria ASC, codigo ASC')->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>

<?php if (!empty($errores)): ?>
  <div class="flash flash-error">
    <ul style="margin:0; padding-left:20px;">
      <?php foreach ($errores as $err): ?><li><?= esc($err) ?></li><?php endforeach; ?>
    </ul>
  </div>
<?php endif; ?>

<div style="display:grid; grid-template-columns: 1.35fr 0.65fr; gap: 28px; align-items: start;">
  <!-- Catálogo existente -->
  <div>
    <div class="section-head">
      <div>
        <h2>Catálogo publicado</h2>
        <p>Modifica tarifas o activa/oculta servicios en tiempo real en la landing page</p>
      </div>
    </div>

    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>Código</th>
            <th>Tipo</th>
            <th>Servicio / Examen</th>
            <th>Duración y Tarifa</th>
            <th>Estado</th>
            <th style="text-align:right;">Visibilidad</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($servicios as $s): ?>
            <tr>
              <td><span class="mono" style="font-weight:500; color:var(--color-platinum);"><?= esc($s['codigo']) ?></span></td>
              <td>
                <span class="chip chip-neutral"><?= $s['categoria'] === 'consulta' ? 'Consulta' : 'Examen' ?></span>
              </td>
              <td>
                <div class="cell-name"><?= esc($s['nombre']) ?></div>
                <div class="cell-muted" style="max-width:300px; line-height:1.4; margin-top:3px;"><?= esc($s['descripcion']) ?></div>
              </td>
              <td>
                <form method="post" style="display:flex; gap:6px; align-items:center; margin:0;">
                  <input type="hidden" name="accion" value="actualizar_precio">
                  <input type="hidden" name="id" value="<?= (int)$s['id'] ?>">
                  <input type="number" name="duracion_min" value="<?= (int)$s['duracion_min'] ?>" min="5" step="5" title="Minutos" class="mono" style="width:68px; padding:6px 8px; font-size:12.5px;">
                  <input type="number" name="precio" value="<?= number_format((float)$s['precio'], 2, '.', '') ?>" min="1" step="0.01" title="USD" class="mono" style="width:84px; padding:6px 8px; font-size:12.5px; color:var(--color-lavender-phosphor);">
                  <button type="submit" class="btn btn-sm btn-ghost" title="Guardar cambios">OK</button>
                </form>
              </td>
              <td>
                <span class="chip <?= $s['activo'] ? 'chip-good' : 'chip-critical' ?>">
                  <?= $s['activo'] ? 'Activo' : 'Oculto' ?>
                </span>
              </td>
              <td style="text-align:right;">
                <form method="post" style="display:inline; margin:0;">
                  <input type="hidden" name="accion" value="toggle_activo">
                  <input type="hidden" name="id" value="<?= (int)$s['id'] ?>">
                  <button type="submit" class="btn btn-sm btn-ghost">
                    <?= $s['activo'] ? 'Ocultar' : 'Activar' ?>
                  </button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>

  <!-- Alta de nuevo servicio -->
  <div>
    <div class="section-head">
      <div>
        <h2>Nuevo servicio o examen</h2>
        <p>Añade una consulta o estudio diagnóstico con su tarifa</p>
      </div>
    </div>

    <form method="post" class="card" style="background:var(--color-liquid-deep); border:1px solid var(--border);">
      <input type="hidden" name="accion" value="guardar">

      <div class="field">
        <label>Código único (Ej. CON-03, EXA-05)</label>
        <input type="text" name="codigo" required placeholder="EXA-05" class="mono">
      </div>

      <div class="field">
        <label>Nombre del servicio</label>
        <input type="text" name="nombre" required placeholder="Ej. Paquimetría Ultrasónica">
      </div>

      <div class="field-row">
        <div class="field">
          <label>Categoría</label>
          <select name="categoria">
            <option value="consulta">Consulta médica</option>
            <option value="examen">Examen diagnóstico</option>
          </select>
        </div>
        <div class="field">
          <label>Duración (min)</label>
          <input type="number" name="duracion_min" value="30" min="5" step="5" required class="mono">
        </div>
      </div>

      <div class="field">
        <label>Precio (USD)</label>
        <input type="number" name="precio" step="0.01" min="1" required placeholder="40.00" class="mono">
      </div>

      <div class="field">
        <label>Descripción para el paciente</label>
        <textarea name="descripcion" rows="3" placeholder="Explica brevemente en qué consiste la consulta o examen..."></textarea>
      </div>

      <button type="submit" class="btn btn-primary" style="width:100%;">Publicar servicio ↗</button>
    </form>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>