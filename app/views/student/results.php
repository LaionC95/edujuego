<div class="eb-card">
  <div class="eb-card__header"><h2>Historial de intentos</h2></div>
  <div class="eb-card__body p-0">
    <?php if (!$history): ?>
      <div class="p-3"><?php $message = 'Todavia no tienes resultados.'; require APP_PATH . '/views/partials/empty.php'; ?></div>
    <?php else: ?>
      <div class="eb-table-wrap">
      <table class="table table-hover mb-0">
        <thead><tr><th>Nivel</th><th>Materia</th><th>Correctas</th><th>Calificacion</th><th>Puntos</th><th>Estado</th><th>Fecha</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($history as $row): ?>
          <tr>
            <td><?= e($row['level_name']) ?></td>
            <td class="text-muted"><?= e($row['subject_name']) ?></td>
            <td><?= (int) $row['correct_count'] ?>/<?= (int) $row['total_questions'] ?></td>
            <td class="fw-bold"><?= format_score($row['score']) ?> / <?= format_score($row['max_score']) ?></td>
            <td><i class="fa-solid fa-coins eb-coin"></i> <?= format_points($row['points_earned']) ?></td>
            <td><?= status_badge($row['status']) ?></td>
            <td class="small text-muted"><?= format_date($row['finished_at']) ?></td>
            <td class="text-end"><a class="btn btn-sm btn-outline-primary"
                 href="<?= e(url('/estudiante/resultado/' . (int) $row['id'])) ?>">Detalle</a></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
      </div>
    <?php endif; ?>
  </div>
</div>
