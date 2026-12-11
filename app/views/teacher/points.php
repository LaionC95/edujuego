<div class="alert alert-info">
  <i class="fa-solid fa-circle-info"></i>
  Los puntos asignados manualmente son parte de la gamificacion y <strong>no modifican la calificacion</strong>
  academica. Cada movimiento queda registrado con tu nombre en el historial.
</div>

<div class="eb-card mb-3">
  <div class="eb-card__body">
    <form class="row g-2 align-items-end" method="get">
      <div class="col-md-5">
        <label class="form-label" for="curso">Curso</label>
        <select class="form-select" id="curso" name="curso" onchange="this.form.submit()">
          <option value="0">Selecciona un curso</option>
          <?php foreach ($courses as $course): ?>
            <option value="<?= (int) $course['id'] ?>" <?= $courseId === (int) $course['id'] ? 'selected' : '' ?>>
              <?= e($course['display_name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
    </form>
  </div>
</div>

<?php if ($courseId && $students): ?>
  <div class="eb-card">
    <div class="eb-card__body p-0">
      <div class="eb-table-wrap">
      <table class="table mb-0">
        <thead><tr><th>Estudiante</th><th>Saldo</th><th style="width: 420px">Asignar puntos</th></tr></thead>
        <tbody>
        <?php foreach ($students as $student): ?>
          <tr>
            <td class="fw-bold"><?= e($student['last_name'] . ' ' . $student['first_name']) ?></td>
            <td><i class="fa-solid fa-coins eb-coin"></i> <?= format_points($student['points_balance']) ?></td>
            <td>
              <form class="d-flex gap-2" method="post" action="<?= e(url('/docente/puntos')) ?>" data-once>
                <?= csrf_field() ?>
                <input type="hidden" name="student_id" value="<?= (int) $student['id'] ?>">
                <input type="hidden" name="course_id" value="<?= (int) $courseId ?>">
                <input class="form-control form-control-sm" name="amount" type="number" style="max-width:110px"
                       min="-5000" max="5000" placeholder="Puntos" required>
                <input class="form-control form-control-sm" name="reason" maxlength="200"
                       placeholder="Motivo (obligatorio)" required>
                <button class="btn btn-sm btn-primary" type="submit">Dar</button>
                <a class="btn btn-sm btn-outline-secondary"
                   href="<?= e(url('/docente/puntos/estudiante/' . (int) $student['id'])) ?>">Historial</a>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
      </div>
    </div>
  </div>
<?php elseif ($courseId): ?>
  <div class="eb-card"><div class="eb-card__body">
    <?php $message = 'Este curso no tiene estudiantes matriculados.'; require APP_PATH . '/views/partials/empty.php'; ?>
  </div></div>
<?php endif; ?>
