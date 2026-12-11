<div class="row g-3">
  <div class="col-lg-5">
    <div class="eb-card">
      <div class="eb-card__header"><h2>Datos del docente</h2></div>
      <div class="eb-card__body">
        <form method="post" action="<?= e(url('/admin/docente/' . (int) $teacher['id'])) ?>">
          <?= csrf_field() ?>
          <div class="mb-3"><label class="form-label" for="cedula">Cedula</label>
            <input class="form-control" id="cedula" name="cedula" value="<?= e($teacher['cedula']) ?>" maxlength="10"></div>
          <div class="mb-3"><label class="form-label" for="first_name">Nombres</label>
            <input class="form-control" id="first_name" name="first_name" value="<?= e($teacher['first_name']) ?>"></div>
          <div class="mb-3"><label class="form-label" for="last_name">Apellidos</label>
            <input class="form-control" id="last_name" name="last_name" value="<?= e($teacher['last_name']) ?>"></div>
          <div class="mb-3"><label class="form-label" for="title">Titulo</label>
            <input class="form-control" id="title" name="title" value="<?= e($teacher['title']) ?>" maxlength="60"></div>
          <div class="mb-3"><label class="form-label" for="email">Correo</label>
            <input class="form-control" id="email" name="email" type="email" value="<?= e($teacher['email']) ?>"></div>
          <div class="mb-3"><label class="form-label" for="status">Estado</label>
            <select class="form-select" id="status" name="status">
              <?php foreach (array('activo', 'inactivo') as $state): ?>
                <option value="<?= $state ?>" <?= $teacher['status'] === $state ? 'selected' : '' ?>>
                  <?= e(ucfirst($state)) ?></option>
              <?php endforeach; ?>
            </select></div>
          <button class="btn btn-primary w-100" type="submit">Guardar cambios</button>
        </form>
        <hr>
        <div class="d-flex gap-2">
          <form class="flex-grow-1" method="post"
                action="<?= e(url('/admin/docente/' . (int) $teacher['id'] . '/clave')) ?>"
                data-confirm="Se restablecera la contrasena inicial y se le pedira cambiarla. Continuar?">
            <?= csrf_field() ?>
            <button class="btn btn-outline-primary w-100" type="submit">Restablecer contrasena</button>
          </form>
          <form method="post" action="<?= e(url('/admin/docente/' . (int) $teacher['id'] . '/eliminar')) ?>"
                data-confirm="El docente quedara desactivado. Continuar?">
            <?= csrf_field() ?>
            <button class="btn btn-outline-danger" type="submit">Desactivar</button>
          </form>
        </div>
      </div>
    </div>
  </div>

  <div class="col-lg-7">
    <div class="eb-card">
      <div class="eb-card__header"><h2>Distributivo asignado</h2>
        <a class="btn btn-sm btn-outline-primary" href="<?= e(url('/admin/distributivo')) ?>">Gestionar</a></div>
      <div class="eb-card__body p-0">
        <?php if (!$assignments): ?>
          <p class="text-muted small p-3 mb-0">Este docente no tiene cursos ni materias asignadas.</p>
        <?php else: ?>
          <div class="eb-table-wrap">
          <table class="table mb-0">
            <thead><tr><th>Curso</th><th>Materia</th><th>Periodo</th></tr></thead>
            <tbody>
            <?php foreach ($assignments as $row): ?>
              <tr><td class="fw-bold"><?= e($row['course_name']) ?></td>
                  <td><?= e($row['subject_name']) ?></td>
                  <td class="text-muted small"><?= e($row['period_name']) ?></td></tr>
            <?php endforeach; ?>
            </tbody>
          </table>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>
