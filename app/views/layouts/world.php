<?php /** Layout a pantalla completa para el mundo 3D. Sin distracciones. */ ?>
<!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no">
<title><?= e(isset($title) ? $title : 'EduJuego World') ?></title>
<?php $favicon = setting('favicon_path', ''); ?>
<?php if ($favicon && is_file(PUBLIC_PATH . '/' . ltrim($favicon, '/'))): ?>
<link rel="icon" href="<?= e(media_url($favicon)) ?>">
<?php endif; ?>
<link href="<?= e(asset('assets/vendor/fontawesome/css/all.min.css')) ?>" rel="stylesheet">
<link href="<?= e(asset('assets/vendor/fonts/fonts.css')) ?>" rel="stylesheet">
<link href="<?= e(asset('assets/world/css/world.css')) ?>" rel="stylesheet">
<style>
  :root {
    --eb-primary: <?= e(setting('color_primary', '#0B5ED7')) ?>;
    --eb-secondary: <?= e(setting('color_secondary', '#4FC3F7')) ?>;
  }
</style>
</head>
<body class="eb-world-body">
<?= $content ?>
<script src="<?= e(asset('assets/vendor/three/three.min.js')) ?>"></script>
<script src="<?= e(asset('assets/world/js/net.js')) ?>"></script>
<script src="<?= e(asset('assets/world/js/campus.js')) ?>"></script>
<script src="<?= e(asset('assets/world/js/avatar.js')) ?>"></script>
<script src="<?= e(asset('assets/world/js/quests.js')) ?>"></script>
<script src="<?= e(asset('assets/world/js/world.js')) ?>"></script>
</body>
</html>
