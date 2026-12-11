<div class="row g-3">
  <div class="col-lg-6">
    <div class="eb-card mb-3">
      <div class="eb-card__header"><h2>Mis datos</h2></div>
      <div class="eb-card__body">
        <dl class="row mb-0">
          <dt class="col-5 text-muted">Nombres</dt><dd class="col-7"><?= e($student['first_name']) ?></dd>
          <dt class="col-5 text-muted">Apellidos</dt><dd class="col-7"><?= e($student['last_name']) ?></dd>
          <dt class="col-5 text-muted">Curso</dt><dd class="col-7"><?= e($student['course_name'] ?: 'Sin matricula activa') ?></dd>
          <dt class="col-5 text-muted">Puntos</dt>
          <dd class="col-7"><i class="fa-solid fa-coins eb-coin"></i> <?= format_points($student['points_balance']) ?></dd>
        </dl>
        <p class="small text-muted mt-3 mb-0">
          Si algun dato es incorrecto, comunicalo a secretaria: por seguridad no puedes editarlo desde aqui.
        </p>
      </div>
    </div>

    <div class="eb-card">
      <div class="eb-card__header"><h2>Mi alias en el ranking</h2></div>
      <div class="eb-card__body">
        <form method="post" action="<?= e(url('/estudiante/perfil/alias')) ?>">
          <?= csrf_field() ?>
          <label class="form-label" for="alias">Alias</label>
          <input class="form-control" id="alias" name="alias" maxlength="40"
                 value="<?= e($student['alias']) ?>" placeholder="Como quieres aparecer en el ranking">
          <div class="form-text mb-3">Letras, numeros y espacios. Entre 3 y 40 caracteres.</div>
          <button class="btn btn-primary" type="submit">Guardar alias</button>
        </form>
      </div>
    </div>
  </div>

  <div class="col-lg-6">
    <div class="eb-card">
      <div class="eb-card__header"><h2>Cambiar contrasena</h2></div>
      <div class="eb-card__body">
        <?php if (!$canChangePassword): ?>
          <p class="text-muted mb-0">El cambio de contrasena esta deshabilitado. Solicitalo en el area de sistemas.</p>
        <?php else: ?>
          <form method="post" action="<?= e(url('/estudiante/perfil/clave')) ?>" data-once>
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
            <div class="mb-3">
              <label class="form-label" for="confirm_password">Repite la nueva contrasena</label>
              <input class="form-control" id="confirm_password" name="confirm_password" type="password" required>
            </div>
            <button class="btn btn-primary" type="submit">Actualizar contrasena</button>
          </form>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>
