<div class="row g-3 mb-3">
  <div class="col-6 col-lg-3">
    <div class="eb-stat"><div class="eb-stat__icon"><i class="fa-solid fa-diagram-project"></i></div>
      <div><div class="eb-stat__value"><?= (int) $counters['assignments'] ?></div>
           <div class="eb-stat__label">Asignaciones</div></div></div>
  </div>
  <div class="col-6 col-lg-3">
    <div class="eb-stat eb-stat--sky"><div class="eb-stat__icon"><i class="fa-solid fa-stairs"></i></div>
      <div><div class="eb-stat__value"><?= (int) $counters['levels'] ?></div>
           <div class="eb-stat__label">Niveles creados</div></div></div>
  </div>
  <div class="col-6 col-lg-3">
    <div class="eb-stat eb-stat--green"><div class="eb-stat__icon"><i class="fa-solid fa-clipboard-check"></i></div>
      <div><div class="eb-stat__value"><?= (int) $counters['attempts'] ?></div>
           <div class="eb-stat__label">Intentos resueltos</div></div></div>
  </div>
  <div class="col-6 col-lg-3">
    <div class="eb-stat eb-stat--gold"><div class="eb-stat__icon"><i class="fa-solid fa-chart-simple"></i></div>
      <div><div class="eb-stat__value"><?= $counters['average_score'] !== null ? format_score($counters['average_score']) : '-' ?></div>
           <div class="eb-stat__label">Promedio de mis niveles</div></div></div>
  </div>
</div>

<div class="row g-3">
  <div class="col-lg-7">
    <div class="eb-card mb-3">
      <div class="eb-card__header"><h2>Mi distributivo</h2>
        <a class="btn btn-sm btn-outline-primary" href="<?= e(url('/docente/cartillas')) ?>">Gestionar cartillas</a></div>
      <div class="eb-card__body p-0">
        <?php if (!$assignments): ?>
          <p class="text-muted small p-3 mb-0">El administrador aun no te ha asignado cursos ni materias.</p>
        <?php else: ?>
          <div class="eb-table-wrap">
          <table class="table mb-0">
            <thead><tr><th>Curso</th><th>Materia</th><th>Periodo</th></tr></thead>
            <tbody>
            <?php foreach ($assignments as $row): ?>
              <tr><td class="fw-bold"><?= e($row['course_name']) ?></td>
                  <td><?= e($row['subject_name']) ?></td>
                  <td class="text-muted small"><?= e($row['period_name']) ?></td></tr>
            <?php endforeach; ?>
            </tbody>
          </table>
          </div>
        <?php endif; ?>
      </div>
    </div>

    <div class="eb-card">
      <div class="eb-card__header"><h2>Promedio por curso</h2></div>
      <div class="eb-card__body"><canvas id="chartCourses" height="150"></canvas></div>
    </div>
  </div>

  <div class="col-lg-5">
    <div class="eb-card mb-3">
      <div class="eb-card__header"><h2>Preguntas mas falladas</h2></div>
      <div class="eb-card__body">
        <?php if (!$hardest): ?>
          <p class="text-muted small mb-0">Aun no hay suficientes respuestas para analizar.</p>
        <?php else: foreach ($hardest as $row): ?>
          <div class="border-bottom pb-2 mb-2">
            <div class="small"><?= e(mb_substr($row['statement'], 0, 110)) ?></div>
            <div class="small text-muted"><?= e($row['subject_name']) ?> &middot;
              <?= (int) $row['times_answered'] ?> respuestas &middot;
              <span class="text-danger fw-bold"><?= (float) $row['success_rate'] ?>% de acierto</span></div>
          </div>
        <?php endforeach; endif; ?>
      </div>
    </div>

    <div class="eb-card">
      <div class="eb-card__header"><h2>Top de estudiantes</h2></div>
      <div class="eb-card__body">
        <?php if (!$ranking): ?>
          <p class="text-muted small mb-0">Sin puntos registrados todavia.</p>
        <?php else: foreach ($ranking as $item): ?>
          <div class="eb-rank">
            <div class="eb-rank__pos"><?= (int) $item['position'] ?></div>
            <div><?= e($item['name']) ?></div>
            <div class="eb-rank__points"><?= format_points($item['points']) ?></div>
          </div>
        <?php endforeach; endif; ?>
      </div>
    </div>
  </div>
</div>

<script src="<?= e(asset('assets/vendor/chartjs/chart.umd.js')) ?>"></script>
<script>
(function () {
  var canvas = document.getElementById('chartCourses');
  if (!canvas || typeof Chart === 'undefined') { return; }
  new Chart(canvas, {
    type: 'bar',
    data: {
      labels: <?= json_encode(array_column($courseAverages, 'course_name'), JSON_UNESCAPED_UNICODE) ?>,
      datasets: [{
        label: 'Promedio',
        data: <?= json_encode(array_map('floatval', array_column($courseAverages, 'average'))) ?>,
        backgroundColor: '#4FC3F7',
        borderRadius: 8
      }]
    },
    options: { plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true } } }
  });
})();
</script>
