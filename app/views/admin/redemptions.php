<div class="eb-card mb-3">
  <div class="eb-card__body">
    <form class="row g-2 align-items-end" method="get">
      <div class="col-md-5">
        <label class="form-label" for="q">Estudiante o recompensa</label>
        <input class="form-control" id="q" name="q" value="<?= e($filters['search']) ?>">
      </div>
      <div class="col-md-4">
        <label class="form-label" for="estado">Estado</label>
        <select class="form-select" id="estado" name="estado">
          <option value="">Todos</option>
          <?php foreach (array('pendiente', 'aprobado', 'entregado', 'cancelado') as $state): ?>
            <option value="<?= $state ?>" <?= $filters['status'] === $state ? 'selected' : '' ?>>
              <?= e(ucfirst($state)) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-3 d-grid"><button class="btn btn-primary" type="submit">Filtrar</button></div>
    </form>
  </div>
</div>

<div class="eb-card">
  <div class="eb-card__body p-0">
    <?php if (!$paginator->items): ?>
      <div class="p-3"><?php $message = 'No hay canjes con estos filtros.'; require APP_PATH . '/views/partials/empty.php'; ?></div>
    <?php else: ?>
      <div class="eb-table-wrap">
      <table class="table mb-0">
        <thead><tr><th>Fecha</th><th>Estudiante</th><th>Curso</th><th>Recompensa</th><th>Puntos</th><th>Estado</th><th>Accion</th></tr></thead>
        <tbody>
        <?php foreach ($paginator->items as $row): ?>
          <tr>
            <td class="small text-muted"><?= format_date($row['requested_at']) ?></td>
            <td class="fw-bold"><?= e($row['last_name'] . ' ' . $row['first_name']) ?></td>
            <td class="small text-muted"><?= e($row['course_name']) ?></td>
            <td><?= e($row['reward_name']) ?></td>
            <td><?= format_points($row['price_points']) ?></td>
            <td><?= status_badge($row['status']) ?></td>
            <td>
              <?php if (in_array($row['status'], array('pendiente', 'aprobado'), true)): ?>
                <form class="d-flex gap-1" method="post"
                      action="<?= e(url('/admin/canje/' . (int) $row['id'])) ?>">
                  <?= csrf_field() ?>
                  <select class="form-select form-select-sm" name="status" style="max-width:140px">
                    <option value="aprobado">Aprobar</option>
                    <option value="entregado">Entregar</option>
                    <option value="cancelado">Cancelar y devolver</option>
                  </select>
                  <button class="btn btn-sm btn-primary" type="submit">Aplicar</button>
                </form>
              <?php else: ?>
                <span class="text-muted small">-</span>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
      </div>
      <div class="p-3"><?php require APP_PATH . '/views/partials/pagination.php'; ?></div>
    <?php endif; ?>
  </div>
</div>

<p class="text-muted small mt-2">
  Cancelar un canje devuelve los puntos al estudiante y repone el stock, todo dentro de una sola transaccion.
</p>
