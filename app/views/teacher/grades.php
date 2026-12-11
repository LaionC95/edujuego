<div class="eb-card mb-3">
  <div class="eb-card__body">
    <form class="row g-2 align-items-end" method="get">
      <div class="col-md-3">
        <label class="form-label" for="estudiante">Estudiante</label>
        <input class="form-control" id="estudiante" name="estudiante" value="<?= e($filters['student_search']) ?>"
               placeholder="Nombre o apellido">
      </div>
      <div class="col-md-2">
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
        <label class="form-label" for="nivel">Nivel</label>
        <select class="form-select" id="nivel" name="nivel">
          <option value="0">Todos</option>
          <?php foreach ($levels as $level): ?>
            <option value="<?= (int) $level['id'] ?>" <?= (int) $filters['level_id'] === (int) $level['id'] ? 'selected' : '' ?>>
              <?= e($level['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-2">
        <label class="form-label" for="desde">Desde</label>
        <input class="form-control" id="desde" name="desde" type="date" value="<?= e($filters['date_from']) ?>">
      </div>
      <div class="col-md-2">
        <label class="form-label" for="hasta">Hasta</label>
        <input class="form-control" id="hasta" name="hasta" type="date" value="<?= e($filters['date_to']) ?>">
      </div>
      <div class="col-12 d-flex gap-2">
        <button class="btn btn-primary" type="submit"><i class="fa-solid fa-filter"></i> Filtrar</button>
        <a class="btn btn-outline-secondary" href="<?= e(url('/docente/calificaciones')) ?>">Limpiar</a>
        <div class="ms-auto d-flex gap-2">
          <a class="btn btn-outline-success"
             href="<?= e(url('/docente/calificaciones/exportar?formato=csv&' . http_build_query($_GET))) ?>">
            <i class="fa-solid fa-file-csv"></i> CSV</a>
          <a class="btn btn-outline-danger"
             href="<?= e(url('/docente/calificaciones/exportar?formato=pdf&' . http_build_query($_GET))) ?>">
            <i class="fa-solid fa-file-pdf"></i> PDF</a>
        </div>
      </div>
    </form>
  </div>
</div>

<div class="eb-card">
  <div class="eb-card__body p-0">
    <?php if (!$paginator->items): ?>
      <div class="p-3"><?php $message = 'No hay intentos que coincidan con el filtro.'; require APP_PATH . '/views/partials/empty.php'; ?></div>
    <?php else: ?>
      <div class="eb-table-wrap">
      <table class="table table-hover mb-0">
        <thead><tr>
          <th>Estudiante</th><th>Curso</th><th>Nivel</th><th>#</th>
          <th>Calificacion</th><th>Puntos</th><th>Aciertos</th><th>Tiempo</th><th>Estado</th><th>Fecha</th><th></th>
        </tr></thead>
        <tbody>
        <?php foreach ($paginator->items as $row): ?>
          <tr>
            <td class="fw-bold"><?= e($row['last_name'] . ' ' . $row['first_name']) ?></td>
            <td class="text-muted small"><?= e($row['course_name']) ?></td>
            <td><?= e($row['level_name']) ?></td>
            <td><?= (int) $row['attempt_number'] ?></td>
            <td class="fw-bold"><?= format_score($row['score']) ?> / <?= format_score($row['max_score']) ?></td>
            <td><i class="fa-solid fa-coins eb-coin"></i> <?= format_points($row['points_earned']) ?></td>
            <td class="small"><?= (int) $row['correct_count'] ?>/<?= (int) $row['total_questions'] ?></td>
            <td class="small"><?= format_seconds($row['time_used_seconds']) ?></td>
            <td><?= status_badge($row['status']) ?></td>
            <td class="small text-muted"><?= format_date($row['finished_at']) ?></td>
            <td class="text-end"><a class="btn btn-sm btn-outline-primary"
                 href="<?= e(url('/docente/intento/' . (int) $row['id'])) ?>">Ver</a></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
      </div>
      <div class="p-3"><?php require APP_PATH . '/views/partials/pagination.php'; ?></div>
    <?php endif; ?>
  </div>
</div>
