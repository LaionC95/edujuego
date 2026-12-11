<div class="eb-auth">
  <div class="eb-auth__card text-center">
    <div class="display-4 fw-bold text-primary">404</div>
    <h1 class="h5">No encontramos esta pagina</h1>
    <p class="text-muted small"><?= e(isset($message) ? $message : 'La direccion no existe o cambio de lugar.') ?></p>
    <a class="btn btn-primary" href="<?= e(url('/')) ?>">Volver al inicio</a>
  </div>
</div>
