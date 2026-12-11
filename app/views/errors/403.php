<div class="eb-auth">
  <div class="eb-auth__card text-center">
    <div class="display-4 fw-bold text-primary">403</div>
    <h1 class="h5">Acceso no permitido</h1>
    <p class="text-muted small"><?= e(isset($message) ? $message : 'No tienes permiso para ver este contenido.') ?></p>
    <a class="btn btn-primary" href="<?= e(url('/')) ?>">Volver al inicio</a>
  </div>
</div>
