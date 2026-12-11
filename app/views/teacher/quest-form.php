<?php
$isEdit = $quest !== null;
$action = $isEdit ? url('/docente/mision/' . (int) $quest['id']) : url('/docente/misiones');

$value = function ($key, $default = '') use ($quest) {
    return $quest && isset($quest[$key]) && $quest[$key] !== null ? $quest[$key] : $default;
};

// El puntaje minimo se guarda en la escala del nivel y se muestra en
// porcentaje, que es como razona un docente.
$minPercent = '';
if ($isEdit && $quest['min_score'] !== null && (float) $quest['level_max_score'] > 0) {
    $minPercent = round(((float) $quest['min_score'] * 100) / (float) $quest['level_max_score']);
}
?>

<?php if ($isEdit && $errors): ?>
  <div class="alert alert-warning">
    <strong><i class="fa-solid fa-triangle-exclamation"></i> Falta esto para poder publicar:</strong>
    <ul class="mb-0 mt-1 ps-3">
      <?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?>
    </ul>
  </div>
<?php endif; ?>

<form method="post" action="<?= e($action) ?>" data-once>
  <?= csrf_field() ?>
  <div class="row g-3">

    <div class="col-lg-7">
      <!-- ---------------------------- Historia -------------------- -->
      <div class="eb-card mb-3">
        <div class="eb-card__header"><h2>La historia</h2>
          <span class="text-muted small">Lo que verá el estudiante</span></div>
        <div class="eb-card__body">
          <div class="mb-3">
            <label class="form-label" for="title">Título de la misión</label>
            <input class="form-control" id="title" name="title" maxlength="120" required
                   placeholder="El misterio del laboratorio"
                   value="<?= e($value('title')) ?>">
          </div>

          <div class="mb-3">
            <label class="form-label" for="summary">Lo que dice el personaje</label>
            <input class="form-control" id="summary" name="summary" maxlength="255"
                   placeholder="Necesito tu ayuda para resolver un misterio."
                   value="<?= e($value('summary')) ?>">
            <div class="form-text">Aparece en el diálogo, al acercarse al personaje.</div>
          </div>

          <div class="mb-0">
            <label class="form-label" for="description">Historia completa</label>
            <textarea class="form-control" id="description" name="description" rows="4"
                      placeholder="Contexto de la misión: qué se espera del estudiante y por qué importa."><?= e($value('description')) ?></textarea>
            <div class="form-text">Se muestra en la ficha, antes de aceptar.</div>
          </div>
        </div>
      </div>

      <!-- --------------------------- Evaluación -------------------- -->
      <div class="eb-card mb-3">
        <div class="eb-card__header"><h2>La evaluación</h2></div>
        <div class="eb-card__body">
          <div class="alert alert-light border small mb-3">
            <i class="fa-solid fa-circle-info text-primary"></i>
            La misión <strong>apunta</strong> a esta evaluación: no copia las preguntas.
            La nota, los intentos y los puntos los sigue calculando el sistema académico
            con las reglas que definiste en el nivel.
          </div>

          <label class="form-label" for="level_id">Evaluación (nivel)</label>
          <select class="form-select" id="level_id" name="level_id" required>
            <option value="">Selecciona una de tus evaluaciones</option>
            <?php
            $currentCourse = null;
            foreach ($options['levels'] as $level):
                if ($currentCourse !== $level['course_name']) {
                    if ($currentCourse !== null) { echo '</optgroup>'; }
                    $currentCourse = $level['course_name'];
                    echo '<optgroup label="' . e($currentCourse) . '">';
                }
                $published = in_array($level['status'], array('activo', 'publicado'), true);
            ?>
              <option value="<?= (int) $level['id'] ?>"
                <?= (int) $value('level_id') === (int) $level['id'] ? 'selected' : '' ?>>
                <?= e($level['subject_name'] . ' — ' . $level['name']) ?>
                (<?= (int) $level['question_count'] ?> preguntas,
                 <?= (int) round($level['time_limit_seconds'] / 60) ?> min)
                <?= $published ? '' : ' [SIN PUBLICAR]' ?>
                <?= (int) $level['quest_count'] > 0 ? ' [ya tiene misión]' : '' ?>
              </option>
            <?php endforeach; ?>
            <?php if ($currentCourse !== null) { echo '</optgroup>'; } ?>
          </select>
          <div class="form-text">
            Solo aparecen evaluaciones de tu distributivo. Una evaluación sin publicar
            puede asociarse, pero la misión no podrá publicarse hasta que lo esté.
          </div>
        </div>
      </div>

      <!-- ------------------------- Encadenamiento ------------------ -->
      <div class="eb-card">
        <div class="eb-card__header"><h2>Requisito previo</h2>
          <span class="text-muted small">Opcional</span></div>
        <div class="eb-card__body">
          <label class="form-label" for="requires_quest_id">Requiere completar antes</label>
          <select class="form-select" id="requires_quest_id" name="requires_quest_id">
            <option value="">Disponible desde el principio</option>
            <?php foreach ($options['chain'] as $candidate): ?>
              <option value="<?= (int) $candidate['id'] ?>"
                <?= (int) $value('requires_quest_id') === (int) $candidate['id'] ? 'selected' : '' ?>>
                <?= e($candidate['title']) ?>
              </option>
            <?php endforeach; ?>
          </select>
          <div class="form-text">
            El estudiante verá esta misión bloqueada hasta completar la anterior.
            El sistema rechaza cadenas circulares.
          </div>
        </div>
      </div>
    </div>

    <div class="col-lg-5">
      <!-- ---------------------------- Personaje -------------------- -->
      <div class="eb-card mb-3">
        <div class="eb-card__header"><h2>Quién la ofrece</h2></div>
        <div class="eb-card__body">
          <label class="form-label" for="npc_id">Personaje</label>
          <select class="form-select" id="npc_id" name="npc_id" required>
            <option value="">Selecciona un personaje</option>
            <?php foreach ($options['npcs'] as $npc): ?>
              <option value="<?= (int) $npc['id'] ?>"
                <?= (int) $value('npc_id') === (int) $npc['id'] ? 'selected' : '' ?>>
                <?= e($npc['name']) ?><?= $npc['role_label'] ? ' — ' . e($npc['role_label']) : '' ?>
                (<?= e($npc['zone_name'] ?: $npc['zone_code']) ?>)
              </option>
            <?php endforeach; ?>
          </select>
          <div class="form-text">
            El estudiante encontrará la misión donde esté ese personaje.
          </div>
        </div>
      </div>

      <!-- --------------------------- Recompensa -------------------- -->
      <div class="eb-card mb-3">
        <div class="eb-card__header"><h2>Recompensa</h2></div>
        <div class="eb-card__body">
          <div class="alert alert-light border small mb-3">
            Los <strong>EduCoins y el XP por responder bien</strong> ya los otorga la
            evaluación, con los puntos que pusiste en cada pregunta. Aquí solo defines
            un <strong>bono adicional</strong> por completar la misión.
          </div>

          <div class="mb-3">
            <label class="form-label" for="bonus_points">Bono al completar</label>
            <div class="input-group">
              <span class="input-group-text"><i class="fa-solid fa-coins"></i></span>
              <input class="form-control" id="bonus_points" name="bonus_points"
                     type="number" min="0" max="5000"
                     value="<?= (int) $value('bonus_points', 50) ?>">
            </div>
            <div class="form-text">0 = sin bono. Se entrega una sola vez por estudiante.</div>
          </div>

          <div class="mb-0">
            <label class="form-label" for="badge_code">Insignia</label>
            <select class="form-select" id="badge_code" name="badge_code">
              <option value="">Sin insignia</option>
              <?php foreach ($options['badges'] as $badge): ?>
                <option value="<?= e($badge['code']) ?>"
                  <?= $value('badge_code') === $badge['code'] ? 'selected' : '' ?>>
                  <?= e($badge['name']) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>
      </div>

      <!-- ------------------------- Configuración ------------------- -->
      <div class="eb-card mb-3">
        <div class="eb-card__header"><h2>Configuración</h2></div>
        <div class="eb-card__body">
          <div class="row g-2">
            <div class="col-6 mb-3">
              <label class="form-label" for="difficulty">Dificultad</label>
              <select class="form-select" id="difficulty" name="difficulty">
                <?php foreach (array('facil' => 'Fácil', 'media' => 'Media', 'dificil' => 'Difícil') as $key => $label): ?>
                  <option value="<?= $key ?>" <?= $value('difficulty', 'media') === $key ? 'selected' : '' ?>>
                    <?= $label ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-6 mb-3">
              <label class="form-label" for="type">Tipo</label>
              <select class="form-select" id="type" name="type">
                <?php foreach (array('principal' => 'Principal', 'secundaria' => 'Secundaria', 'evento' => 'Evento') as $key => $label): ?>
                  <option value="<?= $key ?>" <?= $value('type', 'principal') === $key ? 'selected' : '' ?>>
                    <?= $label ?></option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>

          <div class="mb-3">
            <label class="form-label" for="min_score_percent">Puntaje mínimo para darla por superada</label>
            <div class="input-group">
              <input class="form-control" id="min_score_percent" name="min_score_percent"
                     type="number" min="0" max="100" placeholder="Sin exigencia extra"
                     value="<?= e($minPercent) ?>">
              <span class="input-group-text">%</span>
            </div>
            <div class="form-text">
              Vacío o 0: basta con aprobar según las reglas del nivel.
              <strong>Una misión nunca aprueba a quien el nivel reprobó</strong>; solo puede
              exigir más.
            </div>
          </div>

          <div class="row g-2">
            <div class="col-12 mb-3">
              <label class="form-label" for="starts_at">Disponible desde</label>
              <input class="form-control" id="starts_at" name="starts_at" type="datetime-local"
                     value="<?= $value('starts_at') ? e(date('Y-m-d\TH:i', strtotime($value('starts_at')))) : '' ?>">
            </div>
            <div class="col-12 mb-3">
              <label class="form-label" for="ends_at">Hasta</label>
              <input class="form-control" id="ends_at" name="ends_at" type="datetime-local"
                     value="<?= $value('ends_at') ? e(date('Y-m-d\TH:i', strtotime($value('ends_at')))) : '' ?>">
              <div class="form-text">Ambas opcionales. Vacías: disponible mientras esté publicada.</div>
            </div>
            <div class="col-6">
              <label class="form-label" for="sort_order">Orden</label>
              <input class="form-control" id="sort_order" name="sort_order" type="number" min="0"
                     value="<?= (int) $value('sort_order') ?>">
            </div>
          </div>
        </div>
      </div>

      <div class="d-flex gap-2 flex-wrap">
        <button class="btn btn-primary flex-grow-1" type="submit">
          <?= $isEdit ? 'Guardar cambios' : 'Crear misión' ?>
        </button>
        <a class="btn btn-outline-secondary" href="<?= e(url('/docente/misiones')) ?>">Cancelar</a>
      </div>

      <?php if ($isEdit): ?>
        <div class="d-flex gap-2 flex-wrap mt-2">
          <a class="btn btn-outline-secondary flex-grow-1" target="_blank"
             href="<?= e(url('/docente/mision/' . (int) $quest['id'] . '/vista-previa')) ?>">
            <i class="fa-solid fa-eye"></i> Previsualizar
          </a>
          <?php if ($quest['status'] !== 'activo'): ?>
            <button class="btn btn-success flex-grow-1" type="submit" form="publishForm"
                    <?= $errors ? 'disabled title="Corrige los avisos de arriba"' : '' ?>>
              <i class="fa-solid fa-rocket"></i> Publicar
            </button>
          <?php else: ?>
            <button class="btn btn-outline-warning flex-grow-1" type="submit" form="draftForm">
              Volver a borrador
            </button>
          <?php endif; ?>
        </div>
      <?php endif; ?>
    </div>
  </div>
</form>

<?php if ($isEdit): ?>
  <form id="publishForm" method="post"
        action="<?= e(url('/docente/mision/' . (int) $quest['id'] . '/publicar')) ?>">
    <?= csrf_field() ?>
  </form>
  <form id="draftForm" method="post"
        action="<?= e(url('/docente/mision/' . (int) $quest['id'] . '/borrador')) ?>">
    <?= csrf_field() ?>
  </form>
<?php endif; ?>
