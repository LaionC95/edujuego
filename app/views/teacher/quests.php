<?php
$labels = array(
    'borrador'    => array('Borrador',    'bg-secondary-soft text-muted',   'fa-pen'),
    'publicada'   => array('Publicada',   'bg-success-soft text-success',   'fa-circle-check'),
    'programada'  => array('Programada',  'bg-info-soft text-info',         'fa-calendar'),
    'caducada'    => array('Caducada',    'bg-warning-soft text-warning',   'fa-hourglass-end'),
    'desactivada' => array('Desactivada', 'bg-danger-soft text-danger',     'fa-circle-xmark'),
);
?>

<div class="alert alert-primary d-flex align-items-center gap-3 flex-wrap">
  <i class="fa-solid fa-earth-americas fs-4"></i>
  <div class="flex-grow-1">
    Una misión convierte una de tus evaluaciones en un desafío dentro de EduJuego World.
    <strong>No duplica las preguntas</strong>: apunta al nivel que ya creaste, y la nota
    la sigue calculando el sistema de siempre.
  </div>
</div>

<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
  <p class="text-muted small mb-0">
    Solo puedes crear misiones sobre evaluaciones de tu distributivo.
  </p>
  <a class="btn btn-primary" href="<?= e(url('/docente/misiones/nueva')) ?>">
    <i class="fa-solid fa-plus"></i> Crear misión
  </a>
</div>

<?php if (!$quests): ?>
  <div class="eb-card"><div class="eb-card__body">
    <?php $message = 'Todavía no has creado ninguna misión.';
          $hint = 'Toma una evaluación publicada y conviértela en un desafío del mundo 3D.';
          $icon = 'fa-flag';
          require APP_PATH . '/views/partials/empty.php'; ?>
  </div></div>
<?php else: ?>
  <div class="eb-card">
    <div class="eb-card__body p-0">
      <div class="eb-table-wrap">
      <table class="table table-hover mb-0">
        <thead><tr>
          <th>Misión</th><th>Evaluación</th><th>Curso</th><th>Personaje</th>
          <th>Estado</th><th>Bono</th><th>Estudiantes</th><th></th>
        </tr></thead>
        <tbody>
        <?php foreach ($quests as $quest):
          $state = $quest['display_status'];
          $label = isset($labels[$state]) ? $labels[$state] : $labels['borrador']; ?>
          <tr>
            <td>
              <strong><?= e($quest['title']) ?></strong>
              <?php if ($quest['requires_title']): ?>
                <div class="small text-muted">
                  <i class="fa-solid fa-link"></i> Requiere: <?= e($quest['requires_title']) ?>
                </div>
              <?php endif; ?>
              <?php if ($quest['badge_name']): ?>
                <div class="small text-muted">
                  <i class="fa-solid fa-award"></i> <?= e($quest['badge_name']) ?>
                </div>
              <?php endif; ?>
            </td>
            <td>
              <?= e($quest['level_name']) ?>
              <div class="small text-muted">
                <?= (int) $quest['question_count'] ?> preguntas ·
                <?= e($quest['subject_name']) ?>
              </div>
              <?php if (!in_array($quest['level_status'], array('activo', 'publicado'), true)): ?>
                <span class="badge bg-warning-soft text-warning">Evaluación sin publicar</span>
              <?php endif; ?>
            </td>
            <td class="small text-muted"><?= e($quest['course_name']) ?></td>
            <td class="small">
              <?= e($quest['npc_name']) ?>
              <div class="text-muted"><?= e($quest['npc_zone']) ?></div>
            </td>
            <td>
              <span class="badge <?= $label[1] ?>">
                <i class="fa-solid <?= $label[2] ?>"></i> <?= $label[0] ?>
              </span>
              <?php if ($state === 'programada'): ?>
                <div class="small text-muted"><?= format_date($quest['starts_at']) ?></div>
              <?php elseif ($state === 'caducada'): ?>
                <div class="small text-muted">Terminó <?= format_date($quest['ends_at']) ?></div>
              <?php endif; ?>
            </td>
            <td>
              <?php if ((int) $quest['bonus_points'] > 0): ?>
                <i class="fa-solid fa-coins eb-coin"></i> <?= (int) $quest['bonus_points'] ?>
              <?php else: ?>
                <span class="text-muted">—</span>
              <?php endif; ?>
            </td>
            <td class="small">
              <?= (int) $quest['completed'] ?> / <?= (int) $quest['taken'] ?>
              <div class="text-muted">completada / aceptada</div>
            </td>
            <td class="text-end text-nowrap">
              <a class="btn btn-sm btn-outline-secondary" target="_blank"
                 href="<?= e(url('/docente/mision/' . (int) $quest['id'] . '/vista-previa')) ?>"
                 title="Vista previa"><i class="fa-solid fa-eye"></i></a>
              <a class="btn btn-sm btn-outline-primary"
                 href="<?= e(url('/docente/mision/' . (int) $quest['id'])) ?>">Editar</a>

              <?php if ($quest['status'] === 'activo'): ?>
                <form class="d-inline" method="post"
                      action="<?= e(url('/docente/mision/' . (int) $quest['id'] . '/desactivar')) ?>"
                      data-confirm="La misión dejará de aparecer en el mundo. El progreso de los estudiantes se conserva. ¿Continuar?">
                  <?= csrf_field() ?>
                  <button class="btn btn-sm btn-outline-danger" type="submit">Desactivar</button>
                </form>
              <?php else: ?>
                <form class="d-inline" method="post"
                      action="<?= e(url('/docente/mision/' . (int) $quest['id'] . '/publicar')) ?>">
                  <?= csrf_field() ?>
                  <button class="btn btn-sm btn-outline-success" type="submit">Publicar</button>
                </form>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
      </div>
    </div>
  </div>
<?php endif; ?>
