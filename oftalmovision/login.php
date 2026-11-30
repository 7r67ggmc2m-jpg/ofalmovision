<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';

if (esta_autenticado()) {
    $u = usuario_actual();
    header('Location: ' . ($u['rol'] === 'admin' ? 'admin/index.php' : 'medico/dashboard.php'));
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $loginInput = mb_strtolower(trim($_POST['usuario'] ?? ''));
    $pass       = $_POST['password'] ?? '';

    $usuarios = $pdo->query('SELECT * FROM usuarios')->fetchAll();
    $user = null;

    foreach ($usuarios as $row) {
        $identificador = mb_strtolower(trim((string)($row['usuario'] ?? $row['username'] ?? $row['email'] ?? '')));
        if ($identificador !== '' && $identificador === $loginInput) {
            $user = $row;
            break;
        }
    }

    $hashGuardado = $user ? (string)($user['password'] ?? $user['password_hash'] ?? $user['clave'] ?? '') : '';

    if ($user && $hashGuardado !== '' && (password_verify($pass, $hashGuardado) || $pass === $hashGuardado)) {
        $_SESSION['usuario'] = [
            'id'           => (int)$user['id'],
            'nombre'       => $user['nombre'] ?? 'Administrador',
            'email'        => $user['email'] ?? ($user['usuario'] ?? ''),
            'rol'          => $user['rol'] ?? 'admin',
            'especialidad' => $user['especialidad'] ?? '',
        ];
        header('Location: ' . ($_SESSION['usuario']['rol'] === 'admin' ? 'admin/index.php' : 'medico/dashboard.php'));
        exit;
    }
    $error = 'Credenciales incorrectas. Verifica tu usuario y contraseña.';
}
?>
<!doctype html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Acceso Clínico · OftalmoVisión</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:ital,opsz,wght@0,9..40,400..700;1,9..40,400..700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/css/style.css">
<style>
  body {
    min-height: 100vh;
    display: flex;
    flex-direction: column;
    background-color: var(--color-lavender-mist);
  }
  .login-nav {
    background-color: var(--color-paper-white);
    border-bottom: 1px solid var(--color-frost-gray);
    padding: 20px 40px;
    display: flex;
    justify-content: space-between;
    align-items: center;
  }
  .login-stage {
    flex: 1;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 40px 20px;
  }
  .login-split {
    width: 100%;
    max-width: 960px;
    display: grid;
    grid-template-columns: 1fr 1fr;
    background-color: var(--color-paper-white);
    border-radius: 24px;
    overflow: hidden;
    border: 1px solid var(--color-frost-gray);
  }
  .login-brand-side {
    background-color: var(--color-canopy-green);
    color: var(--color-paper-white);
    padding: 48px;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    gap: 32px;
  }
  .login-brand-side h1 {
    font-size: 38px;
    font-weight: 500;
    line-height: 1.08;
    letter-spacing: -0.025em;
    color: var(--color-paper-white);
    margin: 16px 0 14px;
  }
  .login-brand-side p {
    color: var(--color-mint-wash);
    font-size: 15px;
    line-height: 1.5;
    margin: 0;
  }
  .security-note {
    background-color: rgba(210, 242, 227, 0.12);
    border-radius: 16px;
    padding: 18px;
    font-size: 13px;
    line-height: 1.6;
    color: var(--color-mint-wash);
  }
  .login-form-side {
    padding: 48px;
    display: flex;
    flex-direction: column;
    justify-content: center;
  }
  @media (max-width: 820px) {
    .login-nav { padding: 16px 20px; }
    .login-split { grid-template-columns: 1fr; }
    .login-brand-side, .login-form-side { padding: 32px; }
  }
</style>
</head>
<body>

<header class="login-nav">
  <a href="index.php" style="display:inline-flex; align-items:center; gap:10px;">
    <svg width="36" height="26" viewBox="0 0 64 44" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
      <path d="M12 19.5C18.5 11.2 28.5 9.2 39.5 13.8C47.5 17.1 54.2 18.2 59.5 13.5C55.5 21.8 47.8 23.2 38.2 19.2C27.5 14.8 18.8 15.2 12 19.5Z" fill="#0a3922"/>
      <path d="M4.5 28.5C10.5 22.8 18.2 23.5 27.5 27.2C36.8 30.8 45.2 29.2 51.5 22.8C45.8 32.5 36.2 35.2 25.5 31.2C16.8 27.9 10.2 26.8 4.5 28.5Z" fill="#0a3922"/>
      <path fill-rule="evenodd" clip-rule="evenodd" d="M31.5 16.5C35.6421 16.5 39 19.8579 39 24C39 28.1421 35.6421 31.5 31.5 31.5C27.3579 31.5 24 28.1421 24 24C24 22.45 24.47 21.01 25.28 19.81C25.1 20.25 25 20.73 25 21.25C25 23.3211 26.6789 25 28.75 25C30.8211 25 32.5 23.3211 32.5 21.25C32.5 19.42 31.19 17.89 29.45 17.56C30.1 17.2 30.78 16.5 31.5 16.5Z" fill="#1dbf73"/>
    </svg>
    <span style="font-size:20px; font-weight:700; letter-spacing:-0.02em; color:var(--color-canopy-green);">
      OftalmoVisión
    </span>
  </a>
  <a class="btn btn-nav-outline" href="index.php">← Volver al sitio</a>
</header>

<main class="login-stage">
  <div class="login-split">
    <!-- Columna verde bosque (#0a3922) -->
    <div class="login-brand-side">
      <div>
        <span class="chip" style="background-color:rgba(210, 242, 227, 0.16); color:var(--color-mint-wash);">
          Portal Clínico &amp; Administrativo
        </span>
        <h1>Gestión médica <span style="color:var(--color-leaf-bright);">conectada</span> en tiempo real.</h1>
        <p>
          Accede a la agenda diaria, historias clínicas oftalmológicas, órdenes pagadas en línea y catálogo de exámenes diagnósticos.
        </p>
      </div>

      <div class="security-note">
        <div style="font-weight:700; color:var(--color-leaf-bright); margin-bottom:4px;">Acceso restringido</div>
        <div>Uso exclusivo para personal administrativo y especialistas autorizados de OftalmoVisión.</div>
      </div>
    </div>

    <!-- Columna blanca de inicio de sesión -->
    <div class="login-form-side">
      <h2 style="font-size:28px; font-weight:700; margin-bottom:6px;">Iniciar sesión</h2>
      <p style="margin:0 0 28px; font-size:15px;">Ingresa tus credenciales institucionales para continuar.</p>

      <?php if ($error !== ''): ?>
        <div class="flash flash-error"><?= esc($error) ?></div>
      <?php endif; ?>

      <form method="post" action="login.php">
        <div class="field">
          <label>Usuario o correo</label>
          <input type="text" name="usuario" value="<?= esc($_POST['usuario'] ?? '') ?>" required placeholder="Ingresa tu usuario" autofocus>
        </div>

        <div class="field" style="margin-bottom:24px;">
          <label>Contraseña</label>
          <input type="password" name="password" required placeholder="••••••••">
        </div>

        <button type="submit" class="btn btn-primary" style="width:100%; padding:15px; font-size:16px;">
          Entrar al panel
        </button>
      </form>
    </div>
  </div>
</main>

</body>
</html>