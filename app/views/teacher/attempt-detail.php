<div class="eb-card mb-3">
  <div class="eb-card__body">
    <div class="d-flex justify-content-between flex-wrap gap-3">
      <div>
        <h2 class="mb-1"><?= e($attempt['first_name'] . ' ' . $attempt['last_name']) ?></h2>
        <div class="text-muted small">
          <?= e($attempt['level_name']) ?> &middot; <?= e($attempt['subject_name']) ?> &middot;
          Intento #<?= (int) $attempt['attempt_number'] ?> &middot; <?= format_date($attempt['finished_at']) ?>
        </div>
      </div>
      <div class="text-end">
        <div class="eb-result__score" style="font-size:34px"><?= format_score($attempt['score']) ?></div>
        <div class="text-muted small">sobre <?= format_score($attempt['max_score']) ?> &middot;
          <i class="fa-solid fa-coins eb-coin"></i> <?= format_points($attempt['points_earned']) ?> puntos</div>
      </div>
    </div>
    <div class="d-flex gap-4 mt-3 small flex-wrap">
      <span class="text-success"><i class="fa-solid fa-circle-check"></i> <?= (int) $attempt['correct_count'] ?> correctas</span>
      <span class="text-danger"><i class="fa-solid fa-circle-xmark"></i> <?= (int) $attempt['incorrect_count'] ?> incorrectas</span>
      <span class="text-muted"><i class="fa-regular fa-circle"></i> <?= (int) $attempt['unanswered_count'] ?> sin responder</span>
      <span class="text-muted"><i class="fa-regular fa-clock"></i> <?= format_seconds($attempt['time_used_seconds']) ?></span>
      <span><?= status_badge($attempt['status']) ?></span>
    </div>
  </div>
</div>

<div class="eb-card">
  <div class="eb-card__header"><h2>Respuestas registradas</h2>
    <span class="text-muted small">Contenido congelado al momento del intento</span></div>
  <div class="eb-card__body">
    <?php foreach ($answers as $answer): $options = json_decode($answer['snapshot_options'], true); ?>
      <div class="border-bottom pb-3 mb-3">
        <div class="d-flex justify-content-between gap-3">
          <strong><?= (int) $answer['position'] ?>. <?= e($answer['snapshot_statement']) ?></strong>
          <span><?= (int) $answer['is_correct'] === 1
            ? '<span class="badge bg-success-soft text-success">Correcta</span>'
            : '<span class="badge bg-danger-soft text-danger">Incorrecta</span>' ?></span>
        </div>
        <div class="small mt-2">
          <?php foreach ((array) $options as $option):
            $isSelected = $option['label'] === $answer['selected_value'];
            $isCorrect = $option['label'] === $answer['correct_value']; ?>
            <div class="<?= $isCorrect ? 'text-success fw-bold' : ($isSelected ? 'text-danger' : 'text-muted') ?>">
              <?= e($option['label']) ?>) <?= e($option['text']) ?>
              <?php if ($isSelected): ?><em>(marco esta)</em><?php endif; ?>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
    <?php endforeach; ?>
    <?php if (!$answers): ?><p class="text-muted mb-0">El estudiante no registro respuestas.</p><?php endif; ?>
  </div>
</div>
