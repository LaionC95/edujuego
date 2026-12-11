<?php
$isEdit = $level !== null;
$action = $isEdit ? url('/docente/nivel/' . (int) $level['id']) : url('/docente/niveles');
$value = function ($key, $default = '') use ($level) {
    return $level && isset($level[$key]) ? $level[$key] : $default;
};
?>
<form method="post" action="<?= e($action) ?>" enctype="multipart/form-data" data-once>
  <?= csrf_field() ?>
  <div class="row g-3">
    <div class="col-lg-7">
      <div class="eb-card mb-3">
        <div class="eb-card__header"><h2>Datos del nivel</h2></div>
        <div class="eb-card__body">
          <div class="mb-3">
            <label class="form-label" for="subject_card_id">Cartilla</label>
            <select class="form-select" id="subject_card_id" name="subject_card_id" required <?= $isEdit ? 'disabled' : '' ?>>
              <?php foreach ($cards as $item): ?>
                <option value="<?= (int) $item['id'] ?>"
                  <?= (int) $value('subject_card_id', $card ? $card['id'] : 0) === (int) $item['id'] ? 'selected' : '' ?>>
                  <?= e($item['name'] . ' - ' . $item['course_name'] . ' / ' . $item['subject_name']) ?>
                </option>
              <?php endforeach; ?>
            </select>
            <?php if ($isEdit): ?>
              <div class="form-text">La cartilla no se cambia despues de crear el nivel: los resultados ya registrados dependen de ella.</div>
            <?php endif; ?>
          </div>

          <div class="row g-2">
            <div class="col-md-8 mb-3">
              <label class="form-label" for="name">Nombre del nivel</label>
              <input class="form-control" id="name" name="name" maxlength="120" required value="<?= e($value('name')) ?>">
            </div>
            <div class="col-md-4 mb-3">
              <label class="form-label" for="level_number">Numero</label>
              <input class="form-control" id="level_number" name="level_number" type="number" min="0" max="999"
                     value="<?= (int) $value('level_number', 1) ?>">
              <div class="form-text">Usa 0 para el nivel tutorial.</div>
            </div>
          </div>

          <div class="mb-3">
            <label class="form-label" for="description">Descripcion</label>
            <textarea class="form-control" id="description" name="description" rows="2"><?= e($value('description')) ?></textarea>
          </div>

          <div class="mb-3">
            <label class="form-label" for="intro_content">Contenido introductorio</label>
            <textarea class="form-control" id="intro_content" name="intro_content" rows="4"><?= e($value('intro_content')) ?></textarea>
            <div class="form-text">Se muestra antes de comenzar. Ideal para el Nivel 0 explicativo.</div>
          </div>

          <div class="form-check mb-3">
            <input class="form-check-input" id="is_tutorial" name="is_tutorial" type="checkbox" value="1"
                   <?= (int) $value('is_tutorial') === 1 ? 'checked' : '' ?>>
            <label class="form-check-label" for="is_tutorial">Es el nivel tutorial de la cartilla</label>
          </div>

          <div class="row g-2">
            <div class="col-md-6 mb-3">
              <label class="form-label" for="image">Imagen del nivel</label>
              <input class="form-control" id="image" name="image" type="file" accept="image/*">
            </div>
            <div class="col-md-6 mb-3">
              <label class="form-label" for="background">Fondo</label>
              <input class="form-control" id="background" name="background" type="file" accept="image/*">
            </div>
          </div>
        </div>
      </div>
    </div>

    <div class="col-lg-5">
      <div class="eb-card mb-3">
        <div class="eb-card__header"><h2>Reglas de juego</h2></div>
        <div class="eb-card__body">
          <div class="row g-2">
            <div class="col-6 mb-3">
              <label class="form-label" for="time_limit_minutes">Tiempo (minutos)</label>
              <input class="form-control" id="time_limit_minutes" name="time_limit_minutes" type="number" min="1" max="300"
                     value="<?= (int) round($value('time_limit_seconds', 600) / 60) ?>" required>
            </div>
            <div class="col-6 mb-3">
              <label class="form-label" for="question_count">Preguntas por intento</label>
              <input class="form-control" id="question_count" name="question_count" type="number" min="1" max="100"
                     value="<?= (int) $value('question_count', 10) ?>" required>
            </div>
            <div class="col-6 mb-3">
              <label class="form-label" for="max_score">Calificacion maxima</label>
              <input class="form-control" id="max_score" name="max_score" type="number" step="0.01" min="1" max="100"
                     value="<?= e($value('max_score', '10.00')) ?>" required>
            </div>
            <div class="col-6 mb-3">
              <label class="form-label" for="attempts_allowed">Intentos permitidos</label>
              <input class="form-control" id="attempts_allowed" name="attempts_allowed" type="number" min="0" max="50"
                     value="<?= (int) $value('attempts_allowed', 1) ?>">
              <div class="form-text">0 = ilimitados.</div>
            </div>
          </div>

          <div class="mb-3">
            <label class="form-label" for="unlock_mode">Modo de desbloqueo</label>
            <select class="form-select" id="unlock_mode" name="unlock_mode">
              <?php foreach (array('libre' => 'Libre', 'secuencial' => 'Secuencial (requiere el nivel anterior)',
                                   'calificacion_minima' => 'Requiere calificacion minima anterior') as $key => $label): ?>
                <option value="<?= $key ?>" <?= $value('unlock_mode', 'secuencial') === $key ? 'selected' : '' ?>>
                  <?= e($label) ?></option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="mb-3">
            <label class="form-label" for="min_score_to_unlock">Calificacion minima para desbloquear el siguiente</label>
            <input class="form-control" id="min_score_to_unlock" name="min_score_to_unlock" type="number"
                   step="0.01" min="0" max="100" value="<?= e($value('min_score_to_unlock', '0.00')) ?>">
          </div>

          <div class="mb-3">
            <label class="form-label" for="result_policy">Politica de resultado con varios intentos</label>
            <select class="form-select" id="result_policy" name="result_policy">
              <?php foreach (array('mejor_calificacion' => 'Mejor calificacion',
                                   'mayor_puntaje' => 'Mayor puntaje',
                                   'ultimo_intento' => 'Ultimo intento') as $key => $label): ?>
                <option value="<?= $key ?>" <?= $value('result_policy', 'mejor_calificacion') === $key ? 'selected' : '' ?>>
                  <?= e($label) ?></option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="mb-3">
            <label class="form-label" for="closes_at">Cierra el (opcional)</label>
            <input class="form-control" id="closes_at" name="closes_at" type="datetime-local"
                   value="<?= $value('closes_at') ? e(date('Y-m-d\TH:i', strtotime($value('closes_at')))) : '' ?>">
          </div>

          <div class="form-check">
            <input class="form-check-input" id="randomize_questions" name="randomize_questions" type="checkbox" value="1"
                   <?= (int) $value('randomize_questions', 1) === 1 ? 'checked' : '' ?>>
            <label class="form-check-label" for="randomize_questions">Seleccionar preguntas al azar del banco</label>
          </div>
          <div class="form-check">
            <input class="form-check-input" id="randomize_options" name="randomize_options" type="checkbox" value="1"
                   <?= (int) $value('randomize_options', 1) === 1 ? 'checked' : '' ?>>
            <label class="form-check-label" for="randomize_options">Mezclar el orden de las opciones</label>
          </div>
          <div class="form-check mb-3">
            <input class="form-check-input" id="show_explanations" name="show_explanations" type="checkbox" value="1"
                   <?= (int) $value('show_explanations', 1) === 1 ? 'checked' : '' ?>>
            <label class="form-check-label" for="show_explanations">Mostrar explicaciones al terminar</label>
          </div>

          <div class="row g-2">
            <div class="col-6">
              <label class="form-label" for="sort_order">Orden</label>
              <input class="form-control" id="sort_order" name="sort_order" type="number" min="0"
                     value="<?= (int) $value('sort_order') ?>">
            </div>
            <div class="col-6">
              <label class="form-label" for="status">Estado</label>
              <select class="form-select" id="status" name="status">
                <?php foreach (array('borrador', 'publicado', 'activo', 'inactivo', 'bloqueado') as $state): ?>
                  <option value="<?= $state ?>" <?= $value('status', 'borrador') === $state ? 'selected' : '' ?>>
                    <?= e(ucfirst($state)) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>
        </div>
      </div>

      <div class="d-flex gap-2">
        <button class="btn btn-primary flex-grow-1" type="submit">
          <?= $isEdit ? 'Guardar cambios' : 'Crear nivel' ?>
        </button>
        <a class="btn btn-outline-secondary" href="<?= e(url('/docente/niveles')) ?>">Cancelar</a>
      </div>
    </div>
  </div>
  <?php if ($isEdit): ?>
    <input type="hidden" name="subject_card_id" value="<?= (int) $value('subject_card_id') ?>">
  <?php endif; ?>
</form>
