<div class="row g-3">
  <div class="col-lg-6">
    <div class="eb-card mb-3">
      <div class="eb-card__header"><h2>Anios lectivos</h2></div>
      <div class="eb-card__body p-0">
        <div class="eb-table-wrap">
        <table class="table mb-0">
          <thead><tr><th>Anio</th><th>Inicio</th><th>Fin</th><th>Estado</th><th></th></tr></thead>
          <tbody>
          <?php foreach ($years as $year): ?>
            <tr>
              <td class="fw-bold"><?= e($year['name']) ?>
                <?php if ((int) $year['is_current'] === 1): ?>
                  <span class="badge bg-primary-soft text-primary">Vigente</span><?php endif; ?></td>
              <td class="small"><?= format_date($year['start_date'], false) ?></td>
              <td class="small"><?= format_date($year['end_date'], false) ?></td>
              <td><?= status_badge($year['status']) ?></td>
              <td class="text-end">
                <?php if ((int) $year['is_current'] !== 1): ?>
                  <form method="post" action="<?= e(url('/admin/anio/' . (int) $year['id'] . '/vigente')) ?>">
                    <?= csrf_field() ?>
                    <button class="btn btn-sm btn-outline-primary" type="submit">Marcar vigente</button>
                  </form>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
        </div>
      </div>
    </div>

    <div class="eb-card">
      <div class="eb-card__header"><h2>Nuevo anio lectivo</h2></div>
      <div class="eb-card__body">
        <form method="post" action="<?= e(url('/admin/anios')) ?>">
          <?= csrf_field() ?>
          <div class="mb-3"><label class="form-label" for="y_name">Nombre</label>
            <input class="form-control" id="y_name" name="name" placeholder="2026-2027" maxlength="20" required></div>
          <div class="row g-2">
            <div class="col-6 mb-3"><label class="form-label" for="y_start">Inicio</label>
              <input class="form-control" id="y_start" name="start_date" type="date" required></div>
            <div class="col-6 mb-3"><label class="form-label" for="y_end">Fin</label>
              <input class="form-control" id="y_end" name="end_date" type="date" required></div>
          </div>
          <div class="mb-3"><label class="form-label" for="y_status">Estado</label>
            <select class="form-select" id="y_status" name="status">
              <option value="planificacion">Planificacion</option>
              <option value="activo">Activo</option>
              <option value="cerrado">Cerrado</option>
            </select></div>
          <button class="btn btn-primary w-100" type="submit">Crear anio lectivo</button>
        </form>
      </div>
    </div>
  </div>

  <div class="col-lg-6">
    <div class="eb-card mb-3">
      <div class="eb-card__header"><h2>Periodos academicos</h2></div>
      <div class="eb-card__body p-0">
        <div class="eb-table-wrap">
        <table class="table mb-0">
          <thead><tr><th>Periodo</th><th>Anio</th><th>Rango</th><th></th></tr></thead>
          <tbody>
          <?php foreach ($periods as $period): ?>
            <tr>
              <td class="fw-bold"><?= e($period['name']) ?>
                <?php if ((int) $period['is_current'] === 1): ?>
                  <span class="badge bg-primary-soft text-primary">Vigente</span><?php endif; ?></td>
              <td class="small text-muted"><?= e($period['year_name']) ?></td>
              <td class="small"><?= format_date($period['start_date'], false) ?> -
                  <?= format_date($period['end_date'], false) ?></td>
              <td class="text-end text-nowrap">
                <?php if ((int) $period['is_current'] !== 1): ?>
                  <form class="d-inline" method="post"
                        action="<?= e(url('/admin/periodo/' . (int) $period['id'] . '/vigente')) ?>">
                    <?= csrf_field() ?>
                    <button class="btn btn-sm btn-outline-primary" type="submit">Vigente</button>
                  </form>
                <?php endif; ?>
                <form class="d-inline" method="post"
                      action="<?= e(url('/admin/periodo/' . (int) $period['id'] . '/eliminar')) ?>"
                      data-confirm="Eliminar este periodo?">
                  <?= csrf_field() ?>
                  <button class="btn btn-sm btn-outline-danger" type="submit"><i class="fa-solid fa-trash"></i></button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
        </div>
      </div>
    </div>

    <div class="eb-card">
      <div class="eb-card__header"><h2>Nuevo periodo</h2></div>
      <div class="eb-card__body">
        <p class="text-muted small">
          Los periodos son configurables: quimestres, trimestres, parciales o cualquier division
          que use la institucion.
        </p>
        <form method="post" action="<?= e(url('/admin/periodos')) ?>">
          <?= csrf_field() ?>
          <div class="mb-3"><label class="form-label" for="p_year">Anio lectivo</label>
            <select class="form-select" id="p_year" name="academic_year_id" required>
              <?php foreach ($years as $year): ?>
                <option value="<?= (int) $year['id'] ?>" <?= (int) $year['is_current'] === 1 ? 'selected' : '' ?>>
                  <?= e($year['name']) ?></option>
              <?php endforeach; ?>
            </select></div>
          <div class="row g-2">
            <div class="col-8 mb-3"><label class="form-label" for="p_name">Nombre</label>
              <input class="form-control" id="p_name" name="name" placeholder="Primer quimestre" maxlength="60" required></div>
            <div class="col-4 mb-3"><label class="form-label" for="p_ordinal">Orden</label>
              <input class="form-control" id="p_ordinal" name="ordinal" type="number" min="1" max="20" value="1"></div>
            <div class="col-6 mb-3"><label class="form-label" for="p_start">Inicio</label>
              <input class="form-control" id="p_start" name="start_date" type="date" required></div>
            <div class="col-6 mb-3"><label class="form-label" for="p_end">Fin</label>
              <input class="form-control" id="p_end" name="end_date" type="date" required></div>
          </div>
          <button class="btn btn-primary w-100" type="submit">Crear periodo</button>
        </form>
      </div>
    </div>
  </div>
</div>
