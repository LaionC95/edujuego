<?php if (!$subjects): ?>
  <div class="eb-card"><div class="eb-card__body">
    <?php $message = 'Aun no tienes materias asignadas.';
          $hint = 'Cuando tu docente publique una cartilla, aparecera aqui.';
          require APP_PATH . '/views/partials/empty.php'; ?>
  </div></div>
<?php else: ?>
  <div class="row g-3">
    <?php foreach ($subjects as $subject):
      $total = (int) $subject['total_levels'];
      $done = (int) $subject['completed_levels'];
      $percent = $total > 0 ? round($done * 100 / $total) : 0; ?>
      <div class="col-sm-6 col-lg-4">
        <a class="eb-subject" href="<?= e(url('/estudiante/cartilla/' . (int) $subject['card_id'])) ?>">
          <div class="eb-subject__cover"
               <?= $subject['background_path']
                    ? 'style="background-image:url(' . e(url($subject['background_path'])) . ')"'
                    : ($subject['color'] ? 'style="background: linear-gradient(135deg,' . e($subject['color']) . ',#4FC3F7)"' : '') ?>>
            <?php if (!$subject['background_path']): ?><i class="fa-solid <?= e($subject['icon'] ?: 'fa-book') ?>"></i><?php endif; ?>
          </div>
          <div class="eb-subject__body">
            <h3><?= e($subject['subject_name']) ?></h3>
            <p><?= e($subject['card_description'] ?: $subject['card_name']) ?></p>
            <div class="eb-progress"><span style="width: <?= (int) $percent ?>%"></span></div>
            <div class="small text-muted mt-1"><?= $done ?> de <?= $total ?> niveles completados</div>
          </div>
        </a>
      </div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>
