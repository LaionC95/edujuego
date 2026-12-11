<div class="d-flex justify-content-end mb-3">
  <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalSubject"
          data-eb-fill="#formSubject" data-eb-action="<?= e(url('/admin/materias')) ?>">
    <i class="fa-solid fa-plus"></i> Nueva materia</button>
</div>

<div class="row g-3">
  <?php if (!$subjects): ?>
    <div class="col-12"><div class="eb-card"><div class="eb-card__body">
      <?php $message = 'Aun no hay materias registradas.'; require APP_PATH . '/views/partials/empty.php'; ?>
    </div></div></div>
  <?php else: foreach ($subjects as $subject): ?>
    <div class="col-sm-6 col-lg-3">
      <div class="eb-subject">
        <div class="eb-subject__cover"
             <?= $subject['color'] ? 'style="background: linear-gradient(135deg,' . e($subject['color']) . ',#4FC3F7)"' : '' ?>>
          <i class="fa-solid <?= e($subject['icon'] ?: 'fa-book') ?>"></i>
        </div>
        <div class="eb-subject__body">
          <div class="d-flex justify-content-between align-items-start gap-2">
            <h3><?= e($subject['name']) ?></h3><?= status_badge($subject['status']) ?>
          </div>
          <p><?= e($subject['description']) ?></p>
          <div class="d-flex gap-2">
            <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#modalSubject"
                    data-eb-fill="#formSubject"
                    data-eb-action="<?= e(url('/admin/materia/' . (int) $subject['id'])) ?>"
                    data-eb-payload='<?= e(json_encode(array(
                      'name' => $subject['name'], 'description' => $subject['description'],
                      'icon' => $subject['icon'], 'color' => $subject['color'],
                      'sort_order' => $subject['sort_order'], 'status' => $subject['status'],
                    ), JSON_HEX_APOS | JSON_HEX_QUOT)) ?>'>Editar</button>
            <form method="post" action="<?= e(url('/admin/materia/' . (int) $subject['id'] . '/eliminar')) ?>"
                  data-confirm="Se eliminara la materia. Continuar?">
              <?= csrf_field() ?>
              <button class="btn btn-sm btn-outline-danger" type="submit">Eliminar</button>
            </form>
          </div>
        </div>
      </div>
    </div>
  <?php endforeach; endif; ?>
</div>

<div class="modal fade" id="modalSubject" tabindex="-1">
  <div class="modal-dialog">
    <form class="modal-content" id="formSubject" method="post" action="<?= e(url('/admin/materias')) ?>"
          enctype="multipart/form-data">
      <?= csrf_field() ?>
      <div class="modal-header"><h5 class="modal-title">Materia</h5>
        <button class="btn-close" data-bs-dismiss="modal" type="button"></button></div>
      <div class="modal-body">
        <div class="mb-3"><label class="form-label" for="m_name">Nombre</label>
          <input class="form-control" id="m_name" name="name" maxlength="80" required></div>
        <div class="mb-3"><label class="form-label" for="m_desc">Descripcion</label>
          <textarea class="form-control" id="m_desc" name="description" rows="2" maxlength="255"></textarea></div>
        <div class="row g-2">
          <div class="col-6"><label class="form-label" for="m_icon">Icono</label>
            <input class="form-control" id="m_icon" name="icon" placeholder="fa-flask" maxlength="40"></div>
          <div class="col-6"><label class="form-label" for="m_color">Color</label>
            <input class="form-control form-control-color w-100" id="m_color" name="color" type="color" value="#0B5ED7"></div>
          <div class="col-6"><label class="form-label" for="m_order">Orden</label>
            <input class="form-control" id="m_order" name="sort_order" type="number" min="0" value="0"></div>
          <div class="col-6"><label class="form-label" for="m_status">Estado</label>
            <select class="form-select" id="m_status" name="status">
              <option value="activo">Activo</option><option value="inactivo">Inactivo</option>
            </select></div>
          <div class="col-12 mt-2"><label class="form-label" for="m_image">Imagen</label>
            <input class="form-control" id="m_image" name="image" type="file" accept="image/*"></div>
        </div>
      </div>
      <div class="modal-footer">
        <button class="btn btn-outline-secondary" data-bs-dismiss="modal" type="button">Cancelar</button>
        <button class="btn btn-primary" type="submit">Guardar materia</button>
      </div>
    </form>
  </div>
</div>
