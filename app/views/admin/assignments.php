<div class="alert alert-info">
  <i class="fa-solid fa-circle-info"></i>
  El distributivo define quien ensena que. Es tambien la base de los permisos: un docente
  solo ve las cartillas, niveles y calificaciones de las combinaciones que aparecen aqui.
</div>

<div class="row g-3">
  <div class="col-lg-8">
    <div class="eb-card">
      <div class="eb-card__header"><h2>Asignaciones</h2>
        <form method="get">
          <select class="form-select form-select-sm" name="periodo" onchange="this.form.submit()">
            <option value="0">Todos los periodos</option>
            <?php foreach ($periods as $period): ?>
              <option value="<?= (int) $period['id'] ?>" <?= $periodId === (int) $period['id'] ? 'selected' : '' ?>>
                <?= e($period['name'] . ' (' . $period['year_name'] . ')') ?></option>
            <?php endforeach; ?>
          </select>
        </form>
      </div>
      <div class="eb-card__body p-0">
        <?php if (!$assignments): ?>
          <div class="p-3"><?php $message = 'No hay asignaciones en este periodo.'; require APP_PATH . '/views/partials/empty.php'; ?></div>
        <?php else: ?>
          <div class="eb-table-wrap">
          <table class="table mb-0">
            <thead><tr><th>Docente</th><th>Curso</th><th>Materia</th><th>Periodo</th><th>Cartillas</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($assignments as $row): ?>
              <tr>
                <td class="fw-bold"><?= e($row['teacher_name']) ?></td>
                <td><?= e($row['course_name']) ?></td>
                <td><?= e($row['subject_name']) ?></td>
                <td class="small text-muted"><?= e($row['period_name']) ?></td>
                <td><?= (int) $row['card_count'] ?></td>
                <td class="text-end">
                  <form method="post" action="<?= e(url('/admin/distributivo/' . (int) $row['id'] . '/eliminar')) ?>"
                        data-confirm="Se eliminara la asignacion. El contenido creado se conserva. Continuar?">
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
      <div class="eb-card__header"><h2>Nueva asignacion</h2></div>
      <div class="eb-card__body">
        <form method="post" action="<?= e(url('/admin/distributivo')) ?>">
          <?= csrf_field() ?>
          <div class="mb-3"><label class="form-label" for="a_teacher">Docente</label>
            <select class="form-select" id="a_teacher" name="teacher_id" required>
              <?php foreach ($teachers as $teacher): ?>
                <option value="<?= (int) $teacher['id'] ?>">
                  <?= e($teacher['last_name'] . ' ' . $teacher['first_name']) ?></option>
              <?php endforeach; ?>
            </select></div>
          <div class="mb-3"><label class="form-label" for="a_course">Curso</label>
            <select class="form-select" id="a_course" name="course_id" required>
              <?php foreach ($courses as $course): ?>
                <option value="<?= (int) $course['id'] ?>"><?= e($course['display_name']) ?></option>
              <?php endforeach; ?>
            </select></div>
          <div class="mb-3"><label class="form-label" for="a_subject">Materia</label>
            <select class="form-select" id="a_subject" name="subject_id" required>
              <?php foreach ($subjects as $subject): ?>
                <option value="<?= (int) $subject['id'] ?>"><?= e($subject['name']) ?></option>
              <?php endforeach; ?>
            </select></div>
          <div class="mb-3"><label class="form-label" for="a_period">Periodo</label>
            <select class="form-select" id="a_period" name="academic_period_id" required>
              <?php foreach ($periods as $period): ?>
                <option value="<?= (int) $period['id'] ?>" <?= (int) $period['is_current'] === 1 ? 'selected' : '' ?>>
                  <?= e($period['name'] . ' (' . $period['year_name'] . ')') ?></option>
              <?php endforeach; ?>
            </select></div>
          <button class="btn btn-primary w-100" type="submit">Asignar</button>
        </form>
      </div>
    </div>
  </div>
</div>
