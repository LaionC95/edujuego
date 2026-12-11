<div class="eb-card">
  <div class="eb-card__header"><h2>Notificaciones</h2></div>
  <div class="eb-card__body">
    <?php if (!$items): ?>
      <?php $message = 'No tienes notificaciones.'; $icon = 'fa-bell'; require APP_PATH . '/views/partials/empty.php'; ?>
    <?php else: foreach ($items as $item): ?>
      <div class="d-flex gap-3 border-bottom py-3">
        <div class="eb-stat__icon flex-shrink-0"><i class="fa-solid <?= e($item['icon'] ?: 'fa-bell') ?>"></i></div>
        <div class="flex-grow-1">
          <div class="fw-bold"><?= e($item['title']) ?></div>
          <div class="text-muted small"><?= e($item['message']) ?></div>
          <div class="text-muted small mt-1"><?= format_date($item['created_at']) ?></div>
        </div>
        <?php if ($item['url']): ?>
          <a class="btn btn-sm btn-outline-primary align-self-center" href="<?= e(url($item['url'])) ?>">Abrir</a>
        <?php endif; ?>
      </div>
    <?php endforeach; endif; ?>
  </div>
</div>
