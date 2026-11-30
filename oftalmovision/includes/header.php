<?php
/**
 * Encabezado común del panel interno. Antes de incluir este archivo, la página debe definir:
 *   $pageTitle, $pageSub  (textos del encabezado)
 * y haber llamado a requerir_login() / requerir_rol().
 */
$u = usuario_actual();
$activeRoute = $activeRoute ?? '';
function navClass(string $route, string $active): string {
    return 'nav-item' . ($route === $active ? ' active' : '');
}
?>
<!doctype html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= esc($pageTitle ?? 'OftalmoVisión') ?> · OftalmoVisión</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:ital,opsz,wght@0,9..40,400..700;1,9..40,400..700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= url('assets/css/style.css') ?>">
</head>
<body>
<div class="shell">
  <nav class="nav" id="nav">
    <div class="nav-brand">
      <svg width="34" height="24" viewBox="0 0 64 44" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" style="flex:none;">
        <path d="M12 19.5C18.5 11.2 28.5 9.2 39.5 13.8C47.5 17.1 54.2 18.2 59.5 13.5C55.5 21.8 47.8 23.2 38.2 19.2C27.5 14.8 18.8 15.2 12 19.5Z" fill="#0a3922"/>
        <path d="M4.5 28.5C10.5 22.8 18.2 23.5 27.5 27.2C36.8 30.8 45.2 29.2 51.5 22.8C45.8 32.5 36.2 35.2 25.5 31.2C16.8 27.9 10.2 26.8 4.5 28.5Z" fill="#0a3922"/>
        <path fill-rule="evenodd" clip-rule="evenodd" d="M31.5 16.5C35.6421 16.5 39 19.8579 39 24C39 28.1421 35.6421 31.5 31.5 31.5C27.3579 31.5 24 28.1421 24 24C24 22.45 24.47 21.01 25.28 19.81C25.1 20.25 25 20.73 25 21.25C25 23.3211 26.6789 25 28.75 25C30.8211 25 32.5 23.3211 32.5 21.25C32.5 19.42 31.19 17.89 29.45 17.56C30.1 17.2 30.78 16.5 31.5 16.5Z" fill="#1dbf73"/>
      </svg>
      <div class="nav-brand-text">
        <div class="display">OftalmoVisión</div>
        <span><?= $u['rol'] === 'admin' ? 'Administración' : 'Consulta Médica' ?></span>
      </div>
    </div>
    <ul class="nav-list">
    <?php if ($u['rol'] === 'admin'): ?>
      <li><a class="<?= navClass('dashboard',$activeRoute) ?>" href="<?= url('admin/index.php') ?>">Panel general</a></li>
      <li><a class="<?= navClass('usuarios',$activeRoute) ?>" href="<?= url('admin/usuarios.php') ?>">Médicos y usuarios</a></li>
      <li><a class="<?= navClass('horarios',$activeRoute) ?>" href="<?= url('admin/horarios.php') ?>">Horarios</a></li>
      <li><a class="<?= navClass('citas',$activeRoute) ?>" href="<?= url('admin/citas.php') ?>">Todas las citas</a></li>
      <li><a class="<?= navClass('pacientes',$activeRoute) ?>" href="<?= url('admin/pacientes.php') ?>">Pacientes</a></li>
      <li style="margin-top:10px; padding-top:10px; border-top:1px solid var(--border);"><a class="<?= navClass('ordenes',$activeRoute) ?>" href="<?= url('admin/ordenes.php') ?>">Órdenes y pagos</a></li>
      <li><a class="<?= navClass('servicios',$activeRoute) ?>" href="<?= url('admin/servicios.php') ?>">Servicios y exámenes</a></li>
    <?php else: ?>
      <li><a class="<?= navClass('dashboard',$activeRoute) ?>" href="<?= url('medico/dashboard.php') ?>">Panel general</a></li>
      <li><a class="<?= navClass('pacientes',$activeRoute) ?>" href="<?= url('medico/pacientes.php') ?>">Pacientes</a></li>
      <li><a class="<?= navClass('citas',$activeRoute) ?>" href="<?= url('medico/citas.php') ?>">Mi agenda</a></li>
      <li><a class="<?= navClass('historias',$activeRoute) ?>" href="<?= url('medico/historias.php') ?>">Historias clínicas</a></li>
    <?php endif; ?>
      <li style="margin-top:auto; padding-top:12px;"><a class="nav-item" href="<?= url('index.php') ?>" target="_blank">Sitio público ↗</a></li>
    </ul>
    <div class="nav-user">
      <div class="nav-user-name"><?= esc($u['nombre']) ?></div>
      <div class="nav-user-role"><?= $u['rol'] === 'admin' ? 'Administrador' : esc($u['especialidad'] ?? 'Médico') ?></div>
      <a class="btn btn-sm btn-ghost" href="<?= url('logout.php') ?>" style="margin-top:12px; width:100%;">Cerrar sesión</a>
    </div>
  </nav>
  <main>
    <div class="topbar">
      <button class="nav-burger" id="burger" aria-label="Abrir menú" type="button">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 6h18M3 12h18M3 18h18"/></svg>
      </button>
      <div>
        <h1><?= esc($pageTitle ?? '') ?></h1>
        <?php if (!empty($pageSub)): ?><div class="sub"><?= esc($pageSub) ?></div><?php endif; ?>
      </div>
    </div>
    <div class="content">
      <?php if (!empty($_SESSION['flash'])): ?>
        <div class="flash flash-<?= esc($_SESSION['flash']['tipo']) ?>"><?= esc($_SESSION['flash']['texto']) ?></div>
        <?php unset($_SESSION['flash']); ?>
      <?php endif; ?>