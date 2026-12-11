<div class="eb-card mb-3">
  <div class="eb-card__body d-flex align-items-center justify-content-between flex-wrap gap-3">
    <div>
      <h2 class="mb-1">Tienda de recompensas</h2>
      <p class="text-muted small mb-0">Canjea los puntos que ganaste resolviendo niveles.</p>
    </div>
    <div class="eb-stat eb-stat--gold" style="min-width: 220px">
      <div class="eb-stat__icon"><i class="fa-solid fa-coins"></i></div>
      <div><div class="eb-stat__value"><?= format_points($balance) ?></div>
           <div class="eb-stat__label">Puntos disponibles</div></div>
    </div>
  </div>
</div>

<?php if (!$enabled): ?>
  <div class="alert alert-warning">La tienda esta cerrada temporalmente.</div>
<?php endif; ?>

<div class="row g-3">
  <?php if (!$rewards): ?>
    <div class="col-12"><div class="eb-card"><div class="eb-card__body">
      <?php $message = 'Todavia no hay recompensas publicadas.'; require APP_PATH . '/views/partials/empty.php'; ?>
    </div></div></div>
  <?php else: foreach ($rewards as $reward):
    $affordable = (int) $balance >= (int) $reward['price_points'];
    $inStock = (int) $reward['unlimited_stock'] === 1 || (int) $reward['stock'] > 0; ?>
    <div class="col-sm-6 col-lg-4">
      <div class="eb-reward">
        <div class="eb-reward__cover"
             <?= $reward['image_path'] ? 'style="background-image:url(' . e(url($reward['image_path'])) . ')"' : '' ?>>
          <?php if (!$reward['image_path']): ?><i class="fa-solid fa-gift"></i><?php endif; ?>
        </div>
        <div class="eb-reward__body">
          <h3 class="h6 mb-0"><?= e($reward['name']) ?></h3>
          <p class="text-muted small mb-1"><?= e($reward['description']) ?></p>
          <div class="eb-reward__price"><i class="fa-solid fa-coins"></i> <?= format_points($reward['price_points']) ?></div>
          <div class="small text-muted">
            <?= (int) $reward['unlimited_stock'] === 1
                ? 'Disponibilidad ilimitada'
                : 'Quedan ' . (int) $reward['stock'] . ' unidad(es)' ?>
          </div>
          <form class="mt-auto pt-2" method="post" action="<?= e(url('/estudiante/tienda/canjear')) ?>" data-once
                data-confirm="Se descontaran <?= (int) $reward['price_points'] ?> puntos de tu saldo. Confirmas el canje?">
            <?= csrf_field() ?>
            <input type="hidden" name="reward_id" value="<?= (int) $reward['id'] ?>">
            <input type="hidden" name="store_key" value="<?= e($storeKey) ?>">
            <button class="btn btn-primary w-100" type="submit"
                    <?= (!$enabled || !$affordable || !$inStock) ? 'disabled' : '' ?>>
              <?php if (!$inStock): ?>Sin stock
              <?php elseif (!$affordable): ?>Te faltan <?= format_points((int) $reward['price_points'] - (int) $balance) ?> puntos
              <?php else: ?>Canjear<?php endif; ?>
            </button>
          </form>
        </div>
      </div>
    </div>
  <?php endforeach; endif; ?>
</div>

<div class="eb-card mt-3">
  <div class="eb-card__header"><h2>Mis canjes</h2></div>
  <div class="eb-card__body p-0">
    <?php if (!$redemptions): ?>
      <p class="text-muted small p-3 mb-0">Aun no has canjeado ninguna recompensa.</p>
    <?php else: ?>
      <div class="eb-table-wrap">
      <table class="table mb-0">
        <thead><tr><th>Recompensa</th><th>Puntos</th><th>Estado</th><th>Fecha</th></tr></thead>
        <tbody>
        <?php foreach ($redemptions as $item): ?>
          <tr>
            <td><?= e($item['reward_name']) ?></td>
            <td><?= format_points($item['price_points']) ?></td>
            <td><?= status_badge($item['status']) ?></td>
            <td class="small text-muted"><?= format_date($item['requested_at']) ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
      </div>
    <?php endif; ?>
  </div>
</div>
