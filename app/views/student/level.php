<div class="row g-3">
  <div class="col-lg-7">
    <div class="eb-card">
      <div class="eb-card__body">
        <h2 class="mb-1"><?= e($level['name']) ?></h2>
        <div class="text-muted small mb-3"><?= e($level['subject_name']) ?> &middot; <?= e($level['card_name']) ?></div>

        <?php if ($level['description']): ?><p><?= e($level['description']) ?></p><?php endif; ?>

        <?php if ((int) $level['is_tutorial'] === 1 && $level['intro_content']): ?>
          <div class="alert alert-info">
            <strong>Como funciona</strong>
            <p class="mb-0 mt-1"><?= nl2br(e($level['intro_content'])) ?></p>
          </div>
        <?php endif; ?>

        <div class="alert alert-primary">
          <i class="fa-solid fa-circle-info"></i>
          Este nivel tiene <strong><?= (int) $level['question_count'] ?> preguntas</strong>
          y dispones de <strong><?= (int) round($level['time_limit_seconds'] / 60) ?> minutos</strong>.
          Cuando el tiempo termine, el nivel se cierra automaticamente y las preguntas sin responder valen cero.
        </div>

        <?php if (!$unlocked): ?>
          <div class="alert alert-warning mb-0"><i class="fa-solid fa-lock"></i> <?= e($lockReason) ?></div>
        <?php elseif ($attemptsLeft !== null && $attemptsLeft <= 0 && !$inProgress): ?>
          <div class="alert alert-secondary mb-0">Ya utilizaste todos los intentos permitidos en este nivel.</div>
        <?php elseif ($poolSize < 1): ?>
          <div class="alert alert-warning mb-0">Este nivel aun no tiene preguntas disponibles.</div>
        <?php else: ?>
          <form method="post" action="<?= e(url('/estudiante/nivel/' . (int) $level['id'] . '/iniciar')) ?>" data-once>
            <?= csrf_field() ?>
            <button class="btn btn-primary btn-lg w-100" type="submit">
              <i class="fa-solid fa-play"></i>
              <?= $inProgress ? 'Continuar intento en curso' : 'Comenzar nivel' ?>
            </button>
          </form>
          <?php if ($inProgress): ?>
            <p class="small text-muted mt-2 mb-0">
              Tienes un intento abierto. El tiempo sigue corriendo desde que lo iniciaste.
            </p>
          <?php endif; ?>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <div class="col-lg-5">
    <div class="eb-card mb-3">
      <div class="eb-card__header"><h2>Tu resultado</h2></div>
      <div class="eb-card__body text-center">
        <?php if ($result): ?>
          <div class="eb-result__score"><?= format_score($result['score']) ?></div>
          <div class="text-muted">sobre <?= format_score($result['max_score']) ?></div>
          <div class="mt-2"><i class="fa-solid fa-coins eb-coin"></i>
            <strong><?= format_points($result['points_earned']) ?></strong> puntos</div>
        <?php else: ?>
          <p class="text-muted mb-0">Aun no has completado este nivel.</p>
        <?php endif; ?>
      </div>
    </div>

    <?php if ($history): ?>
      <div class="eb-card">
        <div class="eb-card__header"><h2>Tus intentos</h2></div>
        <div class="eb-card__body p-0">
          <table class="table table-sm mb-0">
            <thead><tr><th>#</th><th>Calificacion</th><th>Puntos</th><th>Estado</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($history as $attempt): ?>
              <tr>
                <td><?= (int) $attempt['attempt_number'] ?></td>
                <td class="fw-bold"><?= format_score($attempt['score']) ?></td>
                <td><?= format_points($attempt['points_earned']) ?></td>
                <td><?= status_badge($attempt['status']) ?></td>
                <td class="text-end">
                  <a class="btn btn-sm btn-outline-primary"
                     href="<?= e(url('/estudiante/resultado/' . (int) $attempt['id'])) ?>">Ver</a>
                </td>
              </tr>
            <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    <?php endif; ?>
  </div>
</div>
