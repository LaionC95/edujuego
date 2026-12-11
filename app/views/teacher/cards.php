<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
  <p class="text-muted small mb-0">
    Cada cartilla pertenece a una combinacion de curso, materia y periodo de tu distributivo.
  </p>
  <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalCard"
          data-eb-fill="#formCard" data-eb-action="<?= e(url('/docente/cartillas')) ?>">
    <i class="fa-solid fa-plus"></i> Nueva cartilla
  </button>
</div>

<?php if (!$assignments): ?>
  <div class="alert alert-warning">Aun no tienes asignaciones en el distributivo. Solicitalas al administrador.</div>
<?php endif; ?>

<div class="row g-3">
  <?php if (!$cards): ?>
    <div class="col-12"><div class="eb-card"><div class="eb-card__body">
      <?php $message = 'Todavia no has creado cartillas.';
            $hint = 'Una cartilla agrupa los niveles de una materia.';
            require APP_PATH . '/views/partials/empty.php'; ?>
    </div></div></div>
  <?php else: foreach ($cards as $card): ?>
    <div class="col-sm-6 col-lg-4">
      <div class="eb-subject">
        <div class="eb-subject__cover"
             <?= $card['color'] ? 'style="background: linear-gradient(135deg,' . e($card['color']) . ',#4FC3F7)"' : '' ?>>
          <i class="fa-solid <?= e($card['icon'] ?: 'fa-layer-group') ?>"></i>
        </div>
        <div class="eb-subject__body">
          <div class="d-flex justify-content-between align-items-start gap-2">
            <h3><?= e($card['name']) ?></h3>
            <?= status_badge($card['status']) ?>
          </div>
          <p><?= e($card['subject_name']) ?> &middot; <?= e($card['course_name']) ?></p>
          <div class="small text-muted mb-2">
            <i class="fa-regular fa-calendar"></i> <?= e($card['period_name']) ?>
            &middot; <?= (int) $card['level_count'] ?> nivel(es)
          </div>
          <div class="d-flex gap-2 flex-wrap">
            <a class="btn btn-sm btn-primary" href="<?= e(url('/docente/niveles?cartilla=' . (int) $card['id'])) ?>">Niveles</a>
            <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#modalCard"
                    data-eb-fill="#formCard"
                    data-eb-action="<?= e(url('/docente/cartilla/' . (int) $card['id'])) ?>"
                    data-eb-payload='<?= e(json_encode(array(
                        'teacher_assignment_id' => $card['teacher_assignment_id'],
                        'name' => $card['name'], 'description' => $card['description'],
                        'icon' => $card['icon'], 'color' => $card['color'],
                        'sort_order' => $card['sort_order'], 'status' => $card['status'],
                    ), JSON_HEX_APOS | JSON_HEX_QUOT)) ?>'>Editar</button>
            <form method="post" action="<?= e(url('/docente/cartilla/' . (int) $card['id'] . '/eliminar')) ?>"
                  data-confirm="Se eliminara la cartilla. Los resultados historicos se conservan. Continuar?">
              <?= csrf_field() ?>
              <button class="btn btn-sm btn-outline-danger" type="submit">Eliminar</button>
            </form>
          </div>
        </div>
      </div>
    </div>
  <?php endforeach; endif; ?>
</div>

<div class="modal fade" id="modalCard" tabindex="-1">
  <div class="modal-dialog">
    <form class="modal-content" id="formCard" method="post" action="<?= e(url('/docente/cartillas')) ?>"
          enctype="multipart/form-data">
      <?= csrf_field() ?>
      <div class="modal-header"><h5 class="modal-title">Cartilla</h5>
        <button class="btn-close" data-bs-dismiss="modal" type="button"></button></div>
      <div class="modal-body">
        <div class="mb-3">
          <label class="form-label" for="card_assignment">Curso, materia y periodo</label>
          <select class="form-select" id="card_assignment" name="teacher_assignment_id" required>
            <?php foreach ($assignments as $assignment): ?>
              <option value="<?= (int) $assignment['id'] ?>">
                <?= e($assignment['course_name'] . ' - ' . $assignment['subject_name'] . ' (' . $assignment['period_name'] . ')') ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="mb-3"><label class="form-label" for="card_name">Nombre</label>
          <input class="form-control" id="card_name" name="name" maxlength="120" required></div>
        <div class="mb-3"><label class="form-label" for="card_desc">Descripcion</label>
          <textarea class="form-control" id="card_desc" name="description" rows="2" maxlength="400"></textarea></div>
        <div class="row g-2">
          <div class="col-6"><label class="form-label" for="card_icon">Icono</label>
            <input class="form-control" id="card_icon" name="icon" placeholder="fa-flask" maxlength="40"></div>
          <div class="col-6"><label class="form-label" for="card_color">Color</label>
            <input class="form-control form-control-color w-100" id="card_color" name="color" type="color" value="#0B5ED7"></div>
          <div class="col-6"><label class="form-label" for="card_order">Orden</label>
            <input class="form-control" id="card_order" name="sort_order" type="number" min="0" value="0"></div>
          <div class="col-6"><label class="form-label" for="card_status">Estado</label>
            <select class="form-select" id="card_status" name="status">
              <option value="borrador">Borrador</option>
              <option value="activo">Activo</option>
              <option value="inactivo">Inactivo</option>
            </select></div>
          <div class="col-12 mt-2"><label class="form-label" for="card_image">Imagen (opcional)</label>
            <input class="form-control" id="card_image" name="image" type="file" accept="image/*"></div>
        </div>
      </div>
      <div class="modal-footer">
        <button class="btn btn-outline-secondary" data-bs-dismiss="modal" type="button">Cancelar</button>
        <button class="btn btn-primary" type="submit">Guardar cartilla</button>
      </div>
    </form>
  </div>
</div>
