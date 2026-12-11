<div class="d-flex justify-content-between align-items-end flex-wrap gap-2 mb-3 no-print">
  <form class="d-flex gap-2" method="get">
    <select class="form-select" name="curso">
      <option value="0">Todos los cursos</option>
      <?php foreach ($courses as $course): ?>
        <option value="<?= (int) $course['id'] ?>"
          <?= (int) (isset($_GET['curso']) ? $_GET['curso'] : 0) === (int) $course['id'] ? 'selected' : '' ?>>
          <?= e($course['display_name']) ?></option>
      <?php endforeach; ?>
    </select>
    <button class="btn btn-outline-primary" type="submit">Filtrar</button>
  </form>
  <div class="d-flex gap-2">
    <a class="btn btn-outline-secondary" href="<?= e(url('/admin/reportes')) ?>">Volver</a>
    <a class="btn btn-outline-success"
       href="<?= e(url('/admin/reporte/' . $reportKey . '?formato=csv&' . http_build_query($_GET))) ?>">
      <i class="fa-solid fa-file-csv"></i> CSV</a>
    <a class="btn btn-outline-danger"
       href="<?= e(url('/admin/reporte/' . $reportKey . '?formato=pdf&' . http_build_query($_GET))) ?>">
      <i class="fa-solid fa-file-pdf"></i> PDF</a>
  </div>
</div>

<div class="eb-card">
  <div class="eb-card__body p-0">
    <?php if (!$rows): ?>
      <div class="p-3"><?php $message = 'Este reporte no arrojo resultados.'; require APP_PATH . '/views/partials/empty.php'; ?></div>
    <?php else: ?>
      <div class="eb-table-wrap">
      <table class="table table-hover mb-0">
        <thead><tr><?php foreach ($definition['headers'] as $header): ?>
          <th><?= e($header) ?></th><?php endforeach; ?></tr></thead>
        <tbody>
        <?php foreach ($rows as $row): ?>
          <tr><?php foreach ($definition['columns'] as $column): ?>
            <td><?= e(isset($row[$column]) ? $row[$column] : '') ?></td>
          <?php endforeach; ?></tr>
        <?php endforeach; ?>
        </tbody>
      </table>
      </div>
      <div class="p-3 text-muted small"><?= count($rows) ?> registro(s).</div>
    <?php endif; ?>
  </div>
</div>
