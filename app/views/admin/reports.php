<p class="text-muted small mb-3">
  Cada reporte puede verse en pantalla, descargarse como CSV (compatible con Excel) o abrirse
  en una version imprimible para guardar como PDF desde el navegador.
</p>

<div class="row g-3">
  <?php foreach ($reports as $key => $report): ?>
    <div class="col-sm-6 col-lg-4">
      <div class="eb-card h-100">
        <div class="eb-card__body d-flex flex-column">
          <div class="eb-stat__icon mb-3"><i class="fa-solid fa-chart-column"></i></div>
          <h3 class="h6"><?= e($report['title']) ?></h3>
          <p class="text-muted small flex-grow-1"><?= count($report['headers']) ?> columnas</p>
          <div class="d-flex gap-2">
            <a class="btn btn-sm btn-primary" href="<?= e(url('/admin/reporte/' . $key)) ?>">Ver</a>
            <a class="btn btn-sm btn-outline-success" href="<?= e(url('/admin/reporte/' . $key . '?formato=csv')) ?>">CSV</a>
            <a class="btn btn-sm btn-outline-danger" href="<?= e(url('/admin/reporte/' . $key . '?formato=pdf')) ?>">PDF</a>
          </div>
        </div>
      </div>
    </div>
  <?php endforeach; ?>
</div>
