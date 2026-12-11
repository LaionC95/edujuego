<?php
$isEdit = $question !== null;
$action = $isEdit ? url('/docente/pregunta/' . (int) $question['id']) : url('/docente/preguntas');
$map = array('A' => '', 'B' => '', 'C' => '', 'D' => '');
$correct = 'A';
foreach ($options as $option) {
    $map[$option['label']] = $option['option_text'];
    if ((int) $option['is_correct'] === 1) { $correct = $option['label']; }
}
$colors = array('A' => 'danger', 'B' => 'primary', 'C' => 'warning', 'D' => 'success');
?>
<form method="post" action="<?= e($action) ?>" enctype="multipart/form-data" data-once>
  <?= csrf_field() ?>
  <div class="row g-3">
    <div class="col-lg-7">
      <div class="eb-card mb-3">
        <div class="eb-card__header"><h2>Enunciado</h2></div>
        <div class="eb-card__body">
          <div class="mb-3">
            <label class="form-label" for="statement">Pregunta</label>
            <textarea class="form-control" id="statement" name="statement" rows="3" maxlength="1000"
                      required><?= e($isEdit ? $question['statement'] : '') ?></textarea>
          </div>
          <div class="mb-3">
            <label class="form-label" for="image">Imagen de apoyo (opcional)</label>
            <input class="form-control" id="image" name="image" type="file" accept="image/*">
            <?php if ($isEdit && $question['image_path']): ?>
              <img class="img-fluid rounded mt-2" style="max-height:160px"
                   src="<?= e(url($question['image_path'])) ?>" alt="">
            <?php endif; ?>
          </div>
          <div class="mb-0">
            <label class="form-label" for="explanation">Explicacion de la respuesta</label>
            <textarea class="form-control" id="explanation" name="explanation" rows="3"><?= e($isEdit ? $question['explanation'] : '') ?></textarea>
            <div class="form-text">Se muestra al estudiante al terminar el nivel, si el nivel lo permite.</div>
          </div>
        </div>
      </div>

      <div class="eb-card">
        <div class="eb-card__header"><h2>Opciones</h2>
          <span class="text-muted small">Marca cual es la correcta</span></div>
        <div class="eb-card__body">
          <?php foreach ($map as $label => $text): ?>
            <div class="d-flex gap-2 align-items-center mb-3">
              <div class="form-check">
                <input class="form-check-input" type="radio" name="correct_option" value="<?= $label ?>"
                       id="correct<?= $label ?>" <?= $correct === $label ? 'checked' : '' ?> required>
              </div>
              <span class="badge bg-<?= $colors[$label] ?>-soft text-<?= $colors[$label] ?> fs-6"><?= $label ?></span>
              <input class="form-control" name="option_<?= $label ?>" maxlength="500" required
                     placeholder="Texto de la opcion <?= $label ?>" value="<?= e($text) ?>">
            </div>
          <?php endforeach; ?>
          <p class="text-muted small mb-0">
            Este tipo de pregunta es de opcion multiple con una sola respuesta correcta.
            El catalogo de tipos permite agregar otros formatos mas adelante sin rehacer el motor.
          </p>
        </div>
      </div>
    </div>

    <div class="col-lg-5">
      <div class="eb-card mb-3">
        <div class="eb-card__header"><h2>Clasificacion</h2></div>
        <div class="eb-card__body">
          <div class="mb-3">
            <label class="form-label" for="subject_id">Materia</label>
            <select class="form-select" id="subject_id" name="subject_id" required>
              <?php foreach ($subjects as $subject): ?>
                <option value="<?= (int) $subject['id'] ?>"
                  <?= $isEdit && (int) $question['subject_id'] === (int) $subject['id'] ? 'selected' : '' ?>>
                  <?= e($subject['name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="mb-3">
            <label class="form-label" for="category_id">Categoria (opcional)</label>
            <select class="form-select" id="category_id" name="category_id">
              <option value="">Sin categoria</option>
              <?php foreach ($categories as $category): ?>
                <option value="<?= (int) $category['id'] ?>"
                  <?= $isEdit && (int) $question['category_id'] === (int) $category['id'] ? 'selected' : '' ?>>
                  <?= e($category['name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="row g-2">
            <div class="col-6 mb-3">
              <label class="form-label" for="difficulty">Dificultad</label>
              <select class="form-select" id="difficulty" name="difficulty">
                <?php foreach (array('facil' => 'Facil', 'media' => 'Media', 'dificil' => 'Dificil') as $key => $label): ?>
                  <option value="<?= $key ?>" <?= $isEdit && $question['difficulty'] === $key ? 'selected' : '' ?>>
                    <?= e($label) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-6 mb-3">
              <label class="form-label" for="points">Puntos</label>
              <input class="form-control" id="points" name="points" type="number" min="0" max="1000"
                     value="<?= (int) ($isEdit ? $question['points'] : 10) ?>">
              <div class="form-text">Puntos de juego, no la nota.</div>
            </div>
          </div>
          <div class="mb-3">
            <label class="form-label" for="tags">Etiquetas</label>
            <input class="form-control" id="tags" name="tags" maxlength="255"
                   value="<?= e($isEdit ? $question['tags'] : '') ?>" placeholder="fracciones, repaso">
          </div>
          <div class="mb-0">
            <label class="form-label" for="status">Estado</label>
            <select class="form-select" id="status" name="status">
              <?php foreach (array('activo', 'inactivo', 'borrador') as $state): ?>
                <option value="<?= $state ?>" <?= $isEdit && $question['status'] === $state ? 'selected' : '' ?>>
                  <?= e(ucfirst($state)) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>
      </div>

      <?php if ($isEdit): ?>
        <div class="alert alert-info small">
          <i class="fa-solid fa-clock-rotate-left"></i>
          Al guardar se crea una nueva version de la pregunta. Los intentos ya realizados conservan
          el texto y las opciones con que fueron respondidos.
        </div>
      <?php endif; ?>

      <div class="d-flex gap-2">
        <button class="btn btn-primary flex-grow-1" type="submit"><?= $isEdit ? 'Guardar cambios' : 'Crear pregunta' ?></button>
        <a class="btn btn-outline-secondary" href="<?= e(url('/docente/preguntas')) ?>">Cancelar</a>
      </div>
    </div>
  </div>
</form>
