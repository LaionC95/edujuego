<div class="eb-card mb-3">
  <div class="eb-card__body d-flex align-items-center gap-3 flex-wrap">
    <div class="eb-level__badge"><i class="fa-solid <?= e($card['icon'] ?: 'fa-layer-group') ?>"></i></div>
    <div>
      <h2 class="mb-1"><?= e($card['name']) ?></h2>
      <div class="text-muted small"><?= e($card['subject_name']) ?> &middot; <?= e($card['course_name']) ?></div>
      <?php if ($card['description']): ?><p class="mb-0 mt-1"><?= e($card['description']) ?></p><?php endif; ?>
    </div>
    <a class="btn btn-outline-primary ms-auto" href="<?= e(url('/estudiante/materias')) ?>">
      <i class="fa-solid fa-arrow-left"></i> Materias
    </a>
  </div>
</div>

<?php if (!$levels): ?>
  <div class="eb-card"><div class="eb-card__body">
    <?php $message = 'Esta cartilla todavia no tiene niveles publicados.'; require APP_PATH . '/views/partials/empty.php'; ?>
  </div></div>
<?php else: foreach ($levels as $level):
  $completed = (int) $level['completed'] === 1;
  $classes = 'eb-level' . (!$level['unlocked'] ? ' eb-level--locked' : '') . ($completed ? ' eb-level--done' : ''); ?>
  <div class="<?= $classes ?>">
    <div class="eb-level__badge">
      <?php if (!$level['unlocked']): ?><i class="fa-solid fa-lock"></i>
      <?php elseif ($completed): ?><i class="fa-solid fa-check"></i>
      <?php else: ?><?= (int) $level['level_number'] ?><?php endif; ?>
    </div>
    <div class="flex-grow-1">
      <h3><?= e($level['name']) ?>
        <?php if ((int) $level['is_tutorial'] === 1): ?>
          <span class="badge bg-info-soft text-info">Tutorial</span>
        <?php endif; ?>
      </h3>
      <div class="eb-level__meta">
        <span><i class="fa-regular fa-clock"></i> <?= (int) round($level['time_limit_seconds'] / 60) ?> min</span>
        <span><i class="fa-regular fa-circle-question"></i> <?= (int) $level['question_count'] ?> preguntas</span>
        <span><i class="fa-solid fa-rotate-right"></i>
          <?= $level['attempts_left'] === null ? 'Intentos ilimitados' : $level['attempts_left'] . ' intento(s) restantes' ?>
        </span>
        <?php if ($completed): ?>
          <span class="text-success fw-bold"><i class="fa-solid fa-star"></i>
            <?= format_score($level['score']) ?> / <?= format_score($level['max_score']) ?></span>
        <?php endif; ?>
      </div>
      <?php if (!$level['unlocked'] && $level['lock_reason']): ?>
        <div class="small text-muted mt-1"><i class="fa-solid fa-lock"></i> <?= e($level['lock_reason']) ?></div>
      <?php endif; ?>
    </div>
    <div class="text-end">
      <?php if ($level['unlocked']): ?>
        <a class="btn btn-primary" href="<?= e(url('/estudiante/nivel/' . (int) $level['id'])) ?>">
          <?= $level['attempt_in_progress'] ? 'Continuar' : ($completed ? 'Ver nivel' : 'Jugar') ?>
        </a>
      <?php else: ?>
        <button class="btn btn-outline-secondary" disabled>Bloqueado</button>
      <?php endif; ?>
    </div>
  </div>
<?php endforeach; endif; ?>
