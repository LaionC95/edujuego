<div class="eb-card mb-3">
  <div class="eb-card__body d-flex justify-content-between align-items-center flex-wrap gap-3">
    <div>
      <h2 class="mb-1"><?= e($student['last_name'] . ' ' . $student['first_name']) ?></h2>
      <div class="text-muted small"><?= e($student['course_name']) ?></div>
    </div>
    <div class="eb-stat eb-stat--gold" style="min-width: 220px">
      <div class="eb-stat__icon"><i class="fa-solid fa-coins"></i></div>
      <div><div class="eb-stat__value"><?= format_points($balance) ?></div>
           <div class="eb-stat__label">Saldo actual</div></div>
    </div>
  </div>
</div>

<div class="eb-card">
  <div class="eb-card__header"><h2>Movimientos</h2>
    <a class="btn btn-sm btn-outline-primary" href="<?= e(url('/docente/puntos')) ?>">Volver</a></div>
  <div class="eb-card__body p-0">
    <div class="eb-table-wrap">
    <table class="table mb-0">
      <thead><tr><th>Fecha</th><th>Concepto</th><th>Origen</th><th class="text-end">Movimiento</th><th class="text-end">Saldo</th></tr></thead>
      <tbody>
      <?php foreach ($history as $row): ?>
        <tr>
          <td class="small text-muted"><?= format_date($row['created_at']) ?></td>
          <td><?= e($row['concept']) ?></td>
          <td class="small text-muted"><?= e(str_replace('_', ' ', $row['source'])) ?></td>
          <td class="text-end fw-bold <?= (int) $row['amount'] >= 0 ? 'text-success' : 'text-danger' ?>">
            <?= (int) $row['amount'] >= 0 ? '+' : '' ?><?= format_points($row['amount']) ?></td>
          <td class="text-end text-muted"><?= format_points($row['balance_after']) ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
    </div>
    <?php if (!$history): ?><p class="text-muted small p-3 mb-0">Sin movimientos.</p><?php endif; ?>
  </div>
</div>
