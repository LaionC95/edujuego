<div class="eb-card mb-3">
  <div class="eb-card__body">
    <form class="row g-2 align-items-end" method="get">
      <div class="col-md-4">
        <label class="form-label" for="q">Buscar</label>
        <input class="form-control" id="q" name="q" value="<?= e($filters['search']) ?>" placeholder="Nombre, apellido o cedula">
      </div>
      <div class="col-md-3">
        <label class="form-label" for="curso">Curso</label>
        <select class="form-select" id="curso" name="curso">
          <option value="0">Todos</option>
          <?php foreach ($courses as $course): ?>
            <option value="<?= (int) $course['id'] ?>" <?= (int) $filters['course_id'] === (int) $course['id'] ? 'selected' : '' ?>>
              <?= e($course['display_name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-3">
        <label class="form-label" for="estado">Estado</label>
        <select class="form-select" id="estado" name="estado">
          <option value="">Todos</option>
          <?php foreach (array('activo', 'inactivo', 'eliminado') as $state): ?>
            <option value="<?= $state ?>" <?= $filters['status'] === $state ? 'selected' : '' ?>><?= e(ucfirst($state)) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-2 d-grid"><button class="btn btn-primary" type="submit">Filtrar</button></div>
    </form>
  </div>
</div>

<div class="d-flex justify-content-end gap-2 mb-3">
  <a class="btn btn-outline-primary" href="<?= e(url('/admin/estudiantes/importar')) ?>">
    <i class="fa-solid fa-file-import"></i> Importar CSV</a>
  <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalStudent">
    <i class="fa-solid fa-plus"></i> Nuevo estudiante</button>
</div>

<div class="eb-card">
  <div class="eb-card__body p-0">
    <?php if (!$paginator->items): ?>
      <div class="p-3"><?php $message = 'No hay estudiantes con estos filtros.'; require APP_PATH . '/views/partials/empty.php'; ?></div>
    <?php else: ?>
      <div class="eb-table-wrap">
      <table class="table table-hover mb-0">
        <thead><tr><th>Estudiante</th><th>Curso</th><th>Puntos</th><th>Niveles</th><th>Estado</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($paginator->items as $student): ?>
          <tr>
            <td class="fw-bold"><?= e($student['last_name'] . ' ' . $student['first_name']) ?></td>
            <td class="text-muted"><?= e($student['course_name'] ?: 'Sin matricula') ?></td>
            <td><i class="fa-solid fa-coins eb-coin"></i> <?= format_points($student['points_balance']) ?></td>
            <td class="small"><?= (int) $student['completed_levels'] ?></td>
            <td><?= status_badge($student['status']) ?></td>
            <td class="text-end">
              <a class="btn btn-sm btn-outline-primary"
                 href="<?= e(url('/admin/estudiante/' . (int) $student['id'])) ?>">Ver ficha</a>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
      </div>
      <div class="p-3"><?php require APP_PATH . '/views/partials/pagination.php'; ?></div>
    <?php endif; ?>
  </div>
</div>

<div class="modal fade" id="modalStudent" tabindex="-1">
  <div class="modal-dialog">
    <form class="modal-content" method="post" action="<?= e(url('/admin/estudiantes')) ?>" data-once>
      <?= csrf_field() ?>
      <div class="modal-header"><h5 class="modal-title">Nuevo estudiante</h5>
        <button class="btn-close" data-bs-dismiss="modal" type="button"></button></div>
      <div class="modal-body">
        <div class="mb-3"><label class="form-label" for="s_cedula">Cedula</label>
          <input class="form-control" id="s_cedula" name="cedula" maxlength="10" inputmode="numeric" required>
          <div class="form-text">Sera su usuario y su contrasena inicial.</div></div>
        <div class="mb-3"><label class="form-label" for="s_first">Nombres</label>
          <input class="form-control" id="s_first" name="first_name" maxlength="80" required></div>
        <div class="mb-3"><label class="form-label" for="s_last">Apellidos</label>
          <input class="form-control" id="s_last" name="last_name" maxlength="80" required></div>
        <div class="mb-0"><label class="form-label" for="s_course">Curso</label>
          <select class="form-select" id="s_course" name="course_id" required>
            <?php foreach ($courses as $course): ?>
              <option value="<?= (int) $course['id'] ?>"><?= e($course['display_name']) ?></option>
            <?php endforeach; ?>
          </select></div>
      </div>
      <div class="modal-footer">
        <button class="btn btn-outline-secondary" data-bs-dismiss="modal" type="button">Cancelar</button>
        <button class="btn btn-primary" type="submit">Crear estudiante</button>
      </div>
    </form>
  </div>
</div>
