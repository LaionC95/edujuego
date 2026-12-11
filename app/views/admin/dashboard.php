<div class="row g-3 mb-3">
  <?php
  $cards = array(
      array('estudiantes activos', $counters['students'], 'fa-user-graduate', ''),
      array('docentes activos', $counters['teachers'], 'fa-chalkboard-user', 'eb-stat--sky'),
      array('niveles publicados', $counters['levels'], 'fa-stairs', 'eb-stat--green'),
      array('intentos resueltos', $counters['attempts'], 'fa-clipboard-check', ''),
      array('preguntas en el banco', $counters['questions'], 'fa-circle-question', 'eb-stat--sky'),
      array('puntos otorgados', $pointsTotals['earned'], 'fa-coins', 'eb-stat--gold'),
      array('puntos canjeados', $pointsTotals['spent'], 'fa-gift', 'eb-stat--gold'),
      array('niveles completados', $levelsDone, 'fa-flag-checkered', 'eb-stat--green'),
  );
  foreach ($cards as $card): ?>
    <div class="col-6 col-lg-3">
      <div class="eb-stat <?= $card[3] ?>">
        <div class="eb-stat__icon"><i class="fa-solid <?= $card[2] ?>"></i></div>
        <div><div class="eb-stat__value"><?= format_points($card[1]) ?></div>
             <div class="eb-stat__label"><?= e(ucfirst($card[0])) ?></div></div>
      </div>
    </div>
  <?php endforeach; ?>
</div>

<?php if ($period): ?>
  <p class="text-muted small">Periodo vigente: <strong><?= e($period['name']) ?></strong>
    (<?= format_date($period['start_date'], false) ?> al <?= format_date($period['end_date'], false) ?>)</p>
<?php else: ?>
  <div class="alert alert-warning">
    No hay un periodo academico vigente. Configuralo en <a href="<?= e(url('/admin/anios')) ?>">Anios y periodos</a>.
  </div>
<?php endif; ?>

<div class="row g-3">
  <div class="col-lg-8">
    <div class="eb-card mb-3">
      <div class="eb-card__header"><h2>Actividad de los ultimos 14 dias</h2></div>
      <div class="eb-card__body"><canvas id="chartActivity" height="110"></canvas></div>
    </div>
    <div class="eb-card mb-3">
      <div class="eb-card__header"><h2>Promedio por materia</h2></div>
      <div class="eb-card__body"><canvas id="chartSubjects" height="130"></canvas></div>
    </div>
    <div class="eb-card">
      <div class="eb-card__header"><h2>Participacion por curso</h2></div>
      <div class="eb-card__body p-0">
        <div class="eb-table-wrap">
        <table class="table mb-0">
          <thead><tr><th>Curso</th><th>Estudiantes</th><th>Participaron</th><th>Cobertura</th></tr></thead>
          <tbody>
          <?php foreach ($participation as $row):
            $total = (int) $row['total_students'];
            $active = (int) $row['active_students'];
            $percent = $total > 0 ? round($active * 100 / $total) : 0; ?>
            <tr>
              <td class="fw-bold"><?= e($row['course_name']) ?></td>
              <td><?= $total ?></td>
              <td><?= $active ?></td>
              <td style="min-width:160px">
                <div class="eb-progress"><span style="width: <?= $percent ?>%"></span></div>
                <div class="small text-muted mt-1"><?= $percent ?>%</div>
              </td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
        </div>
      </div>
    </div>
  </div>

  <div class="col-lg-4">
    <div class="eb-card mb-3">
      <div class="eb-card__header"><h2>Preguntas mas dificiles</h2></div>
      <div class="eb-card__body">
        <?php foreach ($hardest as $row): ?>
          <div class="border-bottom pb-2 mb-2 small">
            <div><?= e(mb_substr($row['statement'], 0, 90)) ?></div>
            <div class="text-muted"><?= e($row['subject_name']) ?> &middot;
              <span class="text-danger fw-bold"><?= (float) $row['success_rate'] ?>% de acierto</span></div>
          </div>
        <?php endforeach; ?>
        <?php if (!$hardest): ?><p class="text-muted small mb-0">Sin datos suficientes.</p><?php endif; ?>
      </div>
    </div>

    <div class="eb-card">
      <div class="eb-card__header"><h2>Actividad reciente</h2>
        <a class="btn btn-sm btn-outline-primary" href="<?= e(url('/admin/auditoria')) ?>">Auditoria</a></div>
      <div class="eb-card__body">
        <?php foreach ($recent as $row): ?>
          <div class="border-bottom pb-2 mb-2 small">
            <div><strong><?= e($row['user_name'] ?: 'Sistema') ?></strong>
              <?= e(str_replace('_', ' ', $row['action'])) ?> en <?= e($row['module']) ?></div>
            <div class="text-muted"><?= format_date($row['created_at']) ?></div>
          </div>
        <?php endforeach; ?>
        <?php if (!$recent): ?><p class="text-muted small mb-0">Sin actividad registrada.</p><?php endif; ?>
      </div>
    </div>
  </div>
</div>

<script src="<?= e(asset('assets/vendor/chartjs/chart.umd.js')) ?>"></script>
<script>
(function () {
  if (typeof Chart === 'undefined') { return; }
  var activity = document.getElementById('chartActivity');
  if (activity) {
    new Chart(activity, {
      type: 'line',
      data: {
        labels: <?= json_encode(array_column($attemptsPerDay, 'day')) ?>,
        datasets: [{
          label: 'Intentos',
          data: <?= json_encode(array_map('intval', array_column($attemptsPerDay, 'total'))) ?>,
          borderColor: '#0B5ED7', backgroundColor: 'rgba(79,195,247,.25)', fill: true, tension: .35
        }]
      },
      options: { plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true } } }
    });
  }
  var subjects = document.getElementById('chartSubjects');
  if (subjects) {
    new Chart(subjects, {
      type: 'bar',
      data: {
        labels: <?= json_encode(array_column($subjectAverages, 'subject_name'), JSON_UNESCAPED_UNICODE) ?>,
        datasets: [{
          label: 'Promedio',
          data: <?= json_encode(array_map('floatval', array_column($subjectAverages, 'average'))) ?>,
          backgroundColor: '#4FC3F7', borderRadius: 8
        }]
      },
      options: { plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true } } }
    });
  }
})();
</script>
