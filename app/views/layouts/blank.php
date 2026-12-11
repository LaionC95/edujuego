<?php /** Layout sin navegacion: login, errores y vistas previas. */ ?>
<!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e(isset($title) ? $title : 'EduJuego') ?> &middot; <?= e(setting('system_name', 'EduJuego')) ?></title>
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
<?= $content ?>
<script src="<?= e(asset('assets/vendor/bootstrap/js/bootstrap.bundle.min.js')) ?>"></script>
</body>
</html>
