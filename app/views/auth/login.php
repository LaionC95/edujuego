<div class="eb-auth">
  <div class="eb-auth__card">
    <?php $logo = setting('logo_path', ''); ?>
    <?php if ($logo): ?>
      <img class="eb-auth__logo" src="<?= e(media_url($logo)) ?>" alt="Logo" onerror="this.style.display='none'">
    <?php endif; ?>
    <h1 class="h4 text-center mb-1"><?= e(setting('system_name', 'EduJuego')) ?></h1>
    <p class="text-center text-muted small mb-4"><?= e(setting('institution_name', '')) ?></p>

    <?php require APP_PATH . '/views/partials/flash.php'; ?>

    <form method="post" action="<?= e(url('/login')) ?>" data-once>
      <?= csrf_field() ?>
      <div class="mb-3">
        <label class="form-label" for="cedula">Numero de cedula</label>
        <input class="form-control form-control-lg" id="cedula" name="cedula" inputmode="numeric"
               maxlength="20" autocomplete="username" required autofocus
               value="<?= e(old_value('cedula')) ?>">
      </div>
      <div class="mb-4">
        <label class="form-label" for="password">Contrasena</label>
        <input class="form-control form-control-lg" id="password" name="password" type="password"
               autocomplete="current-password" required>
      </div>
      <button class="btn btn-primary btn-lg w-100" type="submit">Ingresar</button>
    </form>

    <p class="text-center text-muted small mt-4 mb-0">
      Si es tu primer ingreso como estudiante, tu contrasena es tu numero de cedula.
    </p>
  </div>
</div>
