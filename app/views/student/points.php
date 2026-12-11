<div class="eb-stat eb-stat--gold mb-3" style="max-width: 320px">
  <div class="eb-stat__icon"><i class="fa-solid fa-coins"></i></div>
  <div><div class="eb-stat__value"><?= format_points($balance) ?></div>
       <div class="eb-stat__label">Puntos disponibles</div></div>
</div>

<div class="eb-card">
  <div class="eb-card__header"><h2>Movimientos</h2></div>
  <div class="eb-card__body p-0">
    <?php if (!$history): ?>
      <p class="text-muted small p-3 mb-0">Todavia no tienes movimientos de puntos.</p>
    <?php else: ?>
      <div class="eb-table-wrap">
      <table class="table mb-0">
        <thead><tr><th>Fecha</th><th>Concepto</th><th class="text-end">Movimiento</th><th class="text-end">Saldo</th></tr></thead>
        <tbody>
        <?php foreach ($history as $row): ?>
          <tr>
            <td class="small text-muted"><?= format_date($row['created_at']) ?></td>
            <td><?= e($row['concept']) ?></td>
            <td class="text-end fw-bold <?= (int) $row['amount'] >= 0 ? 'text-success' : 'text-danger' ?>">
              <?= (int) $row['amount'] >= 0 ? '+' : '' ?><?= format_points($row['amount']) ?>
            </td>
            <td class="text-end text-muted"><?= format_points($row['balance_after']) ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
      </div>
    <?php endif; ?>
  </div>
</div>
