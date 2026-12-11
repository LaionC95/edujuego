<div class="row g-3">
  <div class="col-lg-8">
    <div class="eb-card">
      <div class="eb-card__header"><h2>Cursos y paralelos</h2>
        <form method="get">
          <select class="form-select form-select-sm" name="anio" onchange="this.form.submit()">
            <?php foreach ($years as $year): ?>
              <option value="<?= (int) $year['id'] ?>" <?= $yearId === (int) $year['id'] ? 'selected' : '' ?>>
                <?= e($year['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </form>
      </div>
      <div class="eb-card__body p-0">
        <?php if (!$courses): ?>
          <div class="p-3"><?php $message = 'No hay cursos en este anio lectivo.'; require APP_PATH . '/views/partials/empty.php'; ?></div>
        <?php else: ?>
          <div class="eb-table-wrap">
          <table class="table mb-0">
            <thead><tr><th>Curso</th><th>Nivel</th><th>Paralelo</th><th>Estudiantes</th><th>Estado</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($courses as $course): ?>
              <tr>
                <td class="fw-bold"><?= e($course['display_name']) ?></td>
                <td class="small text-muted"><?= e($course['grade_level']) ?></td>
                <td class="small"><?= e($course['parallel']) ?></td>
                <td><?= (int) $course['students'] ?></td>
                <td><?= status_badge($course['status']) ?></td>
                <td class="text-end text-nowrap">
                  <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#modalCourse"
                          data-eb-fill="#formCourse"
                          data-eb-action="<?= e(url('/admin/curso/' . (int) $course['id'])) ?>"
                          data-eb-payload='<?= e(json_encode(array(
                            'grade_level' => $course['grade_level'], 'parallel' => $course['parallel'],
                            'sort_order' => $course['sort_order'], 'status' => $course['status'],
                          ), JSON_HEX_APOS | JSON_HEX_QUOT)) ?>'>Editar</button>
                  <form class="d-inline" method="post"
                        action="<?= e(url('/admin/curso/' . (int) $course['id'] . '/eliminar')) ?>"
                        data-confirm="Se eliminara el curso. Solo es posible si no tiene matriculas. Continuar?">
                    <?= csrf_field() ?>
                    <button class="btn btn-sm btn-outline-danger" type="submit"><i class="fa-solid fa-trash"></i></button>
                  </form>
                </td>
              </tr>
            <?php endforeach; ?>
            </tbody>
          </table>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <div class="col-lg-4">
    <div class="eb-card">
      <div class="eb-card__header"><h2>Nuevo curso</h2></div>
      <div class="eb-card__body">
        <form method="post" action="<?= e(url('/admin/cursos')) ?>">
          <?= csrf_field() ?>
          <div class="mb-3"><label class="form-label" for="c_year">Anio lectivo</label>
            <select class="form-select" id="c_year" name="academic_year_id" required>
              <?php foreach ($years as $year): ?>
                <option value="<?= (int) $year['id'] ?>" <?= $yearId === (int) $year['id'] ? 'selected' : '' ?>>
                  <?= e($year['name']) ?></option>
              <?php endforeach; ?>
            </select></div>
          <div class="mb-3"><label class="form-label" for="c_grade">Nivel</label>
            <input class="form-control" id="c_grade" name="grade_level" placeholder="10mo EGB" maxlength="40" required></div>
          <div class="mb-3"><label class="form-label" for="c_parallel">Paralelo</label>
            <input class="form-control" id="c_parallel" name="parallel" placeholder="A" maxlength="10" required></div>
          <div class="mb-3"><label class="form-label" for="c_order">Orden</label>
            <input class="form-control" id="c_order" name="sort_order" type="number" min="0" value="0"></div>
          <button class="btn btn-primary w-100" type="submit">Crear curso</button>
        </form>
      </div>
    </div>
  </div>
</div>

<div class="modal fade" id="modalCourse" tabindex="-1">
  <div class="modal-dialog">
    <form class="modal-content" id="formCourse" method="post" action="">
      <?= csrf_field() ?>
      <div class="modal-header"><h5 class="modal-title">Editar curso</h5>
        <button class="btn-close" data-bs-dismiss="modal" type="button"></button></div>
      <div class="modal-body">
        <div class="mb-3"><label class="form-label" for="e_grade">Nivel</label>
          <input class="form-control" id="e_grade" name="grade_level" maxlength="40" required></div>
        <div class="mb-3"><label class="form-label" for="e_parallel">Paralelo</label>
          <input class="form-control" id="e_parallel" name="parallel" maxlength="10" required></div>
        <div class="mb-3"><label class="form-label" for="e_order">Orden</label>
          <input class="form-control" id="e_order" name="sort_order" type="number" min="0"></div>
        <div class="mb-0"><label class="form-label" for="e_status">Estado</label>
          <select class="form-select" id="e_status" name="status">
            <option value="activo">Activo</option>
            <option value="inactivo">Inactivo</option>
          </select></div>
      </div>
      <div class="modal-footer">
        <button class="btn btn-outline-secondary" data-bs-dismiss="modal" type="button">Cancelar</button>
        <button class="btn btn-primary" type="submit">Guardar</button>
      </div>
    </form>
  </div>
</div>
