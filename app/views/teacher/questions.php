<div class="eb-card mb-3">
  <div class="eb-card__body">
    <form class="row g-2 align-items-end" method="get">
      <div class="col-md-4">
        <label class="form-label" for="q">Buscar</label>
        <input class="form-control" id="q" name="q" value="<?= e($filters['search']) ?>" placeholder="Enunciado o etiqueta">
      </div>
      <div class="col-md-3">
        <label class="form-label" for="materia">Materia</label>
        <select class="form-select" id="materia" name="materia">
          <option value="0">Todas</option>
          <?php foreach ($subjects as $subject): ?>
            <option value="<?= (int) $subject['id'] ?>" <?= (int) $filters['subject_id'] === (int) $subject['id'] ? 'selected' : '' ?>>
              <?= e($subject['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-2">
        <label class="form-label" for="dificultad">Dificultad</label>
        <select class="form-select" id="dificultad" name="dificultad">
          <option value="">Todas</option>
          <?php foreach (array('facil' => 'Facil', 'media' => 'Media', 'dificil' => 'Dificil') as $key => $label): ?>
            <option value="<?= $key ?>" <?= $filters['difficulty'] === $key ? 'selected' : '' ?>><?= e($label) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-2">
        <label class="form-label" for="estado">Estado</label>
        <select class="form-select" id="estado" name="estado">
          <option value="">Todos</option>
          <?php foreach (array('activo', 'inactivo', 'borrador') as $state): ?>
            <option value="<?= $state ?>" <?= $filters['status'] === $state ? 'selected' : '' ?>><?= e(ucfirst($state)) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-1 d-grid"><button class="btn btn-primary" type="submit"><i class="fa-solid fa-filter"></i></button></div>
    </form>
  </div>
</div>

<div class="d-flex justify-content-between align-items-center mb-3">
  <p class="text-muted small mb-0">Las preguntas son reutilizables: la misma pregunta puede usarse en varios niveles.</p>
  <a class="btn btn-primary" href="<?= e(url('/docente/preguntas/nueva')) ?>"><i class="fa-solid fa-plus"></i> Nueva pregunta</a>
</div>

<div class="eb-card">
  <div class="eb-card__body p-0">
    <?php if (!$paginator->items): ?>
      <div class="p-3"><?php $message = 'No hay preguntas con estos filtros.'; require APP_PATH . '/views/partials/empty.php'; ?></div>
    <?php else: ?>
      <div class="eb-table-wrap">
      <table class="table table-hover mb-0">
        <thead><tr><th>Enunciado</th><th>Materia</th><th>Dificultad</th><th>Puntos</th><th>Usos</th><th>Estado</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($paginator->items as $question): ?>
          <tr>
            <td><?= e(mb_substr($question['statement'], 0, 110)) ?></td>
            <td class="text-muted small"><?= e($question['subject_name']) ?></td>
            <td class="small"><?= e(ucfirst($question['difficulty'])) ?></td>
            <td><?= (int) $question['points'] ?></td>
            <td class="text-muted small"><?= (int) $question['used_in_levels'] ?></td>
            <td><?= status_badge($question['status']) ?></td>
            <td class="text-end text-nowrap">
              <a class="btn btn-sm btn-outline-secondary" target="_blank"
                 href="<?= e(url('/docente/pregunta/' . (int) $question['id'] . '/vista-previa')) ?>"
                 title="Vista previa"><i class="fa-solid fa-eye"></i></a>
              <a class="btn btn-sm btn-outline-primary"
                 href="<?= e(url('/docente/pregunta/' . (int) $question['id'] . '/editar')) ?>">Editar</a>
              <form class="d-inline" method="post"
                    action="<?= e(url('/docente/pregunta/' . (int) $question['id'] . '/duplicar')) ?>">
                <?= csrf_field() ?><button class="btn btn-sm btn-outline-secondary" type="submit">Duplicar</button>
              </form>
              <form class="d-inline" method="post"
                    action="<?= e(url('/docente/pregunta/' . (int) $question['id'] . '/eliminar')) ?>"
                    data-confirm="Se eliminara la pregunta del banco. Los intentos ya realizados no cambian. Continuar?">
                <?= csrf_field() ?><button class="btn btn-sm btn-outline-danger" type="submit">
                  <i class="fa-solid fa-trash"></i></button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
      </div>
      <div class="p-3"><?php require APP_PATH . '/views/partials/pagination.php'; ?></div>
    <?php endif; ?>
  </div>
</div>
