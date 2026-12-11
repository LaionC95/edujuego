<?php if (!empty($flashSuccess)): ?>
  <div class="alert alert-success d-flex align-items-center gap-2" data-eb-autoclose>
    <i class="fa-solid fa-circle-check"></i><div><?= e($flashSuccess) ?></div>
  </div>
<?php endif; ?>
<?php if (!empty($flashError)): ?>
  <div class="alert alert-danger d-flex align-items-center gap-2">
    <i class="fa-solid fa-triangle-exclamation"></i><div><?= e($flashError) ?></div>
  </div>
<?php endif; ?>
<?php if (!empty($flashErrors) && is_array($flashErrors)): ?>
  <div class="alert alert-warning">
    <ul class="mb-0 ps-3">
      <?php foreach ($flashErrors as $message): ?><li><?= e($message) ?></li><?php endforeach; ?>
    </ul>
  </div>
<?php endif; ?>
