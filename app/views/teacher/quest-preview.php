<?php
/** Vista previa: la mision tal y como la vera el estudiante en el mundo. */
$percent = null;
if ($quest['min_score'] !== null && (float) $quest['level_max_score'] > 0) {
    $percent = round(((float) $quest['min_score'] * 100) / (float) $quest['level_max_score']);
}
?>
<div style="min-height:100vh;background:linear-gradient(160deg,#0B5ED7 0%,#1976D2 45%,#4FC3F7 100%);padding:30px 16px;">
  <div style="max-width:560px;margin:0 auto;">

    <p class="text-white text-center small mb-3" style="opacity:.85">
      <i class="fa-solid fa-eye"></i> Vista previa &mdash; así verá el estudiante esta misión
    </p>

    <?php if ($errors): ?>
      <div class="alert alert-warning">
        <strong>Esta misión aún no se puede publicar:</strong>
        <ul class="mb-0 mt-1 ps-3">
          <?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?>
        </ul>
      </div>
    <?php endif; ?>

    <!-- Diálogo del personaje -->
    <?php if ($npc): ?>
      <div class="bg-white" style="border-radius:22px;padding:18px;margin-bottom:14px;box-shadow:0 20px 44px rgba(4,40,90,.3)">
        <div class="d-flex align-items-center gap-3 mb-2">
          <div style="width:46px;height:46px;border-radius:14px;background:#F2F7FE;display:grid;place-items:center;font-size:22px">🧑‍🏫</div>
          <div>
            <strong style="font-family:'Baloo 2',sans-serif;font-size:17px"><?= e($npc['name']) ?></strong>
            <div class="small text-muted"><?= e($npc['role_label']) ?></div>
          </div>
        </div>
        <p class="mb-0" style="font-size:15.5px">
          <?= e($quest['summary'] ?: $npc['greeting']) ?>
        </p>
      </div>
    <?php endif; ?>

    <!-- Ficha de la misión -->
    <div class="bg-white" style="border-radius:22px;overflow:hidden;box-shadow:0 20px 44px rgba(4,40,90,.3)">
      <div class="d-flex align-items-center gap-3" style="padding:16px 18px;border-bottom:1px solid #E3ECF7">
        <div style="width:46px;height:46px;border-radius:14px;background:#F2F7FE;display:grid;place-items:center;font-size:22px">🎯</div>
        <div>
          <strong style="font-family:'Baloo 2',sans-serif;font-size:18px"><?= e($quest['title']) ?></strong>
          <div class="small text-muted">Misión</div>
        </div>
      </div>

      <div style="padding:18px">
        <?php if ($quest['description']): ?>
          <p style="font-size:15px;line-height:1.5"><?= nl2br(e($quest['description'])) ?></p>
        <?php endif; ?>

        <div class="d-flex flex-wrap gap-2">
          <span class="eb-chip"><i class="fa-solid fa-signal"></i> <?= e(ucfirst($quest['difficulty'])) ?></span>
          <?php if ($quest['question_count']): ?>
            <span class="eb-chip"><i class="fa-regular fa-circle-question"></i>
              <?= (int) $quest['question_count'] ?> preguntas</span>
          <?php endif; ?>
          <?php if ($quest['subject_name']): ?>
            <span class="eb-chip"><i class="fa-solid fa-book"></i> <?= e($quest['subject_name']) ?></span>
          <?php endif; ?>
        </div>

        <h3 style="font-size:12px;text-transform:uppercase;letter-spacing:.06em;color:#64748B;margin:18px 0 8px">
          Recompensa
        </h3>
        <div class="d-flex flex-wrap gap-2">
          <span class="eb-chip"><i class="fa-solid fa-star"></i> XP según tus aciertos</span>
          <span class="eb-chip"><i class="fa-solid fa-coins"></i> EduCoins según tus aciertos</span>
          <?php if ((int) $quest['bonus_points'] > 0): ?>
            <span class="eb-chip"><i class="fa-solid fa-gift"></i>
              +<?= (int) $quest['bonus_points'] ?> de bono</span>
          <?php endif; ?>
          <?php if ($badge): ?>
            <span class="eb-chip"><i class="fa-solid <?= e($badge['icon'] ?: 'fa-award') ?>"></i>
              <?= e($badge['name']) ?></span>
          <?php endif; ?>
        </div>

        <?php if ($percent !== null): ?>
          <div class="alert alert-light border small mt-3 mb-0">
            <i class="fa-solid fa-flag-checkered"></i>
            Para darla por superada hace falta al menos <strong><?= $percent ?>%</strong>
            (<?= format_score($quest['min_score']) ?> de <?= format_score($quest['level_max_score']) ?>).
          </div>
        <?php endif; ?>

        <button class="btn btn-primary btn-lg w-100 mt-3" type="button" disabled>
          Aceptar misión
        </button>
        <p class="text-center text-muted small mt-2 mb-0">
          El botón está desactivado: esto es solo una vista previa.
        </p>
      </div>
    </div>

    <div class="text-center mt-3">
      <button class="btn btn-light" type="button" onclick="window.close()">Cerrar</button>
    </div>
  </div>
</div>
