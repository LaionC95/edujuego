<?php
$correct = (int) $attempt['correct_count'];
$total = (int) $attempt['total_questions'];
$expired = $attempt['status'] === 'expirado';
?>
<div class="eb-result mb-3">
  <div class="mb-2">
    <?php if ($expired): ?>
      <span class="badge bg-warning-soft text-warning fs-6"><i class="fa-solid fa-hourglass-end"></i> Se acabo el tiempo</span>
    <?php else: ?>
      <span class="badge bg-success-soft text-success fs-6"><i class="fa-solid fa-flag-checkered"></i> Nivel completado</span>
    <?php endif; ?>
  </div>
  <h2 class="mb-3"><?= e($attempt['level_name']) ?></h2>

  <div class="row g-3 justify-content-center">
    <div class="col-6 col-md-3">
      <div class="eb-result__score"><?= format_score($attempt['score']) ?></div>
      <div class="text-muted small">Calificacion sobre <?= format_score($attempt['max_score']) ?></div>
    </div>
    <div class="col-6 col-md-3">
      <div class="eb-result__points"><i class="fa-solid fa-coins"></i> <?= format_points($attempt['points_earned']) ?></div>
      <div class="text-muted small">Puntos ganados</div>
    </div>
    <div class="col-6 col-md-3">
      <div class="eb-result__score" style="font-size:34px"><?= $correct ?>/<?= $total ?></div>
      <div class="text-muted small">Respuestas correctas</div>
    </div>
    <div class="col-6 col-md-3">
      <div class="eb-result__score" style="font-size:34px"><?= format_seconds($attempt['time_used_seconds']) ?></div>
      <div class="text-muted small">Tiempo utilizado</div>
    </div>
  </div>

  <div class="d-flex justify-content-center gap-4 mt-3 small">
    <span class="text-success"><i class="fa-solid fa-circle-check"></i> <?= $correct ?> correctas</span>
    <span class="text-danger"><i class="fa-solid fa-circle-xmark"></i> <?= (int) $attempt['incorrect_count'] ?> incorrectas</span>
    <span class="text-muted"><i class="fa-regular fa-circle"></i> <?= (int) $attempt['unanswered_count'] ?> sin responder</span>
  </div>

  <div class="mt-4 d-flex gap-2 justify-content-center flex-wrap">
    <a class="btn btn-primary" href="<?= e(url('/estudiante/cartilla/' . (int) $attempt['subject_card_id'])) ?>">
      Volver a la cartilla</a>
    <a class="btn btn-outline-primary" href="<?= e(url('/estudiante/ranking')) ?>">Ver ranking</a>
    <a class="btn btn-outline-primary" href="<?= e(url('/estudiante/tienda')) ?>">Ir a la tienda</a>
  </div>
</div>

<div class="eb-card">
  <div class="eb-card__header"><h2>Revision de respuestas</h2></div>
  <div class="eb-card__body">
    <?php foreach ($answers as $answer):
      $options = json_decode($answer['snapshot_options'], true); ?>
      <div class="border-bottom pb-3 mb-3">
        <div class="d-flex justify-content-between gap-3">
          <strong><?= (int) $answer['position'] ?>. <?= e($answer['snapshot_statement']) ?></strong>
          <span class="text-nowrap">
            <?php if ((int) $answer['is_correct'] === 1): ?>
              <span class="badge bg-success-soft text-success">+<?= (int) $answer['points_awarded'] ?></span>
            <?php else: ?>
              <span class="badge bg-danger-soft text-danger">0</span>
            <?php endif; ?>
          </span>
        </div>
        <div class="mt-2 small">
          <?php foreach ((array) $options as $option):
            $isSelected = $option['label'] === $answer['selected_value'];
            $isCorrect = $option['label'] === $answer['correct_value']; ?>
            <div class="<?= $isCorrect ? 'text-success fw-bold' : ($isSelected ? 'text-danger' : 'text-muted') ?>">
              <?= $isCorrect ? '<i class="fa-solid fa-circle-check"></i>' : ($isSelected ? '<i class="fa-solid fa-circle-xmark"></i>' : '<i class="fa-regular fa-circle"></i>') ?>
              <?= e($option['label']) ?>) <?= e($option['text']) ?>
              <?php if ($isSelected): ?><em>(tu respuesta)</em><?php endif; ?>
            </div>
          <?php endforeach; ?>
        </div>
        <?php if (!empty($attempt['show_explanations']) && $answer['snapshot_explanation']): ?>
          <div class="alert alert-light border mt-2 mb-0 small">
            <i class="fa-solid fa-lightbulb text-warning"></i> <?= e($answer['snapshot_explanation']) ?>
          </div>
        <?php endif; ?>
      </div>
    <?php endforeach; ?>

    <?php if (!$answers): ?>
      <p class="text-muted mb-0">No se registraron respuestas en este intento.</p>
    <?php endif; ?>
  </div>
</div>
