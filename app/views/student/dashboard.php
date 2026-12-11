<?php if (setting('world_enabled', '1') === '1'): ?>
  <a class="eb-world-cta" href="<?= e(url('/estudiante/mundo')) ?>">
    <div class="eb-world-cta__icon"><i class="fa-solid fa-earth-americas"></i></div>
    <div class="eb-world-cta__text">
      <strong>Entrar a EduJuego World</strong>
      <span>Explora el campus en 3D, encuentra a tus companeros y busca misiones.</span>
    </div>
    <span class="eb-world-cta__go"><i class="fa-solid fa-play"></i> Jugar</span>
  </a>
<?php endif; ?>

<div class="row g-3 mb-3">
  <div class="col-6 col-lg-3">
    <div class="eb-stat eb-stat--gold">
      <div class="eb-stat__icon"><i class="fa-solid fa-coins"></i></div>
      <div><div class="eb-stat__value"><?= format_points($summary['points']) ?></div>
           <div class="eb-stat__label">Puntos disponibles</div></div>
    </div>
  </div>
  <div class="col-6 col-lg-3">
    <div class="eb-stat eb-stat--green">
      <div class="eb-stat__icon"><i class="fa-solid fa-flag-checkered"></i></div>
      <div><div class="eb-stat__value"><?= (int) $summary['completed_levels'] ?></div>
           <div class="eb-stat__label">Niveles completados</div></div>
    </div>
  </div>
  <div class="col-6 col-lg-3">
    <div class="eb-stat">
      <div class="eb-stat__icon"><i class="fa-solid fa-chart-simple"></i></div>
      <div><div class="eb-stat__value"><?= $summary['average_score'] !== null ? format_score($summary['average_score']) : '-' ?></div>
           <div class="eb-stat__label">Promedio general</div></div>
    </div>
  </div>
  <div class="col-6 col-lg-3">
    <div class="eb-stat eb-stat--sky">
      <div class="eb-stat__icon"><i class="fa-solid fa-ranking-star"></i></div>
      <div><div class="eb-stat__value"><?= $position ? '#' . (int) $position : '-' ?></div>
           <div class="eb-stat__label">Puesto en <?= e($enrollment ? $enrollment['display_name'] : 'tu curso') ?></div></div>
    </div>
  </div>
</div>

<div class="row g-3">
  <div class="col-lg-8">
    <div class="eb-card mb-3">
      <div class="eb-card__header">
        <h2>Mis materias</h2>
        <a class="btn btn-sm btn-outline-primary" href="<?= e(url('/estudiante/materias')) ?>">Ver todas</a>
      </div>
      <div class="eb-card__body">
        <?php if (!$subjects): ?>
          <?php require APP_PATH . '/views/partials/empty.php'; ?>
        <?php else: ?>
          <div class="row g-3">
            <?php foreach (array_slice($subjects, 0, 4) as $subject):
              $total = (int) $subject['total_levels'];
              $done = (int) $subject['completed_levels'];
              $percent = $total > 0 ? round($done * 100 / $total) : 0; ?>
              <div class="col-sm-6">
                <a class="eb-subject" href="<?= e(url('/estudiante/cartilla/' . (int) $subject['card_id'])) ?>">
                  <div class="eb-subject__cover" <?= $subject['color'] ? 'style="background: linear-gradient(135deg,' . e($subject['color']) . ',#4FC3F7)"' : '' ?>>
                    <i class="fa-solid <?= e($subject['icon'] ?: 'fa-book') ?>"></i>
                  </div>
                  <div class="eb-subject__body">
                    <h3><?= e($subject['subject_name']) ?></h3>
                    <p><?= e($subject['card_name']) ?></p>
                    <div class="eb-progress"><span style="width: <?= (int) $percent ?>%"></span></div>
                    <div class="small text-muted mt-1"><?= $done ?> de <?= $total ?> niveles</div>
                  </div>
                </a>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>
    </div>

    <div class="eb-card">
      <div class="eb-card__header"><h2>Ultimos resultados</h2>
        <a class="btn btn-sm btn-outline-primary" href="<?= e(url('/estudiante/resultados')) ?>">Historial</a></div>
      <div class="eb-card__body p-0">
        <?php if (!$history): ?>
          <div class="p-3"><?php $message = 'Todavia no has resuelto ningun nivel.'; $hint = 'Empieza por el Nivel 0 de cualquier materia.'; require APP_PATH . '/views/partials/empty.php'; ?></div>
        <?php else: ?>
          <div class="eb-table-wrap">
          <table class="table table-hover mb-0">
            <thead><tr><th>Nivel</th><th>Materia</th><th>Calificacion</th><th>Puntos</th><th>Fecha</th></tr></thead>
            <tbody>
            <?php foreach ($history as $row): ?>
              <tr>
                <td><a href="<?= e(url('/estudiante/resultado/' . (int) $row['id'])) ?>"><?= e($row['level_name']) ?></a></td>
                <td class="text-muted"><?= e($row['subject_name']) ?></td>
                <td class="fw-bold"><?= format_score($row['score']) ?> / <?= format_score($row['max_score']) ?></td>
                <td><i class="fa-solid fa-coins eb-coin"></i> <?= format_points($row['points_earned']) ?></td>
                <td class="text-muted small"><?= format_date($row['finished_at']) ?></td>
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
      <div class="eb-card__header"><h2><i class="fa-solid fa-trophy text-warning"></i> Top del curso</h2></div>
      <div class="eb-card__body">
        <?php if (!$ranking): ?>
          <p class="text-muted small mb-0">Cuando tu curso empiece a jugar, veras aqui el ranking.</p>
        <?php else: foreach ($ranking as $item): ?>
          <div class="eb-rank">
            <div class="eb-rank__pos"><?= (int) $item['position'] ?></div>
            <div><?= e($item['name']) ?></div>
            <div class="eb-rank__points"><?= format_points($item['points']) ?></div>
          </div>
        <?php endforeach; endif; ?>
      </div>
    </div>
  </div>
</div>
