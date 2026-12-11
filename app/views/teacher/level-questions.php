<div class="eb-card mb-3">
  <div class="eb-card__body d-flex justify-content-between align-items-center flex-wrap gap-3">
    <div>
      <h2 class="mb-1"><?= e($level['name']) ?></h2>
      <div class="text-muted small">
        <?= e($level['card_name']) ?> &middot; <?= e($level['subject_name']) ?> &middot;
        Se sortean <?= (int) $level['question_count'] ?> preguntas por intento
      </div>
    </div>
    <a class="btn btn-outline-primary" href="<?= e(url('/docente/niveles')) ?>">Volver a niveles</a>
  </div>
</div>

<?php $poolCount = count($pool); if ($poolCount < (int) $level['question_count']): ?>
  <div class="alert alert-warning">
    <i class="fa-solid fa-triangle-exclamation"></i>
    El banco de este nivel tiene <strong><?= $poolCount ?></strong> pregunta(s) y cada intento necesita
    <strong><?= (int) $level['question_count'] ?></strong>. Agrega mas antes de publicar.
  </div>
<?php else: ?>
  <div class="alert alert-success">
    <i class="fa-solid fa-circle-check"></i>
    Banco listo: <?= $poolCount ?> pregunta(s) disponibles para sortear.
  </div>
<?php endif; ?>

<div class="row g-3">
  <div class="col-lg-6">
    <div class="eb-card">
      <div class="eb-card__header"><h2>Preguntas del nivel (<?= $poolCount ?>)</h2></div>
      <div class="eb-card__body p-0">
        <?php if (!$pool): ?>
          <p class="text-muted small p-3 mb-0">Este nivel aun no tiene preguntas asignadas.</p>
        <?php else: ?>
          <div class="eb-table-wrap">
          <table class="table mb-0">
            <thead><tr><th>Pregunta</th><th>Dificultad</th><th>Puntos</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($pool as $question): ?>
              <tr>
                <td><?= e(mb_substr($question['statement'], 0, 90)) ?>
                  <?php if ($question['status'] !== 'activo'): ?>
                    <span class="badge bg-warning-soft text-warning">Inactiva</span>
                  <?php endif; ?>
                </td>
                <td class="text-muted small"><?= e(ucfirst($question['difficulty'])) ?></td>
                <td><?= (int) $question['points'] ?></td>
                <td class="text-end">
                  <form method="post" action="<?= e(url('/docente/nivel/' . (int) $level['id'] . '/preguntas/quitar')) ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="question_id" value="<?= (int) $question['id'] ?>">
                    <button class="btn btn-sm btn-outline-danger" type="submit" title="Quitar del nivel">
                      <i class="fa-solid fa-xmark"></i></button>
                  </form>
                </td>
              </tr>
            <?php endforeach; ?>
            </tbody>
          </table>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <div class="col-lg-6">
    <div class="eb-card">
      <div class="eb-card__header"><h2>Agregar del banco</h2>
        <a class="btn btn-sm btn-outline-primary" href="<?= e(url('/docente/preguntas/nueva')) ?>">Crear pregunta</a></div>
      <div class="eb-card__body">
        <form class="row g-2 mb-3" method="get">
          <div class="col-7">
            <input class="form-control" name="q" placeholder="Buscar por enunciado" value="<?= e($filters['search']) ?>">
          </div>
          <div class="col-5">
            <select class="form-select" name="dificultad">
              <option value="">Toda dificultad</option>
              <?php foreach (array('facil' => 'Facil', 'media' => 'Media', 'dificil' => 'Dificil') as $key => $label): ?>
                <option value="<?= $key ?>" <?= $filters['difficulty'] === $key ? 'selected' : '' ?>><?= e($label) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-12"><button class="btn btn-outline-primary btn-sm w-100" type="submit">Filtrar</button></div>
        </form>

        <form method="post" action="<?= e(url('/docente/nivel/' . (int) $level['id'] . '/preguntas')) ?>">
          <?= csrf_field() ?>
          <div style="max-height: 420px; overflow-y: auto">
            <?php $poolIds = array_column($pool, 'id'); ?>
            <?php foreach ($available as $question):
              if (in_array($question['id'], $poolIds)) { continue; } ?>
              <div class="form-check border-bottom py-2">
                <input class="form-check-input" type="checkbox" name="question_ids[]"
                       value="<?= (int) $question['id'] ?>" id="q<?= (int) $question['id'] ?>">
                <label class="form-check-label" for="q<?= (int) $question['id'] ?>">
                  <?= e(mb_substr($question['statement'], 0, 100)) ?>
                  <span class="badge bg-secondary-soft text-muted"><?= e($question['difficulty']) ?></span>
                  <span class="badge bg-warning-soft text-warning"><?= (int) $question['points'] ?> pts</span>
                </label>
              </div>
            <?php endforeach; ?>
          </div>
          <button class="btn btn-primary w-100 mt-3" type="submit">Agregar seleccionadas</button>
        </form>
      </div>
    </div>
  </div>
</div>
