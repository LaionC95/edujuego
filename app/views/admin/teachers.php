<div class="d-flex justify-content-between align-items-end flex-wrap gap-2 mb-3">
  <form class="d-flex gap-2" method="get">
    <input class="form-control" name="q" value="<?= e($filters['search']) ?>" placeholder="Buscar docente">
    <button class="btn btn-outline-primary" type="submit">Buscar</button>
  </form>
  <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalTeacher">
    <i class="fa-solid fa-plus"></i> Nuevo docente</button>
</div>

<div class="eb-card">
  <div class="eb-card__body p-0">
    <?php if (!$paginator->items): ?>
      <div class="p-3"><?php $message = 'No hay docentes registrados.'; require APP_PATH . '/views/partials/empty.php'; ?></div>
    <?php else: ?>
      <div class="eb-table-wrap">
      <table class="table table-hover mb-0">
        <thead><tr><th>Docente</th><th>Cedula</th><th>Correo</th><th>Asignaciones</th><th>Estado</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($paginator->items as $teacher): ?>
          <tr>
            <td class="fw-bold"><?= e($teacher['last_name'] . ' ' . $teacher['first_name']) ?></td>
            <td class="small text-muted"><?= e($teacher['cedula']) ?></td>
            <td class="small text-muted"><?= e($teacher['email']) ?></td>
            <td><?= (int) $teacher['assignments'] ?></td>
            <td><?= status_badge($teacher['status']) ?>
              <?php if ((int) $teacher['must_change_password'] === 1): ?>
                <span class="badge bg-warning-soft text-warning">Debe cambiar clave</span>
              <?php endif; ?>
            </td>
            <td class="text-end"><a class="btn btn-sm btn-outline-primary"
                 href="<?= e(url('/admin/docente/' . (int) $teacher['id'])) ?>">Ver ficha</a></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
      </div>
      <div class="p-3"><?php require APP_PATH . '/views/partials/pagination.php'; ?></div>
    <?php endif; ?>
  </div>
</div>

<div class="modal fade" id="modalTeacher" tabindex="-1">
  <div class="modal-dialog">
    <form class="modal-content" method="post" action="<?= e(url('/admin/docentes')) ?>" data-once>
      <?= csrf_field() ?>
      <div class="modal-header"><h5 class="modal-title">Nuevo docente</h5>
        <button class="btn-close" data-bs-dismiss="modal" type="button"></button></div>
      <div class="modal-body">
        <div class="mb-3"><label class="form-label" for="t_cedula">Cedula</label>
          <input class="form-control" id="t_cedula" name="cedula" maxlength="10" inputmode="numeric" required></div>
        <div class="mb-3"><label class="form-label" for="t_first">Nombres</label>
          <input class="form-control" id="t_first" name="first_name" maxlength="80" required></div>
        <div class="mb-3"><label class="form-label" for="t_last">Apellidos</label>
          <input class="form-control" id="t_last" name="last_name" maxlength="80" required></div>
        <div class="mb-3"><label class="form-label" for="t_title">Titulo</label>
          <input class="form-control" id="t_title" name="title" maxlength="60" placeholder="Lic., Ing., Mgs."></div>
        <div class="mb-0"><label class="form-label" for="t_email">Correo institucional</label>
          <input class="form-control" id="t_email" name="email" type="email" maxlength="120"></div>
        <div class="alert alert-info small mt-3 mb-0">
          Contrasena inicial: <strong><?= e($defaultPassword) ?></strong>.
          El docente debera cambiarla en su primer ingreso.
        </div>
      </div>
      <div class="modal-footer">
        <button class="btn btn-outline-secondary" data-bs-dismiss="modal" type="button">Cancelar</button>
        <button class="btn btn-primary" type="submit">Crear docente</button>
      </div>
    </form>
  </div>
</div>
