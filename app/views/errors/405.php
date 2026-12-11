<div class="eb-auth">
  <div class="eb-auth__card text-center">
    <div class="display-4 fw-bold text-primary">405</div>
    <h1 class="h5">Accion no permitida</h1>
    <p class="text-muted small"><?= e(isset($message) ? $message : 'La operacion solicitada no es valida en esta direccion.') ?></p>
    <a class="btn btn-primary" href="<?= e(url('/')) ?>">Volver al inicio</a>
  </div>
</div>
