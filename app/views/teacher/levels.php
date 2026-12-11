<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
  <form class="d-flex gap-2" method="get">
    <select class="form-select" name="cartilla" onchange="this.form.submit()">
      <option value="0">Todas las cartillas</option>
      <?php foreach ($cards as $card): ?>
        <option value="<?= (int) $card['id'] ?>" <?= $cardId === (int) $card['id'] ? 'selected' : '' ?>>
          <?= e($card['name'] . ' - ' . $card['course_name']) ?>
        </option>
      <?php endforeach; ?>
    </select>
  </form>
  <a class="btn btn-primary" href="<?= e(url('/docente/niveles/nuevo' . ($cardId ? '?cartilla=' . $cardId : ''))) ?>">
    <i class="fa-solid fa-plus"></i> Nuevo nivel
  </a>
</div>

<?php if (!$levels): ?>
  <div class="eb-card"><div class="eb-card__body">
    <?php $message = 'No hay niveles en esta seleccion.';
          $hint = 'Crea un nivel, asignale preguntas del banco y publicalo.';
          require APP_PATH . '/views/partials/empty.php'; ?>
  </div></div>
<?php else: foreach ($levels as $level): ?>
  <div class="eb-level">
    <div class="eb-level__badge"><?= (int) $level['level_number'] ?></div>
    <div class="flex-grow-1">
      <h3><?= e($level['name']) ?> <?= status_badge($level['status']) ?>
        <?php if ((int) $level['is_tutorial'] === 1): ?>
          <span class="badge bg-info-soft text-info">Tutorial</span><?php endif; ?>
      </h3>
      <div class="eb-level__meta">
        <span><i class="fa-solid fa-layer-group"></i> <?= e($level['card_name']) ?></span>
        <span><i class="fa-regular fa-clock"></i> <?= (int) round($level['time_limit_seconds'] / 60) ?> min</span>
        <span><i class="fa-regular fa-circle-question"></i>
          <?= (int) $level['pool_size'] ?> en el banco / <?= (int) $level['question_count'] ?> por intento</span>
        <span><i class="fa-solid fa-users"></i> <?= (int) $level['attempts'] ?> intentos</span>
      </div>
      <?php if ((int) $level['pool_size'] < (int) $level['question_count']): ?>
        <div class="small text-danger mt-1">
          <i class="fa-solid fa-triangle-exclamation"></i>
          Faltan preguntas: no se puede publicar hasta cubrir <?= (int) $level['question_count'] ?>.
        </div>
      <?php endif; ?>
    </div>
    <div class="d-flex flex-wrap gap-2 justify-content-end" style="max-width: 340px">
      <a class="btn btn-sm btn-primary" href="<?= e(url('/docente/nivel/' . (int) $level['id'] . '/preguntas')) ?>">Preguntas</a>
      <a class="btn btn-sm btn-outline-primary" href="<?= e(url('/docente/nivel/' . (int) $level['id'] . '/editar')) ?>">Editar</a>
      <form method="post" action="<?= e(url('/docente/nivel/' . (int) $level['id'] . '/publicar')) ?>">
        <?= csrf_field() ?>
        <button class="btn btn-sm btn-outline-success" type="submit">
          <?= in_array($level['status'], array('activo', 'publicado'), true) ? 'Despublicar' : 'Publicar' ?>
        </button>
      </form>
      <form method="post" action="<?= e(url('/docente/nivel/' . (int) $level['id'] . '/duplicar')) ?>">
        <?= csrf_field() ?><button class="btn btn-sm btn-outline-secondary" type="submit">Duplicar</button>
      </form>
      <form method="post" action="<?= e(url('/docente/nivel/' . (int) $level['id'] . '/eliminar')) ?>"
            data-confirm="Se eliminara el nivel. Los resultados historicos se conservan. Continuar?">
        <?= csrf_field() ?><button class="btn btn-sm btn-outline-danger" type="submit">Eliminar</button>
      </form>
    </div>
  </div>
<?php endforeach; endif; ?>
