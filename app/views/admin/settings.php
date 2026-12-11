<?php
$map = array();
foreach ($settings as $group => $items) {
    foreach ($items as $item) { $map[$item['setting_key']] = $item['setting_value']; }
}
$value = function ($key, $default = '') use ($map) {
    return isset($map[$key]) ? $map[$key] : $default;
};
$checked = function ($key, $default = '1') use ($map) {
    $current = isset($map[$key]) ? $map[$key] : $default;
    return $current === '1' ? 'checked' : '';
};
?>
<form method="post" action="<?= e(url('/admin/configuracion')) ?>" enctype="multipart/form-data">
  <?= csrf_field() ?>
  <div class="row g-3">
    <div class="col-lg-6">
      <div class="eb-card mb-3">
        <div class="eb-card__header"><h2>Identidad institucional</h2></div>
        <div class="eb-card__body">
          <div class="mb-3"><label class="form-label" for="institution_name">Nombre de la institucion</label>
            <input class="form-control" id="institution_name" name="institution_name"
                   value="<?= e($value('institution_name')) ?>" maxlength="150"></div>
          <div class="mb-3"><label class="form-label" for="system_name">Nombre del sistema</label>
            <input class="form-control" id="system_name" name="system_name"
                   value="<?= e($value('system_name', 'EduJuego')) ?>" maxlength="60"></div>
          <div class="row g-2">
            <div class="col-6 mb-3"><label class="form-label" for="color_primary">Color principal</label>
              <input class="form-control form-control-color w-100" id="color_primary" name="color_primary"
                     type="color" value="<?= e($value('color_primary', '#0B5ED7')) ?>"></div>
            <div class="col-6 mb-3"><label class="form-label" for="color_secondary">Color secundario</label>
              <input class="form-control form-control-color w-100" id="color_secondary" name="color_secondary"
                     type="color" value="<?= e($value('color_secondary', '#4FC3F7')) ?>"></div>
          </div>
          <div class="row g-2">
            <div class="col-6"><label class="form-label" for="logo">Logo</label>
              <input class="form-control" id="logo" name="logo" type="file" accept="image/*">
              <?php if ($value('logo_path')): ?>
                <img class="mt-2" style="height:60px" src="<?= e(media_url($value('logo_path'))) ?>" alt="Logo">
              <?php endif; ?></div>
            <div class="col-6"><label class="form-label" for="favicon">Favicon</label>
              <input class="form-control" id="favicon" name="favicon" type="file" accept="image/*">
              <?php if ($value('favicon_path')): ?>
                <img class="mt-2" style="height:32px" src="<?= e(media_url($value('favicon_path'))) ?>" alt="Favicon">
              <?php endif; ?></div>
          </div>
        </div>
      </div>

      <div class="eb-card">
        <div class="eb-card__header"><h2>Gamificacion</h2></div>
        <div class="eb-card__body">
          <div class="form-check mb-2">
            <input class="form-check-input" id="ranking_enabled" name="ranking_enabled" type="checkbox" value="1"
                   <?= $checked('ranking_enabled') ?>>
            <label class="form-check-label" for="ranking_enabled">Mostrar rankings a los estudiantes</label>
          </div>
          <div class="mb-3"><label class="form-label" for="ranking_display_mode">Nombre visible en el ranking</label>
            <select class="form-select" id="ranking_display_mode" name="ranking_display_mode">
              <?php foreach (array('nombre_inicial' => 'Nombre e inicial del apellido (recomendado)',
                                   'alias' => 'Alias elegido por el estudiante',
                                   'nombre_completo' => 'Nombre completo') as $key => $label): ?>
                <option value="<?= $key ?>" <?= $value('ranking_display_mode', 'nombre_inicial') === $key ? 'selected' : '' ?>>
                  <?= e($label) ?></option>
              <?php endforeach; ?>
            </select>
            <div class="form-text">Los estudiantes son menores de edad: evita exponer nombres completos.</div>
          </div>
          <div class="mb-3"><label class="form-label" for="ranking_top_size">Tamano del top</label>
            <input class="form-control" id="ranking_top_size" name="ranking_top_size" type="number"
                   min="3" max="50" value="<?= (int) $value('ranking_top_size', 5) ?>"></div>
          <div class="form-check mb-2">
            <input class="form-check-input" id="store_enabled" name="store_enabled" type="checkbox" value="1"
                   <?= $checked('store_enabled') ?>>
            <label class="form-check-label" for="store_enabled">Tienda abierta</label>
          </div>
          <div class="form-check">
            <input class="form-check-input" id="store_requires_approval" name="store_requires_approval"
                   type="checkbox" value="1" <?= $checked('store_requires_approval') ?>>
            <label class="form-check-label" for="store_requires_approval">Los canjes requieren aprobacion</label>
          </div>
        </div>
      </div>
    </div>

    <div class="col-lg-6">
      <div class="eb-card mb-3">
        <div class="eb-card__header"><h2>Seguridad y sesiones</h2></div>
        <div class="eb-card__body">
          <div class="row g-2">
            <div class="col-6 mb-3"><label class="form-label" for="session_lifetime_minutes">Inactividad permitida (min)</label>
              <input class="form-control" id="session_lifetime_minutes" name="session_lifetime_minutes"
                     type="number" min="5" max="480" value="<?= (int) $value('session_lifetime_minutes', 45) ?>"></div>
            <div class="col-6 mb-3"><label class="form-label" for="max_login_attempts">Intentos de acceso</label>
              <input class="form-control" id="max_login_attempts" name="max_login_attempts"
                     type="number" min="3" max="20" value="<?= (int) $value('max_login_attempts', 5) ?>"></div>
            <div class="col-6 mb-3"><label class="form-label" for="lockout_minutes">Bloqueo tras fallos (min)</label>
              <input class="form-control" id="lockout_minutes" name="lockout_minutes"
                     type="number" min="1" max="1440" value="<?= (int) $value('lockout_minutes', 15) ?>"></div>
            <div class="col-6 mb-3"><label class="form-label" for="max_upload_mb">Tamano maximo de archivo (MB)</label>
              <input class="form-control" id="max_upload_mb" name="max_upload_mb"
                     type="number" min="1" max="20" value="<?= (int) $value('max_upload_mb', 3) ?>"></div>
          </div>
          <div class="mb-3"><label class="form-label" for="teacher_default_password">Contrasena inicial de docentes</label>
            <input class="form-control" id="teacher_default_password" name="teacher_default_password"
                   value="<?= e($value('teacher_default_password', 'Docente2026*')) ?>" maxlength="60">
            <div class="form-text">Se exige el cambio en el primer ingreso.</div></div>
          <div class="form-check">
            <input class="form-check-input" id="student_can_change_password" name="student_can_change_password"
                   type="checkbox" value="1" <?= $checked('student_can_change_password') ?>>
            <label class="form-check-label" for="student_can_change_password">
              Los estudiantes pueden cambiar su contrasena</label>
          </div>
        </div>
      </div>

      <div class="eb-card mb-3">
        <div class="eb-card__header"><h2>Opcionales</h2></div>
        <div class="eb-card__body">
          <div class="mb-3"><label class="form-label" for="timezone">Zona horaria</label>
            <input class="form-control" id="timezone" name="timezone"
                   value="<?= e($value('timezone', 'America/Guayaquil')) ?>" maxlength="60"></div>
          <div class="form-check">
            <input class="form-check-input" id="ai_dashboard_enabled" name="ai_dashboard_enabled"
                   type="checkbox" value="1" <?= $checked('ai_dashboard_enabled', '0') ?>>
            <label class="form-check-label" for="ai_dashboard_enabled">
              Habilitar el analisis asistido por IA en el tablero</label>
          </div>
          <p class="form-text mb-0">
            El sistema funciona completo sin esta opcion; solo agrega comentarios automaticos sobre las estadisticas.
          </p>
        </div>
      </div>

      <button class="btn btn-primary btn-lg w-100" type="submit">Guardar configuracion</button>
    </div>
  </div>
</form>
