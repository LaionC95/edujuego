<?php
/**
 * EduJuego - Definicion de rutas.
 *
 * Cada grupo declara sus middlewares: la autorizacion se resuelve antes
 * de llegar al controlador. Ocultar un boton no protege una ruta.
 *
 * @var \App\Core\Router $router
 */

use App\Middlewares\AdminMiddleware;
use App\Middlewares\AuthMiddleware;
use App\Middlewares\CsrfMiddleware;
use App\Middlewares\GuestMiddleware;
use App\Middlewares\PasswordChangeMiddleware;
use App\Middlewares\StudentMiddleware;
use App\Middlewares\TeacherMiddleware;

$router = $this->router();

// ---------------------------------------------------------------------
// Publico
// ---------------------------------------------------------------------
$router->get('/', function () {
    \App\Core\Response::redirect(\App\Core\Auth::check() ? \App\Core\Auth::homePath() : '/login');
});

$router->get('/login', 'AuthController@showLogin', array(GuestMiddleware::class));
$router->post('/login', 'AuthController@login', array(GuestMiddleware::class, CsrfMiddleware::class));
$router->post('/logout', 'AuthController@logout', array(AuthMiddleware::class, CsrfMiddleware::class));

$router->get('/cambiar-clave', 'AuthController@showChangePassword', array(AuthMiddleware::class));
$router->post('/cambiar-clave', 'AuthController@changePassword', array(AuthMiddleware::class, CsrfMiddleware::class));

// ---------------------------------------------------------------------
// ESTUDIANTE
// ---------------------------------------------------------------------
$router->group('/estudiante', array(AuthMiddleware::class, PasswordChangeMiddleware::class, StudentMiddleware::class), function ($router) {
    $router->get('', 'Student\DashboardController@index');
    $router->get('/materias', 'Student\DashboardController@subjects');
    $router->get('/notificaciones', 'Student\DashboardController@notifications');

    $router->get('/cartilla/{id}', 'Student\QuizController@card');
    $router->get('/nivel/{id}', 'Student\QuizController@levelDetail');
    $router->post('/nivel/{id}/iniciar', 'Student\QuizController@start', array(CsrfMiddleware::class));

    $router->get('/intento/{id}', 'Student\QuizController@play');
    $router->post('/intento/{id}/responder', 'Student\QuizController@answer', array(CsrfMiddleware::class));
    $router->get('/intento/{id}/tiempo', 'Student\QuizController@heartbeat');
    $router->post('/intento/{id}/finalizar', 'Student\QuizController@finish', array(CsrfMiddleware::class));

    $router->get('/resultado/{id}', 'Student\QuizController@result');
    $router->get('/resultados', 'Student\QuizController@results');

    $router->get('/ranking', 'Student\RankingController@index');
    $router->get('/tienda', 'Student\StoreController@index');
    $router->post('/tienda/canjear', 'Student\StoreController@redeem', array(CsrfMiddleware::class));
    $router->get('/puntos', 'Student\StoreController@points');

    // ------------------------------------------------------------------
    // EduJuego World: capa de experiencia 3D sobre el sistema existente.
    // El mundo NO otorga recompensas; consume las que ya calcula el
    // motor academico.
    // ------------------------------------------------------------------
    $router->get('/mundo', 'Student\WorldController@index');
    $router->get('/mundo/estado', 'Student\WorldController@bootstrap');
    $router->post('/mundo/sync', 'Student\WorldController@sync', array(CsrfMiddleware::class));
    $router->post('/mundo/frase', 'Student\WorldController@say', array(CsrfMiddleware::class));
    $router->get('/mundo/perfil', 'Student\WorldController@profile');
    $router->get('/mundo/misiones', 'Student\WorldController@quests');
    $router->post('/mundo/mision/{id}/aceptar', 'Student\WorldController@acceptQuest', array(CsrfMiddleware::class));
    $router->post('/mundo/mision/{id}/revisar', 'Student\WorldController@claimQuest', array(CsrfMiddleware::class));
    // Sin CSRF: sendBeacon no envia cabeceras personalizadas al cerrar
    // la pestana. Solo borra la presencia del propio usuario en sesion.
    $router->post('/mundo/salir', 'Student\WorldController@leave');

    $router->get('/perfil', 'Student\ProfileController@show');
    $router->post('/perfil/alias', 'Student\ProfileController@updateAlias', array(CsrfMiddleware::class));
    $router->post('/perfil/clave', 'Student\ProfileController@changePassword', array(CsrfMiddleware::class));
});

// ---------------------------------------------------------------------
// DOCENTE / CREADOR DE CONTENIDO
// ---------------------------------------------------------------------
$router->group('/docente', array(AuthMiddleware::class, PasswordChangeMiddleware::class, TeacherMiddleware::class), function ($router) {
    $router->get('/dashboard', 'Teacher\DashboardController@index');

    $router->get('/cartillas', 'Teacher\CardController@index');
    $router->post('/cartillas', 'Teacher\CardController@store', array(CsrfMiddleware::class));
    $router->post('/cartilla/{id}', 'Teacher\CardController@update', array(CsrfMiddleware::class));
    $router->post('/cartilla/{id}/eliminar', 'Teacher\CardController@destroy', array(CsrfMiddleware::class));

    $router->get('/niveles', 'Teacher\LevelController@index');
    $router->get('/niveles/nuevo', 'Teacher\LevelController@create');
    $router->post('/niveles', 'Teacher\LevelController@store', array(CsrfMiddleware::class));
    $router->get('/nivel/{id}/editar', 'Teacher\LevelController@edit');
    $router->post('/nivel/{id}', 'Teacher\LevelController@update', array(CsrfMiddleware::class));
    $router->post('/nivel/{id}/publicar', 'Teacher\LevelController@publish', array(CsrfMiddleware::class));
    $router->post('/nivel/{id}/duplicar', 'Teacher\LevelController@duplicate', array(CsrfMiddleware::class));
    $router->post('/nivel/{id}/eliminar', 'Teacher\LevelController@destroy', array(CsrfMiddleware::class));
    $router->get('/nivel/{id}/preguntas', 'Teacher\LevelController@questions');
    $router->post('/nivel/{id}/preguntas', 'Teacher\LevelController@attachQuestion', array(CsrfMiddleware::class));
    $router->post('/nivel/{id}/preguntas/quitar', 'Teacher\LevelController@detachQuestion', array(CsrfMiddleware::class));

    $router->get('/preguntas', 'Teacher\QuestionController@index');
    $router->get('/preguntas/nueva', 'Teacher\QuestionController@create');
    $router->post('/preguntas', 'Teacher\QuestionController@store', array(CsrfMiddleware::class));
    $router->get('/pregunta/{id}/editar', 'Teacher\QuestionController@edit');
    $router->post('/pregunta/{id}', 'Teacher\QuestionController@update', array(CsrfMiddleware::class));
    $router->post('/pregunta/{id}/duplicar', 'Teacher\QuestionController@duplicate', array(CsrfMiddleware::class));
    $router->post('/pregunta/{id}/estado', 'Teacher\QuestionController@toggle', array(CsrfMiddleware::class));
    $router->post('/pregunta/{id}/eliminar', 'Teacher\QuestionController@destroy', array(CsrfMiddleware::class));
    $router->get('/pregunta/{id}/vista-previa', 'Teacher\QuestionController@preview');

    $router->get('/calificaciones', 'Teacher\GradeController@index');
    $router->get('/calificaciones/exportar', 'Teacher\GradeController@export');
    $router->get('/intento/{id}', 'Teacher\GradeController@attempt');

    // Misiones de EduJuego World: el docente convierte sus propias
    // evaluaciones en misiones sin tocar la base de datos.
    $router->get('/misiones', 'Teacher\QuestController@index');
    $router->get('/misiones/nueva', 'Teacher\QuestController@create');
    $router->post('/misiones', 'Teacher\QuestController@store', array(CsrfMiddleware::class));
    $router->get('/mision/{id}', 'Teacher\QuestController@edit');
    $router->post('/mision/{id}', 'Teacher\QuestController@update', array(CsrfMiddleware::class));
    $router->post('/mision/{id}/publicar', 'Teacher\QuestController@publish', array(CsrfMiddleware::class));
    $router->post('/mision/{id}/desactivar', 'Teacher\QuestController@deactivate', array(CsrfMiddleware::class));
    $router->post('/mision/{id}/borrador', 'Teacher\QuestController@toDraft', array(CsrfMiddleware::class));
    $router->get('/mision/{id}/vista-previa', 'Teacher\QuestController@preview');

    $router->get('/puntos', 'Teacher\PointsController@index');
    $router->post('/puntos', 'Teacher\PointsController@award', array(CsrfMiddleware::class));
    $router->get('/puntos/estudiante/{id}', 'Teacher\PointsController@history');
});

// ---------------------------------------------------------------------
// ADMINISTRADOR
// ---------------------------------------------------------------------
$router->group('/admin', array(AuthMiddleware::class, PasswordChangeMiddleware::class, AdminMiddleware::class), function ($router) {
    $router->get('/dashboard', 'Admin\DashboardController@index');

    // Estudiantes
    $router->get('/estudiantes', 'Admin\StudentController@index');
    $router->post('/estudiantes', 'Admin\StudentController@store', array(CsrfMiddleware::class));
    $router->get('/estudiantes/importar', 'Admin\StudentController@importForm');
    $router->get('/estudiantes/plantilla', 'Admin\StudentController@importTemplate');
    $router->post('/estudiantes/importar', 'Admin\StudentController@importPreview', array(CsrfMiddleware::class));
    $router->post('/estudiantes/importar/confirmar', 'Admin\StudentController@importConfirm', array(CsrfMiddleware::class));
    $router->get('/estudiantes/importar/errores', 'Admin\StudentController@importErrors');
    $router->get('/estudiante/{id}', 'Admin\StudentController@show');
    $router->post('/estudiante/{id}', 'Admin\StudentController@update', array(CsrfMiddleware::class));
    $router->post('/estudiante/{id}/clave', 'Admin\StudentController@resetPassword', array(CsrfMiddleware::class));
    $router->post('/estudiante/{id}/eliminar', 'Admin\StudentController@destroy', array(CsrfMiddleware::class));

    // Docentes
    $router->get('/docentes', 'Admin\TeacherController@index');
    $router->post('/docentes', 'Admin\TeacherController@store', array(CsrfMiddleware::class));
    $router->get('/docente/{id}', 'Admin\TeacherController@show');
    $router->post('/docente/{id}', 'Admin\TeacherController@update', array(CsrfMiddleware::class));
    $router->post('/docente/{id}/clave', 'Admin\TeacherController@resetPassword', array(CsrfMiddleware::class));
    $router->post('/docente/{id}/eliminar', 'Admin\TeacherController@destroy', array(CsrfMiddleware::class));

    // Estructura academica
    $router->get('/anios', 'Admin\AcademicController@years');
    $router->post('/anios', 'Admin\AcademicController@storeYear', array(CsrfMiddleware::class));
    $router->post('/anio/{id}/vigente', 'Admin\AcademicController@setCurrentYear', array(CsrfMiddleware::class));
    $router->post('/periodos', 'Admin\AcademicController@storePeriod', array(CsrfMiddleware::class));
    $router->post('/periodo/{id}/vigente', 'Admin\AcademicController@setCurrentPeriod', array(CsrfMiddleware::class));
    $router->post('/periodo/{id}/eliminar', 'Admin\AcademicController@deletePeriod', array(CsrfMiddleware::class));

    $router->get('/cursos', 'Admin\AcademicController@courses');
    $router->post('/cursos', 'Admin\AcademicController@storeCourse', array(CsrfMiddleware::class));
    $router->post('/curso/{id}', 'Admin\AcademicController@updateCourse', array(CsrfMiddleware::class));
    $router->post('/curso/{id}/eliminar', 'Admin\AcademicController@deleteCourse', array(CsrfMiddleware::class));

    $router->get('/materias', 'Admin\SubjectController@index');
    $router->post('/materias', 'Admin\SubjectController@store', array(CsrfMiddleware::class));
    $router->post('/materia/{id}', 'Admin\SubjectController@update', array(CsrfMiddleware::class));
    $router->post('/materia/{id}/eliminar', 'Admin\SubjectController@destroy', array(CsrfMiddleware::class));

    $router->get('/distributivo', 'Admin\AssignmentController@index');
    $router->post('/distributivo', 'Admin\AssignmentController@store', array(CsrfMiddleware::class));
    $router->post('/distributivo/{id}', 'Admin\AssignmentController@update', array(CsrfMiddleware::class));
    $router->post('/distributivo/{id}/eliminar', 'Admin\AssignmentController@destroy', array(CsrfMiddleware::class));

    // Tienda
    $router->get('/tienda', 'Admin\RewardController@index');
    $router->post('/tienda', 'Admin\RewardController@store', array(CsrfMiddleware::class));
    $router->post('/recompensa/{id}', 'Admin\RewardController@update', array(CsrfMiddleware::class));
    $router->post('/recompensa/{id}/eliminar', 'Admin\RewardController@destroy', array(CsrfMiddleware::class));
    $router->get('/canjes', 'Admin\RewardController@redemptions');
    $router->post('/canje/{id}', 'Admin\RewardController@updateRedemption', array(CsrfMiddleware::class));

    // Reportes, configuracion y auditoria
    $router->get('/reportes', 'Admin\ReportController@index');
    $router->get('/reporte/{key}', 'Admin\ReportController@show');
    $router->get('/configuracion', 'Admin\SettingController@index');
    $router->post('/configuracion', 'Admin\SettingController@update', array(CsrfMiddleware::class));
    $router->get('/auditoria', 'Admin\AuditController@index');
});
