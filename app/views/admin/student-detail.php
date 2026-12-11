<div class="row g-3">
  <div class="col-lg-5">
    <div class="eb-card mb-3">
      <div class="eb-card__header"><h2>Datos del estudiante</h2></div>
      <div class="eb-card__body">
        <form method="post" action="<?= e(url('/admin/estudiante/' . (int) $student['id'])) ?>">
          <?= csrf_field() ?>
          <div class="mb-3"><label class="form-label" for="cedula">Cedula</label>
            <input class="form-control" id="cedula" name="cedula" value="<?= e($student['cedula']) ?>" maxlength="10"></div>
          <div class="mb-3"><label class="form-label" for="first_name">Nombres</label>
            <input class="form-control" id="first_name" name="first_name" value="<?= e($student['first_name']) ?>"></div>
          <div class="mb-3"><label class="form-label" for="last_name">Apellidos</label>
            <input class="form-control" id="last_name" name="last_name" value="<?= e($student['last_name']) ?>"></div>
          <div class="mb-3"><label class="form-label" for="course_id">Curso (matricula vigente)</label>
            <select class="form-select" id="course_id" name="course_id">
              <?php foreach ($courses as $course): ?>
                <option value="<?= (int) $course['id'] ?>"
                  <?= (int) $student['course_id'] === (int) $course['id'] ? 'selected' : '' ?>>
                  <?= e($course['display_name']) ?></option>
              <?php endforeach; ?>
            </select></div>
          <div class="mb-3"><label class="form-label" for="status">Estado</label>
            <select class="form-select" id="status" name="status">
              <?php foreach (array('activo', 'inactivo') as $state): ?>
                <option value="<?= $state ?>" <?= $student['status'] === $state ? 'selected' : '' ?>>
                  <?= e(ucfirst($state)) ?></option>
              <?php endforeach; ?>
            </select></div>
          <button class="btn btn-primary w-100" type="submit">Guardar cambios</button>
        </form>

        <hr>
        <div class="d-flex gap-2">
          <form class="flex-grow-1" method="post"
                action="<?= e(url('/admin/estudiante/' . (int) $student['id'] . '/clave')) ?>"
                data-confirm="La contrasena volvera a ser el numero de cedula. Continuar?">
            <?= csrf_field() ?>
            <button class="btn btn-outline-primary w-100" type="submit">Restablecer contrasena</button>
          </form>
          <form method="post" action="<?= e(url('/admin/estudiante/' . (int) $student['id'] . '/eliminar')) ?>"
                data-confirm="El estudiante quedara desactivado. Su historial se conserva. Continuar?">
            <?= csrf_field() ?>
            <button class="btn btn-outline-danger" type="submit">Desactivar</button>
          </form>
        </div>
      </div>
    </div>

    <div class="eb-card">
      <div class="eb-card__header"><h2>Saldo de puntos</h2></div>
      <div class="eb-card__body">
        <div class="eb-stat eb-stat--gold mb-3">
          <div class="eb-stat__icon"><i class="fa-solid fa-coins"></i></div>
          <div><div class="eb-stat__value"><?= format_points($balance['balance']) ?></div>
               <div class="eb-stat__label">Saldo registrado</div></div>
        </div>
        <?php if (!$balance['consistent']): ?>
          <div class="alert alert-danger small mb-0">
            <i class="fa-solid fa-triangle-exclamation"></i>
            Inconsistencia detectada: el libro mayor suma <?= format_points($balance['ledger']) ?> puntos.
            Revisa el historial de transacciones.
          </div>
        <?php else: ?>
          <p class="text-success small mb-0">
            <i class="fa-solid fa-circle-check"></i>
            El saldo coincide con la suma de todas las transacciones.
          </p>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <div class="col-lg-7">
    <div class="eb-card mb-3">
      <div class="eb-card__header"><h2>Ultimos intentos</h2></div>
      <div class="eb-card__body p-0">
        <div class="eb-table-wrap">
        <table class="table mb-0">
          <thead><tr><th>Nivel</th><th>Materia</th><th>Calificacion</th><th>Puntos</th><th>Fecha</th></tr></thead>
          <tbody>
          <?php foreach ($attempts as $row): ?>
            <tr>
              <td><?= e($row['level_name']) ?></td>
              <td class="text-muted small"><?= e($row['subject_name']) ?></td>
              <td class="fw-bold"><?= format_score($row['score']) ?> / <?= format_score($row['max_score']) ?></td>
              <td><?= format_points($row['points_earned']) ?></td>
              <td class="small text-muted"><?= format_date($row['finished_at']) ?></td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
        </div>
        <?php if (!$attempts): ?><p class="text-muted small p-3 mb-0">Sin intentos registrados.</p><?php endif; ?>
      </div>
    </div>

    <div class="eb-card">
      <div class="eb-card__header"><h2>Historial de puntos</h2></div>
      <div class="eb-card__body p-0">
        <div class="eb-table-wrap">
        <table class="table mb-0">
          <thead><tr><th>Fecha</th><th>Concepto</th><th class="text-end">Movimiento</th><th class="text-end">Saldo</th></tr></thead>
          <tbody>
          <?php foreach ($history as $row): ?>
            <tr>
              <td class="small text-muted"><?= format_date($row['created_at']) ?></td>
              <td class="small"><?= e($row['concept']) ?></td>
              <td class="text-end fw-bold <?= (int) $row['amount'] >= 0 ? 'text-success' : 'text-danger' ?>">
                <?= (int) $row['amount'] >= 0 ? '+' : '' ?><?= format_points($row['amount']) ?></td>
              <td class="text-end text-muted"><?= format_points($row['balance_after']) ?></td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
        </div>
        <?php if (!$history): ?><p class="text-muted small p-3 mb-0">Sin movimientos.</p><?php endif; ?>
      </div>
    </div>
  </div>
</div>
