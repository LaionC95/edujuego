<?php
/** Layout principal con sidebar y barra superior. */
use App\Core\Auth;
use App\Services\NotificationService;

$unread = Auth::check() ? (new NotificationService())->unreadCount(Auth::id()) : 0;
$logo = setting('logo_path', '');
?><!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e(isset($title) ? $title : 'Inicio') ?> &middot; <?= e(setting('system_name', 'EduJuego')) ?></title>
<?php $favicon = setting('favicon_path', ''); ?>
<?php if ($favicon && is_file(PUBLIC_PATH . '/' . ltrim($favicon, '/'))): ?>
<link rel="icon" href="<?= e(media_url($favicon)) ?>">
<?php endif; ?>
<link href="<?= e(asset('assets/vendor/bootstrap/css/bootstrap.min.css')) ?>" rel="stylesheet">
<link href="<?= e(asset('assets/vendor/fontawesome/css/all.min.css')) ?>" rel="stylesheet">
<link href="<?= e(asset('assets/vendor/fonts/fonts.css')) ?>" rel="stylesheet">
<link href="<?= e(asset('assets/css/edujuego.css')) ?>" rel="stylesheet">
<style>
  :root {
    --eb-primary: <?= e(setting('color_primary', '#0B5ED7')) ?>;
    --eb-secondary: <?= e(setting('color_secondary', '#4FC3F7')) ?>;
  }
</style>
</head>
<body>
<div class="eb-shell">

  <aside class="eb-sidebar">
    <div class="eb-sidebar__brand">
      <img src="<?= e(media_url($logo)) ?>" alt="Logo" onerror="this.style.display='none'">
      <span><?= e(setting('system_name', 'EduJuego')) ?>
        <small><?= e(setting('institution_name', '')) ?></small>
      </span>
    </div>
    <?php require APP_PATH . '/views/partials/sidebar.php'; ?>
  </aside>

  <div class="eb-main">
    <header class="eb-topbar">
      <button class="eb-burger" data-eb-burger aria-label="Abrir menu"><i class="fa-solid fa-bars"></i></button>
      <h1><?= e(isset($title) ? $title : 'Inicio') ?></h1>
      <div class="ms-auto d-flex align-items-center gap-2">
        <?php if (Auth::isStudent()): ?>
          <a class="eb-chip" href="<?= e(url('/estudiante/notificaciones')) ?>">
            <i class="fa-solid fa-bell"></i><?= (int) $unread ?>
          </a>
        <?php endif; ?>
        <div class="dropdown">
          <button class="btn btn-sm btn-outline-primary dropdown-toggle" data-bs-toggle="dropdown">
            <i class="fa-solid fa-user"></i> <?= e(Auth::fullName()) ?>
          </button>
          <ul class="dropdown-menu dropdown-menu-end">
            <li><span class="dropdown-item-text small text-muted"><?= e(ucfirst(Auth::role())) ?></span></li>
            <?php if (Auth::isStudent()): ?>
              <li><a class="dropdown-item" href="<?= e(url('/estudiante/perfil')) ?>">Mi perfil</a></li>
            <?php else: ?>
              <li><a class="dropdown-item" href="<?= e(url('/cambiar-clave')) ?>">Cambiar contrasena</a></li>
            <?php endif; ?>
            <li><hr class="dropdown-divider"></li>
            <li>
              <form method="post" action="<?= e(url('/logout')) ?>" class="px-3 py-1">
                <?= csrf_field() ?>
                <button class="btn btn-sm btn-outline-danger w-100" type="submit">Cerrar sesion</button>
              </form>
            </li>
          </ul>
        </div>
      </div>
    </header>

    <main class="eb-content">
      <?php require APP_PATH . '/views/partials/flash.php'; ?>
      <?= $content ?>
    </main>
  </div>
</div>

<script src="<?= e(asset('assets/vendor/bootstrap/js/bootstrap.bundle.min.js')) ?>"></script>
<script src="<?= e(asset('assets/js/app.js')) ?>"></script>
<?= isset($scripts) ? $scripts : '' ?>
</body>
</html>
