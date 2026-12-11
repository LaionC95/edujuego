<div class="eb-auth">
  <div class="eb-auth__card">
    <h1 class="h5 mb-1">Cambia tu contrasena</h1>
    <p class="text-muted small mb-4">
      <?= $forced
        ? 'Por seguridad, debes definir una contrasena propia antes de continuar.'
        : 'Elige una contrasena que solo tu conozcas.' ?>
    </p>

    <?php require APP_PATH . '/views/partials/flash.php'; ?>

    <form method="post" action="<?= e(url('/cambiar-clave')) ?>" data-once>
      <?= csrf_field() ?>
      <div class="mb-3">
        <label class="form-label" for="current_password">Contrasena actual</label>
        <input class="form-control" id="current_password" name="current_password" type="password" required>
      </div>
      <div class="mb-3">
        <label class="form-label" for="new_password">Nueva contrasena</label>
        <input class="form-control" id="new_password" name="new_password" type="password" required minlength="8">
        <div class="form-text">Minimo 8 caracteres, con al menos una letra y un numero.</div>
      </div>
      <div class="mb-4">
        <label class="form-label" for="confirm_password">Repite la nueva contrasena</label>
        <input class="form-control" id="confirm_password" name="confirm_password" type="password" required>
      </div>
      <button class="btn btn-primary w-100" type="submit">Guardar contrasena</button>
    </form>

    <form method="post" action="<?= e(url('/logout')) ?>" class="mt-3 text-center">
      <?= csrf_field() ?>
      <button class="btn btn-link btn-sm text-muted" type="submit">Cerrar sesion</button>
    </form>
  </div>
</div>
