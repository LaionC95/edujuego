<div class="eb-empty">
  <i class="fa-regular <?= e(isset($icon) ? $icon : 'fa-folder-open') ?>"></i>
  <p class="mb-1 fw-bold"><?= e(isset($message) ? $message : 'Aun no hay informacion aqui.') ?></p>
  <?php if (!empty($hint)): ?><p class="mb-0 small"><?= e($hint) ?></p><?php endif; ?>
</div>
