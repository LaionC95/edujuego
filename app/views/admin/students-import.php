<div class="row g-3">
  <div class="col-lg-5">
    <div class="eb-card">
      <div class="eb-card__header"><h2>Cargar archivo</h2></div>
      <div class="eb-card__body">
        <?php if (!$year): ?>
          <div class="alert alert-warning">Configura primero un anio lectivo vigente.</div>
        <?php else: ?>
          <p class="small text-muted">
            Anio lectivo de destino: <strong><?= e($year['name']) ?></strong>.
            El archivo debe traer las columnas <code>cedula, nombres, apellidos, curso</code>.
            El curso debe escribirse igual que en el sistema (por ejemplo <code>10mo A</code>).
          </p>
          <a class="btn btn-outline-primary btn-sm mb-3" href="<?= e(url('/admin/estudiantes/plantilla')) ?>">
            <i class="fa-solid fa-download"></i> Descargar plantilla CSV</a>

          <form method="post" action="<?= e(url('/admin/estudiantes/importar')) ?>" enctype="multipart/form-data" data-once>
            <?= csrf_field() ?>
            <div class="mb-3">
              <label class="form-label" for="archivo">Archivo CSV</label>
              <input class="form-control" id="archivo" name="archivo" type="file" accept=".csv,text/csv" required>
            </div>
            <button class="btn btn-primary w-100" type="submit">Previsualizar</button>
          </form>

          <div class="alert alert-info small mt-3 mb-0">
            <i class="fa-solid fa-shield-halved"></i>
            Nada se guarda en este paso. Primero revisas el resultado y luego confirmas.
            La importacion se ejecuta dentro de una transaccion: si una fila falla, no se guarda ninguna.
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <div class="col-lg-7">
    <?php if (!$preview): ?>
      <div class="eb-card"><div class="eb-card__body">
        <?php $message = 'Sube un archivo para ver la previsualizacion.'; $icon = 'fa-file-lines';
              require APP_PATH . '/views/partials/empty.php'; ?>
      </div></div>
    <?php else: ?>
      <div class="row g-3 mb-3">
        <div class="col-4"><div class="eb-stat eb-stat--green">
          <div class="eb-stat__icon"><i class="fa-solid fa-check"></i></div>
          <div><div class="eb-stat__value"><?= count($preview['valid']) ?></div>
               <div class="eb-stat__label">Filas validas</div></div></div></div>
        <div class="col-4"><div class="eb-stat">
          <div class="eb-stat__icon"><i class="fa-solid fa-triangle-exclamation"></i></div>
          <div><div class="eb-stat__value"><?= count($preview['errors']) ?></div>
               <div class="eb-stat__label">Filas con error</div></div></div></div>
        <div class="col-4"><div class="eb-stat eb-stat--sky">
          <div class="eb-stat__icon"><i class="fa-solid fa-list"></i></div>
          <div><div class="eb-stat__value"><?= (int) $preview['total'] ?></div>
               <div class="eb-stat__label">Filas leidas</div></div></div></div>
      </div>

      <?php if ($preview['errors']): ?>
        <div class="eb-card mb-3">
          <div class="eb-card__header"><h2>Errores encontrados</h2>
            <a class="btn btn-sm btn-outline-danger" href="<?= e(url('/admin/estudiantes/importar/errores')) ?>">
              Descargar reporte</a></div>
          <div class="eb-card__body p-0" style="max-height: 280px; overflow-y: auto">
            <table class="table table-sm mb-0">
              <thead><tr><th>Fila</th><th>Cedula</th><th>Motivo</th></tr></thead>
              <tbody>
              <?php foreach ($preview['errors'] as $error): ?>
                <tr><td><?= (int) $error['line'] ?></td>
                    <td class="small"><?= e($error['cedula']) ?></td>
                    <td class="small text-danger"><?= e($error['reason']) ?></td></tr>
              <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>
      <?php endif; ?>

      <div class="eb-card">
        <div class="eb-card__header"><h2>Estudiantes a crear</h2></div>
        <div class="eb-card__body p-0" style="max-height: 320px; overflow-y: auto">
          <table class="table table-sm mb-0">
            <thead><tr><th>Cedula</th><th>Nombres</th><th>Apellidos</th><th>Curso</th></tr></thead>
            <tbody>
            <?php foreach ($preview['valid'] as $row): ?>
              <tr><td class="small"><?= e($row['cedula']) ?></td>
                  <td class="small"><?= e($row['first_name']) ?></td>
                  <td class="small"><?= e($row['last_name']) ?></td>
                  <td class="small"><?= e($row['course_name']) ?></td></tr>
            <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <div class="eb-card__body border-top">
          <form method="post" action="<?= e(url('/admin/estudiantes/importar/confirmar')) ?>" data-once
                data-confirm="Se crearan <?= count($preview['valid']) ?> estudiantes. Continuar?">
            <?= csrf_field() ?>
            <button class="btn btn-primary w-100" type="submit" <?= $preview['valid'] ? '' : 'disabled' ?>>
              Confirmar importacion de <?= count($preview['valid']) ?> estudiante(s)
            </button>
          </form>
        </div>
      </div>
    <?php endif; ?>
  </div>
</div>
