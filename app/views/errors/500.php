<div class="eb-auth">
  <div class="eb-auth__card text-center">
    <div class="display-4 fw-bold text-primary">500</div>
    <h1 class="h5">Algo salio mal</h1>
    <p class="text-muted small"><?= e(isset($message) ? $message : 'Ocurrio un error inesperado. El area de sistemas fue notificada.') ?></p>
    <a class="btn btn-primary" href="<?= e(url('/')) ?>">Volver al inicio</a>
  </div>
</div>
