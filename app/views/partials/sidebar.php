<?php
use App\Core\Auth;
$path = isset($_SERVER['REQUEST_URI']) ? $_SERVER['REQUEST_URI'] : '';
$is = function ($needle) use ($path) {
    return strpos($path, $needle) !== false ? 'active' : '';
};
?>
<nav class="eb-nav">
<?php if (Auth::isStudent()): ?>
  <a class="<?= $is('/estudiante') && !$is('/estudiante/') ? 'active' : '' ?>" href="<?= e(url('/estudiante')) ?>"><i class="fa-solid fa-house"></i> Inicio</a>
  <a class="<?= $is('/materias') ?>" href="<?= e(url('/estudiante/materias')) ?>"><i class="fa-solid fa-book-open"></i> Mis materias</a>
  <a class="<?= $is('/resultados') ?>" href="<?= e(url('/estudiante/resultados')) ?>"><i class="fa-solid fa-clipboard-check"></i> Mis resultados</a>
  <?php if (setting('world_enabled', '1') === '1'): ?>
    <a class="<?= $is('/mundo') ?>" href="<?= e(url('/estudiante/mundo')) ?>">
      <i class="fa-solid fa-earth-americas"></i> EduJuego World</a>
  <?php endif; ?>
  <div class="eb-nav-label">Gamificacion</div>
  <a class="<?= $is('/ranking') ?>" href="<?= e(url('/estudiante/ranking')) ?>"><i class="fa-solid fa-trophy"></i> Ranking</a>
  <a class="<?= $is('/tienda') ?>" href="<?= e(url('/estudiante/tienda')) ?>"><i class="fa-solid fa-gift"></i> Tienda</a>
  <a class="<?= $is('/puntos') ?>" href="<?= e(url('/estudiante/puntos')) ?>"><i class="fa-solid fa-coins"></i> Mis puntos</a>
  <div class="eb-nav-label">Cuenta</div>
  <a class="<?= $is('/perfil') ?>" href="<?= e(url('/estudiante/perfil')) ?>"><i class="fa-solid fa-user-gear"></i> Mi perfil</a>

<?php elseif (Auth::isTeacher()): ?>
  <a class="<?= $is('/docente/dashboard') ?>" href="<?= e(url('/docente/dashboard')) ?>"><i class="fa-solid fa-gauge-high"></i> Tablero</a>
  <div class="eb-nav-label">Contenido</div>
  <a class="<?= $is('/cartillas') ?>" href="<?= e(url('/docente/cartillas')) ?>"><i class="fa-solid fa-layer-group"></i> Cartillas</a>
  <a class="<?= $is('/niveles') || $is('/nivel/') ? 'active' : '' ?>" href="<?= e(url('/docente/niveles')) ?>"><i class="fa-solid fa-stairs"></i> Niveles</a>
  <a class="<?= $is('/preguntas') || $is('/pregunta/') ? 'active' : '' ?>" href="<?= e(url('/docente/preguntas')) ?>"><i class="fa-solid fa-circle-question"></i> Banco de preguntas</a>
  <a class="<?= $is('/misiones') || $is('/mision/') ? 'active' : '' ?>" href="<?= e(url('/docente/misiones')) ?>">
    <i class="fa-solid fa-earth-americas"></i> Misiones World</a>
  <div class="eb-nav-label">Seguimiento</div>
  <a class="<?= $is('/calificaciones') ?>" href="<?= e(url('/docente/calificaciones')) ?>"><i class="fa-solid fa-table-list"></i> Calificaciones</a>
  <a class="<?= $is('/docente/puntos') ?>" href="<?= e(url('/docente/puntos')) ?>"><i class="fa-solid fa-coins"></i> Asignar puntos</a>

<?php elseif (Auth::isAdmin()): ?>
  <a class="<?= $is('/admin/dashboard') ?>" href="<?= e(url('/admin/dashboard')) ?>"><i class="fa-solid fa-gauge-high"></i> Tablero</a>
  <div class="eb-nav-label">Estructura academica</div>
  <a class="<?= $is('/anios') ?>" href="<?= e(url('/admin/anios')) ?>"><i class="fa-solid fa-calendar-days"></i> Anios y periodos</a>
  <a class="<?= $is('/cursos') ?>" href="<?= e(url('/admin/cursos')) ?>"><i class="fa-solid fa-school"></i> Cursos</a>
  <a class="<?= $is('/materias') ?>" href="<?= e(url('/admin/materias')) ?>"><i class="fa-solid fa-book"></i> Materias</a>
  <a class="<?= $is('/distributivo') ?>" href="<?= e(url('/admin/distributivo')) ?>"><i class="fa-solid fa-diagram-project"></i> Distributivo</a>
  <div class="eb-nav-label">Personas</div>
  <a class="<?= $is('/estudiante') ?>" href="<?= e(url('/admin/estudiantes')) ?>"><i class="fa-solid fa-user-graduate"></i> Estudiantes</a>
  <a class="<?= $is('/docente') ?>" href="<?= e(url('/admin/docentes')) ?>"><i class="fa-solid fa-chalkboard-user"></i> Docentes</a>
  <div class="eb-nav-label">Gamificacion</div>
  <a class="<?= $is('/admin/tienda') ?>" href="<?= e(url('/admin/tienda')) ?>"><i class="fa-solid fa-gift"></i> Tienda</a>
  <a class="<?= $is('/canjes') ?>" href="<?= e(url('/admin/canjes')) ?>"><i class="fa-solid fa-receipt"></i> Canjes</a>
  <div class="eb-nav-label">Sistema</div>
  <a class="<?= $is('/reporte') ?>" href="<?= e(url('/admin/reportes')) ?>"><i class="fa-solid fa-chart-column"></i> Reportes</a>
  <a class="<?= $is('/configuracion') ?>" href="<?= e(url('/admin/configuracion')) ?>"><i class="fa-solid fa-sliders"></i> Configuracion</a>
  <a class="<?= $is('/auditoria') ?>" href="<?= e(url('/admin/auditoria')) ?>"><i class="fa-solid fa-shield-halved"></i> Auditoria</a>
<?php endif; ?>
</nav>
