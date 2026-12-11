<div class="eb-quiz" style="min-height: 100vh">
  <div class="eb-quiz__bar">
    <div class="eb-quiz__counter">Vista previa &middot; asi la vera el estudiante</div>
    <div class="eb-quiz__timer"><i class="fa-regular fa-clock"></i> <span>10:00</span></div>
  </div>
  <div class="eb-quiz__progress"><span style="width: 35%"></span></div>

  <div class="eb-question">
    <div class="eb-question__points"><i class="fa-solid fa-coins eb-coin"></i> <?= (int) $question['points'] ?> puntos</div>
    <h2 class="eb-question__statement"><?= e($question['statement']) ?></h2>
    <?php if ($question['image_path']): ?>
      <img class="eb-question__image" src="<?= e(url($question['image_path'])) ?>" alt="">
    <?php endif; ?>
  </div>

  <div class="eb-options">
    <?php $colors = array('a', 'b', 'c', 'd'); foreach ($options as $index => $option): ?>
      <button class="eb-option eb-option--<?= $colors[$index % 4] ?> <?= (int) $option['is_correct'] === 1 ? 'is-correct' : '' ?>"
              type="button" disabled>
        <span class="eb-option__key"><?= e($option['label']) ?></span>
        <span><?= e($option['option_text']) ?></span>
      </button>
    <?php endforeach; ?>
  </div>

  <?php if ($question['explanation']): ?>
    <div class="eb-feedback">
      <strong><i class="fa-solid fa-lightbulb text-warning"></i> Explicacion</strong>
      <div class="text-muted mt-1"><?= e($question['explanation']) ?></div>
    </div>
  <?php endif; ?>

  <div class="text-center mt-4">
    <button class="btn btn-light" type="button" onclick="window.close()">Cerrar vista previa</button>
  </div>
</div>
