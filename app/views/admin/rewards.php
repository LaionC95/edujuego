<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
  <p class="text-muted small mb-0">Los canjes descuentan puntos dentro de una transaccion con bloqueo de stock.</p>
  <div class="d-flex gap-2">
    <a class="btn btn-outline-primary" href="<?= e(url('/admin/canjes')) ?>">Ver canjes</a>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalReward"
            data-eb-fill="#formReward" data-eb-action="<?= e(url('/admin/tienda')) ?>">
      <i class="fa-solid fa-plus"></i> Nueva recompensa</button>
  </div>
</div>

<div class="row g-3">
  <?php if (!$rewards): ?>
    <div class="col-12"><div class="eb-card"><div class="eb-card__body">
      <?php $message = 'Aun no hay recompensas en la tienda.'; $icon = 'fa-gift';
            require APP_PATH . '/views/partials/empty.php'; ?>
    </div></div></div>
  <?php else: foreach ($rewards as $reward): ?>
    <div class="col-sm-6 col-lg-4">
      <div class="eb-reward">
        <div class="eb-reward__cover"
             <?= $reward['image_path'] ? 'style="background-image:url(' . e(url($reward['image_path'])) . ')"' : '' ?>>
          <?php if (!$reward['image_path']): ?><i class="fa-solid fa-gift"></i><?php endif; ?>
        </div>
        <div class="eb-reward__body">
          <div class="d-flex justify-content-between align-items-start gap-2">
            <h3 class="h6 mb-0"><?= e($reward['name']) ?></h3><?= status_badge($reward['status']) ?>
          </div>
          <p class="text-muted small mb-1"><?= e($reward['description']) ?></p>
          <div class="eb-reward__price"><i class="fa-solid fa-coins"></i> <?= format_points($reward['price_points']) ?></div>
          <div class="small text-muted">
            <?= (int) $reward['unlimited_stock'] === 1 ? 'Stock ilimitado' : 'Stock: ' . (int) $reward['stock'] ?>
            &middot; <?= (int) $reward['redemption_count'] ?> canje(s)
          </div>
          <div class="d-flex gap-2 mt-2">
            <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#modalReward"
                    data-eb-fill="#formReward"
                    data-eb-action="<?= e(url('/admin/recompensa/' . (int) $reward['id'])) ?>"
                    data-eb-payload='<?= e(json_encode(array(
                      'name' => $reward['name'], 'description' => $reward['description'],
                      'price_points' => $reward['price_points'], 'stock' => $reward['stock'],
                      'unlimited_stock' => $reward['unlimited_stock'],
                      'max_per_student' => $reward['max_per_student'], 'status' => $reward['status'],
                    ), JSON_HEX_APOS | JSON_HEX_QUOT)) ?>'>Editar</button>
            <form method="post" action="<?= e(url('/admin/recompensa/' . (int) $reward['id'] . '/eliminar')) ?>"
                  data-confirm="Se retirara la recompensa de la tienda. Continuar?">
              <?= csrf_field() ?>
              <button class="btn btn-sm btn-outline-danger" type="submit">Eliminar</button>
            </form>
          </div>
        </div>
      </div>
    </div>
  <?php endforeach; endif; ?>
</div>

<div class="modal fade" id="modalReward" tabindex="-1">
  <div class="modal-dialog">
    <form class="modal-content" id="formReward" method="post" action="<?= e(url('/admin/tienda')) ?>"
          enctype="multipart/form-data">
      <?= csrf_field() ?>
      <div class="modal-header"><h5 class="modal-title">Recompensa</h5>
        <button class="btn-close" data-bs-dismiss="modal" type="button"></button></div>
      <div class="modal-body">
        <div class="mb-3"><label class="form-label" for="r_name">Nombre</label>
          <input class="form-control" id="r_name" name="name" maxlength="120" required></div>
        <div class="mb-3"><label class="form-label" for="r_desc">Descripcion</label>
          <textarea class="form-control" id="r_desc" name="description" rows="2"></textarea></div>
        <div class="row g-2">
          <div class="col-6"><label class="form-label" for="r_price">Precio en puntos</label>
            <input class="form-control" id="r_price" name="price_points" type="number" min="1" value="100" required></div>
          <div class="col-6"><label class="form-label" for="r_stock">Stock</label>
            <input class="form-control" id="r_stock" name="stock" type="number" min="0" value="10"></div>
          <div class="col-6"><label class="form-label" for="r_max">Maximo por estudiante</label>
            <input class="form-control" id="r_max" name="max_per_student" type="number" min="0" value="1">
            <div class="form-text">0 = sin limite.</div></div>
          <div class="col-6"><label class="form-label" for="r_status">Estado</label>
            <select class="form-select" id="r_status" name="status">
              <option value="activo">Activo</option><option value="inactivo">Inactivo</option>
            </select></div>
          <div class="col-12">
            <div class="form-check">
              <input class="form-check-input" id="r_unlimited" name="unlimited_stock" type="checkbox" value="1">
              <label class="form-check-label" for="r_unlimited">Stock ilimitado</label>
            </div>
          </div>
          <div class="col-12 mt-2"><label class="form-label" for="r_image">Imagen</label>
            <input class="form-control" id="r_image" name="image" type="file" accept="image/*"></div>
        </div>
      </div>
      <div class="modal-footer">
        <button class="btn btn-outline-secondary" data-bs-dismiss="modal" type="button">Cancelar</button>
        <button class="btn btn-primary" type="submit">Guardar recompensa</button>
      </div>
    </form>
  </div>
</div>
