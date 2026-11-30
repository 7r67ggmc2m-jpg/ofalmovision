<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';

if (!isset($_SESSION['carrito'])) {
    $_SESSION['carrito'] = [];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['accion'] ?? '') === 'agregar') {
    $servicioId = (int)($_POST['servicio_id'] ?? 0);
    $stmt = $pdo->prepare('SELECT * FROM servicios WHERE id = ? AND activo = 1');
    $stmt->execute([$servicioId]);
    $srv = $stmt->fetch();

    if ($srv) {
        $_SESSION['carrito'][] = [
            'uid'          => uniqid('item_', true),
            'servicio_id'  => (int)$srv['id'],
            'codigo'       => $srv['codigo'],
            'nombre'       => $srv['nombre'],
            'categoria'    => $srv['categoria'],
            'duracion_min' => (int)$srv['duracion_min'],
            'precio'       => (float)$srv['precio'],
            'cantidad'     => 1,
            'medico_id'    => null,
            'fecha'        => '',
            'hora'         => '',
        ];
        $_SESSION['flash_web'] = '«' . $srv['nombre'] . '» agregado al carrito de citas.';
    }
    header('Location: index.php#catalogo');
    exit;
}

$servicios = $pdo->query('SELECT * FROM servicios WHERE activo = 1 ORDER BY categoria ASC, id ASC')->fetchAll();
$medicos   = $pdo->query("SELECT id, nombre, especialidad FROM usuarios WHERE rol = 'medico' ORDER BY nombre ASC")->fetchAll();
$totalItemsCarrito = count($_SESSION['carrito']);

$flashWeb = $_SESSION['flash_web'] ?? null;
unset($_SESSION['flash_web']);

$pastelClasses = ['pastel-mint', 'pastel-sky', 'pastel-cream', 'pastel-lilac', 'pastel-peach', 'pastel-sage'];
?>
<!doctype html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>OftalmoVisión · Clínica Oftalmológica & Diagnóstico</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:ital,opsz,wght@0,9..40,400..700;1,9..40,400..700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/css/style.css">
<style>
  html { scroll-behavior: smooth; }

  .container-clinic {
    max-width: 1280px;
    margin: 0 auto;
    padding: 0 40px;
  }

  /* Barra de navegación superior blanca y plana */
  .clinic-nav {
    position: sticky;
    top: 0;
    z-index: 30;
    background-color: var(--color-paper-white);
    border-bottom: 1px solid var(--color-frost-gray);
    padding: 20px 0;
  }
  .clinic-nav-inner {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 24px;
  }
  .clinic-links {
    display: flex;
    align-items: center;
    gap: 28px;
  }
  .clinic-links a {
    font-size: 14px;
    font-weight: 500;
    color: var(--color-canopy-green);
    transition: opacity 0.15s ease;
  }
  .clinic-links a:hover {
    opacity: 0.72;
  }
  .clinic-actions {
    display: flex;
    align-items: center;
    gap: 12px;
  }

  /* Hero Full-Bleed en Canopy Green (#0a3922) */
  .clinic-hero {
    background-color: var(--color-canopy-green);
    color: var(--color-paper-white);
    padding: 80px 0 96px;
  }
  .hero-grid {
    display: grid;
    grid-template-columns: 1.15fr 0.85fr;
    gap: 48px;
    align-items: center;
  }
  .hero-pill {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    background-color: rgba(210, 242, 227, 0.14);
    color: var(--color-mint-wash);
    padding: 6px 14px;
    border-radius: 9999px;
    font-size: 13px;
    font-weight: 600;
    margin-bottom: 24px;
  }
  .hero-display {
    font-size: clamp(2.8rem, 5.2vw, 4.75rem);
    font-weight: 500;
    line-height: 1.03;
    letter-spacing: -0.028em;
    color: var(--color-paper-white);
    margin: 0 0 24px;
  }
  .hero-display .accent-green {
    color: var(--color-leaf-bright);
  }
  .hero-lead {
    font-size: 18px;
    line-height: 1.45;
    color: var(--color-mint-wash);
    max-width: 520px;
    margin: 0 0 36px;
  }
  .hero-buttons {
    display: flex;
    align-items: center;
    gap: 14px;
    flex-wrap: wrap;
  }

  /* Tarjeta visual derecha del Hero (Sin sombra, estilo mensajería clínica) */
  .hero-visual-stack {
    position: relative;
    display: flex;
    justify-content: flex-end;
  }
  .hero-backdrop-wash {
    background-color: var(--color-mint-wash);
    border-radius: 24px;
    padding: 28px;
    width: 100%;
    max-width: 440px;
  }
  .phone-frame {
    background-color: var(--color-paper-white);
    border-radius: 20px;
    border: 1px solid var(--color-ink-black);
    overflow: hidden;
  }
  .phone-header {
    background-color: var(--color-canopy-green);
    color: var(--color-paper-white);
    padding: 14px 18px;
    display: flex;
    align-items: center;
    justify-content: space-between;
  }
  .phone-header-title {
    font-size: 14px;
    font-weight: 600;
    color: var(--color-paper-white);
  }
  .phone-header-sub {
    font-size: 11px;
    color: var(--color-mint-wash);
  }
  .phone-body {
    padding: 18px;
    display: flex;
    flex-direction: column;
    gap: 12px;
    background-color: var(--color-paper-white);
  }
  .bubble-in {
    background-color: var(--color-paper-white);
    border: 1px solid var(--color-frost-gray);
    border-radius: 16px 16px 16px 4px;
    padding: 12px 14px;
    font-size: 13px;
    line-height: 1.4;
    color: var(--color-ink-black);
    max-width: 88%;
  }
  .bubble-sender {
    font-size: 11px;
    font-weight: 700;
    color: var(--color-leaf-bright);
    margin-bottom: 4px;
  }
  .bubble-out {
    align-self: flex-end;
    background-color: #dcf8c6;
    border-radius: 16px 16px 4px 16px;
    padding: 12px 14px;
    font-size: 13px;
    line-height: 1.4;
    color: var(--color-ink-black);
    max-width: 85%;
  }
  .hero-metrics-strip {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 16px;
    margin-top: 64px;
    padding-top: 36px;
    border-top: 1px solid rgba(210, 242, 227, 0.22);
  }
  .metric-val {
    font-size: 32px;
    font-weight: 600;
    letter-spacing: -0.019em;
    color: var(--color-mint-wash);
  }
  .metric-lbl {
    font-size: 14px;
    color: rgba(255, 255, 255, 0.78);
    margin-top: 4px;
  }

  /* Salas y bandas de contenido */
  .band-white {
    background-color: var(--color-paper-white);
    padding: 80px 0;
  }
  .band-lavender {
    background-color: var(--color-lavender-mist);
    padding: 80px 0;
  }
  .band-head {
    max-width: 720px;
    margin-bottom: 44px;
  }
  .band-head.centered {
    margin-left: auto;
    margin-right: auto;
    text-align: center;
  }
  .section-title-lg {
    font-size: clamp(2.1rem, 4vw, 3.25rem);
    font-weight: 600;
    line-height: 1.1;
    letter-spacing: -0.022em;
    color: var(--color-canopy-green);
    margin: 12px 0 0;
  }

  /* Tarjetas pastel de Misión y Visión */
  .pastel-2col {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 24px;
  }
  .feature-pastel-card {
    border-radius: 24px;
    padding: 36px;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    gap: 24px;
  }
  .feature-pastel-card h3 {
    font-size: 30px;
    font-weight: 700;
    line-height: 1.18;
    letter-spacing: -0.019em;
    margin: 14px 0 12px;
  }
  .feature-pastel-card p {
    font-size: 16px;
    line-height: 1.45;
    color: var(--color-graphite);
    margin: 0;
  }

  /* Filtros píldora */
  .filter-pills {
    display: flex;
    align-items: center;
    gap: 10px;
    flex-wrap: wrap;
    margin-bottom: 32px;
  }
  .pill-filter {
    padding: 10px 20px;
    border-radius: 9999px;
    border: 1px solid var(--color-ink-black);
    background-color: var(--color-paper-white);
    color: var(--color-ink-black);
    font-family: var(--font-dm-sans);
    font-feature-settings: "ss03";
    font-size: 14px;
    font-weight: 500;
    cursor: pointer;
    transition: background-color 0.15s ease, color 0.15s ease;
  }
  .pill-filter.active,
  .pill-filter:hover {
    background-color: var(--color-canopy-green);
    border-color: var(--color-canopy-green);
    color: var(--color-paper-white);
  }

  /* Grilla de servicios en rotación pastel */
  .services-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 24px;
  }
  .service-pastel-card {
    border-radius: 24px;
    padding: 32px;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    gap: 24px;
  }
  .service-top-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 8px;
    margin-bottom: 16px;
  }
  .service-pastel-card h3 {
    font-size: 24px;
    font-weight: 700;
    line-height: 1.25;
    letter-spacing: -0.015em;
    color: var(--color-canopy-green);
    margin: 0 0 10px;
  }
  .service-pastel-card p {
    font-size: 15px;
    line-height: 1.45;
    color: var(--color-graphite);
    margin: 0;
  }
  .service-bottom-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    padding-top: 18px;
    border-top: 1px solid rgba(0, 0, 0, 0.12);
  }
  .service-price {
    font-size: 28px;
    font-weight: 700;
    color: var(--color-canopy-green);
  }

  /* Banda Lavanda de Especialistas */
  .toolkit-split {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 32px;
    align-items: start;
  }
  .doc-list-stack {
    display: flex;
    flex-direction: column;
    gap: 14px;
  }
  .doc-row-card {
    background-color: var(--color-paper-white);
    border-radius: 16px;
    padding: 20px 24px;
    display: flex;
    align-items: center;
    gap: 16px;
  }
  .doc-badge-icon {
    width: 48px;
    height: 48px;
    border-radius: 9999px;
    background-color: var(--color-indigo-bloom);
    color: var(--color-paper-white);
    font-weight: 700;
    font-size: 16px;
    display: flex;
    align-items: center;
    justify-content: center;
    flex: none;
  }

  /* Testimonios */
  .testimonials-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 24px;
  }
  .testimonial-card {
    border-radius: 24px;
    padding: 36px;
  }
  .testimonial-quote {
    font-size: 18px;
    line-height: 1.45;
    color: var(--color-ink-black);
    margin: 0 0 20px;
  }

  /* Footer en verde bosque (#0a3922) */
  .clinic-footer-cta {
    background-color: var(--color-canopy-green);
    color: var(--color-paper-white);
    padding: 80px 0 48px;
  }
  .footer-cta-box {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 32px;
    flex-wrap: wrap;
    padding-bottom: 56px;
    border-bottom: 1px solid rgba(255, 255, 255, 0.16);
  }
  .footer-legal {
    padding-top: 28px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 16px;
    font-size: 14px;
    color: var(--color-mint-wash);
  }

  @media (max-width: 960px) {
    .container-clinic { padding: 0 20px; }
    .clinic-links { display: none; }
    .hero-grid, .pastel-2col, .services-grid, .toolkit-split, .testimonials-grid, .hero-metrics-strip {
      grid-template-columns: 1fr;
    }
    .hero-visual-stack { justify-content: stretch; }
    .hero-backdrop-wash { max-width: 100%; }
  }
</style>
</head>
<body>

<!-- Barra de navegación superior blanca -->
<header class="clinic-nav">
  <div class="container-clinic clinic-nav-inner">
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

    <nav class="clinic-links">
      <a href="#nosotros">Misión y Visión</a>
      <a href="#catalogo">Consultas y Exámenes</a>
      <a href="#especialistas">Especialistas</a>
      <a href="#sede">Sede</a>
    </nav>

    <div class="clinic-actions">
      <a class="btn btn-sm" href="carrito.php" style="background-color:var(--color-lavender-mist); color:var(--color-indigo-bloom); font-weight:600;">
        Carrito (<?= $totalItemsCarrito ?>)
      </a>
      <?php if (esta_autenticado()): ?>
        <a class="btn btn-nav-outline" href="<?= usuario_actual()['rol'] === 'admin' ? 'admin/index.php' : 'medico/dashboard.php' ?>">Panel clínico</a>
      <?php else: ?>
        <a href="login.php" style="font-size:14px; font-weight:500; color:var(--color-canopy-green); padding:0 8px;">Ingresar</a>
        <a class="btn btn-nav-outline" href="#catalogo">Agendar cita</a>
      <?php endif; ?>
    </div>
  </div>
</header>

<main>
  <!-- Hero Full-Bleed en Canopy Green (#0a3922) -->
  <section class="clinic-hero">
    <div class="container-clinic">
      <?php if ($flashWeb): ?>
        <div class="flash flash-ok" style="display:flex; justify-content:space-between; align-items:center; gap:12px; flex-wrap:wrap; margin-bottom:32px;">
          <span><?= esc($flashWeb) ?></span>
          <a class="btn btn-primary btn-sm" href="carrito.php">Elegir horario y confirmar</a>
        </div>
      <?php endif; ?>

      <div class="hero-grid">
        <div>
          <div class="hero-pill">
            <span style="width:8px; height:8px; border-radius:9999px; background-color:var(--color-leaf-bright);"></span>
            Clínica Oftalmológica & Diagnóstico · Guayaquil
          </div>

          <h1 class="hero-display">
            Cuida tu <span class="accent-green">salud visual</span> con citas sin espera.
          </h1>

          <p class="hero-lead">
            Selecciona consultas oftalmológicas y exámenes diagnósticos de alta precisión, elige tu especialista en tiempo real y confirma tu orden en menos de dos minutos.
          </p>

          <div class="hero-buttons">
            <a class="btn btn-primary" href="#catalogo">Agendar consulta</a>
            <a class="btn btn-ghost-light" href="#nosotros">Conocer la clínica</a>
          </div>
        </div>

        <!-- Visual derecho del Hero: Tarjeta de confirmación clínica -->
        <div class="hero-visual-stack">
          <div class="hero-backdrop-wash">
            <div class="phone-frame">
              <div class="phone-header">
                <div>
                  <div class="phone-header-title">OftalmoVisión · Agenda Directa</div>
                  <div class="phone-header-sub">Confirmación automática en línea</div>
                </div>
                <span class="chip" style="background-color:var(--color-leaf-bright); color:#0a3922;">En línea</span>
              </div>
              <div class="phone-body">
                <div class="bubble-in">
                  <div class="bubble-sender">Admisiones OftalmoVisión</div>
                  Hola, tenemos disponibilidad hoy para <strong>Consulta Integral</strong> y <strong>Tomografía OCT</strong>. ¿Deseas reservar tu turno?
                </div>
                <div class="bubble-out">
                  Sí, por favor. Quiero agendar con el especialista a las 10:30 AM.
                </div>
                <div class="bubble-in">
                  <div class="bubble-sender">Confirmación · ORD-4B6465</div>
                  Turno confirmado a las <strong>10:30</strong> en Sede Orellana, Piso 4. Tu historia clínica digital ya está lista.
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>

      <div class="hero-metrics-strip">
        <div>
          <div class="metric-val">100% Digital</div>
          <div class="metric-lbl">Sincronización directa con la agenda del médico</div>
        </div>
        <div>
          <div class="metric-val">OCT &amp; 3D</div>
          <div class="metric-lbl">Tomografía óptica y campimetría computarizada</div>
        </div>
        <div>
          <div class="metric-val">&lt; 2 min</div>
          <div class="metric-lbl">Reserva en línea con comprobante inmediato</div>
        </div>
      </div>
    </div>
  </section>

  <!-- Banda Blanca: Misión y Visión en salas pastel -->
  <section class="band-white" id="nosotros">
    <div class="container-clinic">
      <div class="band-head centered">
        <span class="chip" style="background-color:var(--color-mint-wash); color:var(--color-canopy-green);">Identidad institucional</span>
        <h2 class="section-title-lg">Atención oftalmológica cálida, humana y precisa.</h2>
      </div>

      <div class="pastel-2col">
        <div class="feature-pastel-card pastel-mint">
          <div>
            <span class="chip" style="background-color:var(--color-paper-white); color:var(--color-canopy-green);">01 · Nuestra Misión</span>
            <h3>Preservar y restaurar tu calidad visual</h3>
            <p>
              Brindamos atención oftalmológica integral, oportuna y personalizada mediante diagnóstico tecnológico de vanguardia, criterios médicos basados en evidencia y acompañamiento cercano desde la primera valoración.
            </p>
          </div>
          <div class="card-sm" style="border:none;">
            <div style="font-size:13px; font-weight:600; color:var(--color-canopy-green);">Trazabilidad clínica completa</div>
            <div style="font-size:13px; color:var(--color-slate); margin-top:4px;">Historial refractivo, agudeza visual y exámenes integrados en un solo expediente.</div>
          </div>
        </div>

        <div class="feature-pastel-card pastel-sky">
          <div>
            <span class="chip" style="background-color:var(--color-paper-white); color:var(--color-deep-teal);">02 · Nuestra Visión</span>
            <h3 style="color:var(--color-deep-teal);">Referencia regional en salud ocular digital</h3>
            <p>
              Consolidarnos como el centro oftalmológico líder en excelencia diagnóstica y quirúrgica, eliminando filas y tiempos de espera mediante una plataforma conectada entre paciente y especialista.
            </p>
          </div>
          <div class="card-sm" style="border:none;">
            <div style="font-size:13px; font-weight:600; color:var(--color-deep-teal);">Cero cruces de horario</div>
            <div style="font-size:13px; color:var(--color-slate); margin-top:4px;">Verificación automática de disponibilidad por médico antes de confirmar tu orden.</div>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- Catálogo de Consultas y Exámenes en tarjetas pastel rotativas -->
  <section class="band-white" id="catalogo" style="padding-top: 24px;">
    <div class="container-clinic">
      <div style="display:flex; justify-content:space-between; align-items:flex-end; flex-wrap:wrap; gap:20px; margin-bottom:32px;">
        <div>
          <span class="chip" style="background-color:var(--color-peach-wash); color:var(--color-canopy-green);">Catálogo clínico</span>
          <h2 class="section-title-lg">Consultas y exámenes diagnósticos.</h2>
        </div>

        <?php if ($totalItemsCarrito > 0): ?>
          <a class="btn btn-primary" href="carrito.php">Continuar reserva (<?= $totalItemsCarrito ?>)</a>
        <?php endif; ?>
      </div>

      <div class="filter-pills" role="tablist">
        <button type="button" class="pill-filter active" data-filter="todos">Todos (<?= count($servicios) ?>)</button>
        <button type="button" class="pill-filter" data-filter="consulta">Consultas médicas</button>
        <button type="button" class="pill-filter" data-filter="examen">Exámenes diagnósticos</button>
      </div>

      <div class="services-grid" id="catalogGrid">
        <?php foreach ($servicios as $idx => $s): ?>
          <?php $pastel = $pastelClasses[$idx % count($pastelClasses)]; ?>
          <div class="service-pastel-card <?= $pastel ?>" data-categoria="<?= esc($s['categoria']) ?>">
            <div>
              <div class="service-top-row">
                <span class="chip" style="background-color:var(--color-paper-white); color:var(--color-canopy-green);">
                  <?= $s['categoria'] === 'consulta' ? 'Consulta médica' : 'Examen diagnóstico' ?>
                </span>
                <span class="mono" style="font-size:12px; font-weight:600; color:var(--color-graphite);">
                  <?= (int)$s['duracion_min'] ?> min
                </span>
              </div>
              <h3><?= esc($s['nombre']) ?></h3>
              <p><?= esc($s['descripcion']) ?></p>
            </div>

            <div class="service-bottom-row">
              <div class="service-price mono">$<?= number_format((float)$s['precio'], 2) ?></div>
              <form method="post" style="margin:0;">
                <input type="hidden" name="accion" value="agregar">
                <input type="hidden" name="servicio_id" value="<?= (int)$s['id'] ?>">
                <button class="btn btn-primary btn-sm" type="submit">+ Añadir</button>
              </form>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </section>

  <!-- Banda Lavanda: Cuerpo Médico -->
  <section class="band-lavender" id="especialistas">
    <div class="container-clinic">
      <div class="toolkit-split">
        <div>
          <span class="chip" style="background-color:var(--color-paper-white); color:var(--color-indigo-bloom);">Cuerpo médico</span>
          <h2 class="section-title-lg" style="color:var(--color-indigo-bloom); margin-bottom:16px;">
            Especialistas dedicados a tu visión.
          </h2>
          <p style="font-size:17px; color:var(--color-aubergine); max-width:480px; margin:0 0 28px;">
            Cada consulta y estudio diagnóstico es atendido por médicos oftalmólogos certificados con acceso directo a tu expediente clínico.
          </p>
          <a class="btn btn-primary" href="#catalogo">Seleccionar especialista</a>
        </div>

        <div class="doc-list-stack">
          <?php foreach ($medicos as $m): ?>
            <?php
              $partes = preg_split('/\s+/', trim($m['nombre']));
              $ini = mb_strtoupper(mb_substr($partes[0] ?? '', 0, 1) . mb_substr($partes[1] ?? '', 0, 1));
            ?>
            <div class="doc-row-card">
              <div class="doc-badge-icon"><?= esc($ini) ?></div>
              <div>
                <div style="font-size:18px; font-weight:700; color:var(--color-canopy-green);"><?= esc($m['nombre']) ?></div>
                <div style="font-size:14px; color:var(--color-aubergine); margin-top:2px;"><?= esc($m['especialidad'] ?: 'Oftalmología General') ?></div>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
  </section>

  <!-- Banda Blanca: Testimonios -->
  <section class="band-white">
    <div class="container-clinic">
      <div class="band-head">
        <span class="chip" style="background-color:var(--color-lilac-wash); color:var(--color-indigo-bloom);">Pacientes verificados</span>
        <h2 class="section-title-lg">Experiencias reales en consulta.</h2>
      </div>

      <div class="testimonials-grid">
        <div class="testimonial-card pastel-cream">
          <p class="testimonial-quote">
            «Reservé mi consulta integral junto con la tomografía OCT en una sola orden. Al llegar a recepción mi turno ya estaba confirmado en la agenda del especialista sin hacer fila.»
          </p>
          <div style="font-weight:700; color:var(--color-canopy-green);">Rosa Elena Macías</div>
          <div style="font-size:13px; color:var(--color-slate); margin-top:2px;">Consulta Integral + Tomografía OCT</div>
        </div>

        <div class="testimonial-card pastel-lilac">
          <p class="testimonial-quote">
            «Transparencia total en las tarifas de cada examen diagnóstico y puntualidad absoluta. Tener la receta refractiva digitalizada facilita todo el seguimiento.»
          </p>
          <div style="font-weight:700; color:var(--color-indigo-bloom);">Carlos Zambrano P.</div>
          <div style="font-size:13px; color:var(--color-aubergine); margin-top:2px;">Campimetría Visual Computarizada</div>
        </div>
      </div>
    </div>
  </section>
</main>

<!-- Footer en Canopy Green (#0a3922) -->
<footer class="clinic-footer-cta" id="sede">
  <div class="container-clinic">
    <div class="footer-cta-box">
      <div style="max-width:640px;">
        <span class="chip" style="background-color:rgba(210, 242, 227, 0.16); color:var(--color-mint-wash); margin-bottom:14px;">Sede Principal · Guayaquil</span>
        <h2 style="font-size:clamp(1.8rem, 3.2vw, 2.6rem); font-weight:600; color:var(--color-paper-white); line-height:1.15; letter-spacing:-0.02em;">
          Av. Francisco de Orellana, Torre Médica II, Piso 4
        </h2>
        <p style="color:var(--color-mint-wash); margin:12px 0 0; font-size:16px;">
          Lunes a Viernes 08:00 – 18:00 · Sábados 08:30 – 13:00 · Tel. (04) 268-4910
        </p>
      </div>

      <div style="display:flex; gap:12px; flex-wrap:wrap;">
        <a class="btn btn-primary" href="carrito.php">Ir al carrito de citas</a>
        <a class="btn btn-ghost-light" href="login.php">Portal clínico</a>
      </div>
    </div>

    <div class="footer-legal">
      <div>© <?= date('Y') ?> OftalmoVisión · Centro Oftalmológico</div>
      <div style="display:flex; gap:24px;">
        <a href="#nosotros">Nosotros</a>
        <a href="#catalogo">Servicios</a>
        <a href="carrito.php">Carrito</a>
        <a href="login.php">Acceso médico</a>
      </div>
    </div>
  </div>
</footer>

<script>
(function(){
  const btns = document.querySelectorAll('.pill-filter');
  const cards = document.querySelectorAll('#catalogGrid .service-pastel-card');
  btns.forEach(btn => {
    btn.addEventListener('click', () => {
      btns.forEach(b => b.classList.remove('active'));
      btn.classList.add('active');
      const f = btn.dataset.filter;
      cards.forEach(c => {
        c.style.display = (f === 'todos' || c.dataset.categoria === f) ? 'flex' : 'none';
      });
    });
  });
})();
</script>

</body>
</html>