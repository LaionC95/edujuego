<?php
/** Pantalla de preguntas. El estado autoritativo vive en el servidor. */
$payload = array();
foreach ($questions as $question) {
    $payload[] = array(
        'position'    => (int) $question['position'],
        'statement'   => $question['statement'],
        'image'       => $question['image'],
        'points'      => (int) $question['points'],
        'options'     => $question['options'],
        'answered'    => (bool) $question['answered'],
        'explanation' => null,
    );
}
?>
<div class="eb-quiz" id="eb-quiz"
     data-attempt="<?= (int) $attempt['id'] ?>"
     data-base="<?= e(rtrim(url('/'), '/')) ?>"
     data-token="<?= e(csrf_token()) ?>"
     data-remaining="<?= (int) $remaining ?>"
     data-explanations="<?= (int) $level['show_explanations'] ?>">

  <div class="eb-quiz__bar">
    <div>
      <div class="eb-quiz__counter" id="eb-counter">Pregunta 1 de <?= count($questions) ?></div>
      <div class="small opacity-75"><?= e($level['name']) ?> &middot; <?= e($level['subject_name']) ?></div>
    </div>
    <div class="eb-quiz__timer" id="eb-timer"><i class="fa-regular fa-clock"></i> <span>--:--</span></div>
  </div>

  <div class="eb-quiz__progress"><span id="eb-progress" style="width:0%"></span></div>

  <div id="eb-stage"></div>
  <div id="eb-feedback"></div>

  <div class="text-center mt-4">
    <form method="post" id="eb-finish-form"
          action="<?= e(url('/estudiante/intento/' . (int) $attempt['id'] . '/finalizar')) ?>"
          data-confirm="Se enviaran tus respuestas y finalizara el nivel. Deseas continuar?">
      <?= csrf_field() ?>
      <button class="btn btn-light btn-lg" type="submit">
        <i class="fa-solid fa-flag-checkered"></i> Terminar ahora
      </button>
    </form>
  </div>
</div>

<script>
  window.EB_QUESTIONS = <?= json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
</script>
