<div class="eb-card mb-3">
  <div class="eb-card__body">
    <form class="row g-2 align-items-end" method="get">
      <div class="col-md-3">
        <label class="form-label" for="modulo">Modulo</label>
        <select class="form-select" id="modulo" name="modulo">
          <option value="">Todos</option>
          <?php foreach ($modules as $module): ?>
            <option value="<?= e($module) ?>" <?= $filters['module'] === $module ? 'selected' : '' ?>>
              <?= e(ucfirst($module)) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-3">
        <label class="form-label" for="accion">Accion</label>
        <input class="form-control" id="accion" name="accion" value="<?= e($filters['action']) ?>">
      </div>
      <div class="col-md-2">
        <label class="form-label" for="desde">Desde</label>
        <input class="form-control" id="desde" name="desde" type="date" value="<?= e($filters['date_from']) ?>">
      </div>
      <div class="col-md-2">
        <label class="form-label" for="hasta">Hasta</label>
        <input class="form-control" id="hasta" name="hasta" type="date" value="<?= e($filters['date_to']) ?>">
      </div>
      <div class="col-md-2 d-grid"><button class="btn btn-primary" type="submit">Filtrar</button></div>
    </form>
  </div>
</div>

<div class="eb-card">
  <div class="eb-card__body p-0">
    <?php if (!$paginator->items): ?>
      <div class="p-3"><?php $message = 'No hay registros de auditoria con estos filtros.'; require APP_PATH . '/views/partials/empty.php'; ?></div>
    <?php else: ?>
      <div class="eb-table-wrap">
      <table class="table mb-0">
        <thead><tr><th>Fecha</th><th>Usuario</th><th>Rol</th><th>Accion</th><th>Modulo</th><th>Descripcion</th><th>IP</th></tr></thead>
        <tbody>
        <?php foreach ($paginator->items as $row): ?>
          <tr>
            <td class="small text-muted text-nowrap"><?= format_date($row['created_at']) ?></td>
            <td class="small"><?= e($row['user_name'] ?: 'Sistema') ?></td>
            <td class="small text-muted"><?= e($row['role_code']) ?></td>
            <td><span class="badge bg-primary-soft text-primary"><?= e(str_replace('_', ' ', $row['action'])) ?></span></td>
            <td class="small"><?= e($row['module']) ?></td>
            <td class="small"><?= e($row['description']) ?></td>
            <td class="small text-muted"><?= e($row['ip_address']) ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
      </div>
      <div class="p-3"><?php require APP_PATH . '/views/partials/pagination.php'; ?></div>
    <?php endif; ?>
  </div>
</div>
