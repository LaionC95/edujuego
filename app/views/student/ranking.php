<div class="d-flex gap-2 flex-wrap mb-3">
  <?php foreach (array('curso' => 'Mi curso', 'semanal' => 'Semanal', 'mensual' => 'Mensual', 'general' => 'General') as $key => $label): ?>
    <a class="btn btn-sm <?= $scope === $key ? 'btn-primary' : 'btn-outline-primary' ?>"
       href="<?= e(url('/estudiante/ranking?tipo=' . $key)) ?>"><?= e($label) ?></a>
  <?php endforeach; ?>
</div>

<?php if ($position): ?>
  <div class="alert alert-primary d-flex align-items-center gap-2">
    <i class="fa-solid fa-ranking-star fs-4"></i>
    <div>Ocupas el puesto <strong>#<?= (int) $position ?></strong>
      en <?= e($course ? $course['display_name'] : 'tu curso') ?>.</div>
  </div>
<?php endif; ?>

<div class="eb-card">
  <div class="eb-card__header"><h2><i class="fa-solid fa-trophy text-warning"></i> Mejores puntajes</h2></div>
  <div class="eb-card__body">
    <?php if (!$top): ?>
      <p class="text-muted mb-0">Aun no hay puntos registrados en este periodo.</p>
    <?php else: foreach ($top as $item): ?>
      <div class="eb-rank">
        <div class="eb-rank__pos"><?= (int) $item['position'] ?></div>
        <div>
          <div class="fw-bold"><?= e($item['name']) ?></div>
          <?php if (!empty($item['course_name'])): ?>
            <div class="small text-muted"><?= e($item['course_name']) ?></div>
          <?php endif; ?>
        </div>
        <div class="eb-rank__points"><i class="fa-solid fa-coins eb-coin"></i> <?= format_points($item['points']) ?></div>
      </div>
    <?php endforeach; endif; ?>
  </div>
</div>
