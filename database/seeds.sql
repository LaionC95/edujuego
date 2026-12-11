-- =====================================================================
-- EduJuego - Datos iniciales (seeds)
-- Ejecutar DESPUES de schema.sql
-- =====================================================================
-- CREDENCIALES DE PRUEBA (cambiar en produccion):
--   Administrador : 0000000000 / Admin2026*    (cambio obligatorio)
--   Docente       : 1312345678 / Docente2026*  (cambio obligatorio)
--   Estudiantes   : cedula / cedula            (cambio sugerido)
-- =====================================================================

USE `edujuego`;
SET NAMES utf8mb4;

-- --------------------------- Roles -----------------------------------
INSERT INTO `roles` (`id`,`code`,`name`,`description`) VALUES
  (1,'admin','Administrador','Acceso total al sistema'),
  (2,'docente','Docente / Creador de contenido','Administra el contenido de su distributivo'),
  (3,'estudiante','Estudiante','Resuelve niveles y canjea recompensas');

-- ---------------------- Tipos de pregunta ----------------------------
INSERT INTO `question_types` (`id`,`code`,`name`,`handler`,`is_available`,`sort_order`) VALUES
  (1,'opcion_multiple','Opcion multiple (una correcta)','MultipleChoiceHandler',1,1),
  (2,'verdadero_falso','Verdadero / Falso','TrueFalseHandler',0,2),
  (3,'seleccion_multiple','Seleccion multiple (varias correctas)','MultiSelectHandler',0,3),
  (4,'completar','Completar espacios','FillBlankHandler',0,4),
  (5,'ordenar','Ordenar elementos','OrderingHandler',0,5),
  (6,'relacionar','Relacionar columnas','MatchingHandler',0,6),
  (7,'imagen','Pregunta con imagen','MultipleChoiceHandler',0,7),
  (8,'audio','Pregunta con audio','MultipleChoiceHandler',0,8),
  (9,'video','Pregunta con video','MultipleChoiceHandler',0,9);

-- ------------------------ Configuracion ------------------------------
INSERT INTO `system_settings` (`setting_key`,`setting_value`,`value_type`,`group_name`,`label`) VALUES
  ('institution_name','Unidad Educativa','string','identidad','Nombre de la institucion'),
  ('system_name','EduJuego','string','identidad','Nombre del sistema'),
  ('logo_path','assets/img/logo.png','file','identidad','Logo institucional'),
  ('favicon_path','assets/img/favicon.png','file','identidad','Favicon'),
  ('color_primary','#0B5ED7','color','identidad','Color principal'),
  ('color_secondary','#4FC3F7','color','identidad','Color secundario'),
  ('session_lifetime_minutes','45','int','seguridad','Minutos de inactividad'),
  ('max_login_attempts','5','int','seguridad','Intentos de login permitidos'),
  ('lockout_minutes','15','int','seguridad','Minutos de bloqueo tras exceder intentos'),
  ('max_upload_mb','3','int','archivos','Tamano maximo de archivo (MB)'),
  ('ranking_display_mode','nombre_inicial','string','privacidad','Formato de nombre en rankings'),
  ('ranking_top_size','5','int','ranking','Cantidad de puestos visibles'),
  ('ranking_enabled','1','bool','ranking','Ranking habilitado'),
  ('store_enabled','1','bool','tienda','Tienda habilitada'),
  ('store_requires_approval','1','bool','tienda','Los canjes requieren aprobacion'),
  ('student_can_change_password','1','bool','estudiantes','Permitir cambio de contrasena'),
  ('teacher_default_password','Docente2026*','string','docentes','Contrasena inicial de docentes'),
  ('ai_dashboard_enabled','0','bool','ia','Analisis con IA en el dashboard'),
  ('timezone','America/Guayaquil','string','general','Zona horaria');

-- ----------------------- Anio y periodos -----------------------------
INSERT INTO `academic_years` (`id`,`name`,`start_date`,`end_date`,`is_current`,`status`) VALUES
  (1,'2026-2027','2026-05-01','2027-02-28',1,'activo');

INSERT INTO `academic_periods` (`id`,`academic_year_id`,`name`,`ordinal`,`start_date`,`end_date`,`is_current`,`status`) VALUES
  (1,1,'Quimestre 1',1,'2026-05-01','2026-09-30',1,'activo'),
  (2,1,'Quimestre 2',2,'2026-10-01','2027-02-28',0,'activo');

-- --------------------------- Cursos ----------------------------------
INSERT INTO `courses` (`id`,`academic_year_id`,`grade_level`,`parallel`,`display_name`,`sort_order`,`status`) VALUES
  (1,1,'8vo','A','8vo A',1,'activo'),
  (2,1,'8vo','B','8vo B',2,'activo'),
  (3,1,'9no','A','9no A',3,'activo'),
  (4,1,'10mo','A','10mo A',4,'activo');

-- -------------------------- Materias ---------------------------------
INSERT INTO `subjects` (`id`,`name`,`description`,`icon`,`color`,`sort_order`,`status`) VALUES
  (1,'Matematicas','Razonamiento logico y numerico','fa-square-root-variable','#0B5ED7',1,'activo'),
  (2,'Lengua y Literatura','Comprension lectora y expresion escrita','fa-book-open','#7E57C2',2,'activo'),
  (3,'Ciencias Naturales','Biologia, quimica y fisica basica','fa-leaf','#2E9E5B',3,'activo'),
  (4,'Estudios Sociales','Historia, geografia y civica','fa-earth-americas','#EF6C00',4,'activo');

-- --------------------------- Usuarios --------------------------------
-- Administrador
INSERT INTO `users` (`id`,`cedula`,`password_hash`,`role_id`,`first_name`,`last_name`,`email`,`must_change_password`,`status`) VALUES
  (1,'0000000000','$2y$10$kruCRRTf35Punpf4acjMfeUh.GIKWHCaDnsF9bRsAsAcH.YlqKIQa',1,'Administrador','del Sistema','admin@institucion.edu.ec',1,'activo');

-- Docente de prueba
INSERT INTO `users` (`id`,`cedula`,`password_hash`,`role_id`,`first_name`,`last_name`,`must_change_password`,`status`) VALUES
  (2,'1312345678','$2y$10$uXsCQkdwvdk5MLLVQONn8.aCGjB0XBtam6NFj5DPPnvK0bm0cYGta',2,'Ligia','Ortiz',1,'activo');

INSERT INTO `teachers` (`id`,`user_id`,`title`) VALUES (1,2,'Lic.');

-- Estudiantes de prueba (contrasena = cedula)
INSERT INTO `users` (`id`,`cedula`,`password_hash`,`role_id`,`first_name`,`last_name`,`must_change_password`,`status`) VALUES
  (3,'CAMBIAR_CLAVE','$2y$10$DlKQGOPhPMS4BeIGEW9i..z.YA6FY2WRRa7nMeV3bsVoJERAlIGnu',3,'Maria Jose','Alvarez',0,'activo'),
  (4,'1305554443','$2y$10$mh7zHK8uG6xan3Iw4xefK.Np0ZYHFOCyaeatUHSnhByB.YaQt.SJa',3,'Juan Carlos','Bravo',0,'activo'),
  (5,'1301112223','$2y$10$jpS/Zcm32Na1qjJ.q1o7QeB7/efsHpCbOKQvLpsHJEWYdGQOvziAS',3,'Pedro Andres','Cedeno',0,'activo'),
  (6,'1304445556','$2y$10$l3eUoahFURf5uH2kINnRG.6lRpQkVC5sjHjGLqKuKBT.maRfKsUdi',3,'Ana Lucia','Delgado',0,'activo');

INSERT INTO `students` (`id`,`user_id`,`alias`) VALUES
  (1,3,'MariaJ'), (2,4,'JuanC'), (3,5,'PedroA'), (4,6,'AnaL');

INSERT INTO `student_enrollments` (`student_id`,`course_id`,`academic_year_id`,`status`) VALUES
  (1,4,1,'activo'), (2,4,1,'activo'), (3,4,1,'activo'), (4,4,1,'activo');

INSERT INTO `student_points_balance` (`student_id`,`balance`,`lifetime_earned`,`lifetime_spent`) VALUES
  (1,0,0,0), (2,0,0,0), (3,0,0,0), (4,0,0,0);

-- ------------------------- Distributivo ------------------------------
-- 10mo A, Quimestre 1, docente Ligia Ortiz
INSERT INTO `teacher_assignments` (`id`,`teacher_id`,`course_id`,`subject_id`,`academic_period_id`,`status`) VALUES
  (1,1,4,1,1,'activo'),   -- Matematicas
  (2,1,4,2,1,'activo');   -- Lengua y Literatura

-- --------------------------- Cartillas -------------------------------
INSERT INTO `subject_cards` (`id`,`teacher_assignment_id`,`name`,`description`,`icon`,`color`,`sort_order`,`status`,`created_by`) VALUES
  (1,1,'Matematicas','Cartilla de retos matematicos del Quimestre 1','fa-square-root-variable','#0B5ED7',1,'activo',2),
  (2,2,'Lengua y Literatura','Comprension lectora y gramatica','fa-book-open','#7E57C2',2,'activo',2);

-- ---------------------------- Niveles --------------------------------
INSERT INTO `levels`
  (`id`,`subject_card_id`,`name`,`description`,`intro_content`,`level_number`,`is_tutorial`,
   `time_limit_seconds`,`question_count`,`max_score`,`attempts_allowed`,`unlock_mode`,
   `min_score_to_unlock`,`requires_level_id`,`result_policy`,`randomize_questions`,
   `randomize_options`,`show_explanations`,`sort_order`,`status`,`published_at`,`created_by`)
VALUES
  (1,1,'Nivel 0 - Como funciona EduJuego',
     'Aprende como jugar antes de comenzar.',
     'En cada nivel responderas preguntas contra el reloj. Cada respuesta correcta suma puntos y tu calificacion se calcula sobre 10. Puedes revisar tus resultados al terminar. Tomate este nivel con calma: es solo practica.',
     0,1,300,3,10.00,0,'libre',0.00,NULL,'mejor_calificacion',0,0,1,0,'activo',NOW(),2),
  (2,1,'Nivel 1 - Operaciones basicas',
     'Suma, resta, multiplicacion y division.',NULL,
     1,0,600,5,10.00,2,'secuencial',0.00,1,'mejor_calificacion',1,1,1,1,'activo',NOW(),2);

-- ---------------------- Categorias de preguntas ----------------------
INSERT INTO `question_categories` (`id`,`subject_id`,`name`,`status`) VALUES
  (1,1,'Aritmetica','activo'),
  (2,1,'Tutorial','activo'),
  (3,2,'Comprension lectora','activo');

-- ----------------------- Banco de preguntas --------------------------
INSERT INTO `questions` (`id`,`subject_id`,`category_id`,`question_type_id`,`statement`,`difficulty`,`points`,`explanation`,`author_user_id`,`status`) VALUES
  (1,1,2,1,'Para responder una pregunta debes...','facil',10,'Solo debes tocar la opcion que consideres correcta.',2,'activo'),
  (2,1,2,1,'Si el tiempo del nivel termina, las preguntas sin responder valen...','facil',10,'Las preguntas no respondidas se califican con cero.',2,'activo'),
  (3,1,2,1,'Los puntos que ganas sirven para...','facil',10,'Los puntos se canjean por recompensas en la tienda.',2,'activo'),
  (4,1,1,1,'Cuanto es 5 x 5?','facil',20,'5 x 5 = 25.',2,'activo'),
  (5,1,1,1,'Cuanto es 144 / 12?','media',20,'144 dividido para 12 es 12.',2,'activo'),
  (6,1,1,1,'Cuanto es 37 + 48?','facil',10,'37 + 48 = 85.',2,'activo'),
  (7,1,1,1,'Cual es el resultado de 15 - (3 x 4)?','media',30,'Primero se resuelve la multiplicacion: 15 - 12 = 3.',2,'activo'),
  (8,1,1,1,'Cuanto es 2 elevado a la 5?','dificil',50,'2x2x2x2x2 = 32.',2,'activo');

INSERT INTO `question_options` (`question_id`,`label`,`option_text`,`is_correct`,`sort_order`) VALUES
  (1,'A','Esperar a que termine el tiempo',0,1),
  (1,'B','Tocar la opcion correcta',1,2),
  (1,'C','Cerrar el navegador',0,3),
  (1,'D','Recargar la pagina',0,4),

  (2,'A','Cero puntos',1,1),
  (2,'B','Puntos completos',0,2),
  (2,'C','La mitad de los puntos',0,3),
  (2,'D','Se responden solas',0,4),

  (3,'A','Subir de curso',0,1),
  (3,'B','Cambiar la calificacion',0,2),
  (3,'C','Canjear recompensas en la tienda',1,3),
  (3,'D','Nada en particular',0,4),

  (4,'A','10',0,1),
  (4,'B','15',0,2),
  (4,'C','25',1,3),
  (4,'D','30',0,4),

  (5,'A','12',1,1),
  (5,'B','14',0,2),
  (5,'C','11',0,3),
  (5,'D','24',0,4),

  (6,'A','75',0,1),
  (6,'B','85',1,2),
  (6,'C','95',0,3),
  (6,'D','88',0,4),

  (7,'A','48',0,1),
  (7,'B','3',1,2),
  (7,'C','7',0,3),
  (7,'D','12',0,4),

  (8,'A','10',0,1),
  (8,'B','16',0,2),
  (8,'C','25',0,3),
  (8,'D','32',1,4);

-- Asignacion de preguntas a niveles (banco reutilizable)
INSERT INTO `level_questions` (`level_id`,`question_id`,`sort_order`) VALUES
  (1,1,1), (1,2,2), (1,3,3),
  (2,4,1), (2,5,2), (2,6,3), (2,7,4), (2,8,5);

-- --------------------------- Recompensas -----------------------------
INSERT INTO `rewards` (`id`,`name`,`description`,`price_points`,`stock`,`unlimited_stock`,`max_per_student`,`status`,`created_by`) VALUES
  (1,'Recreo adicional','15 minutos extra de recreo, coordinados con el docente.',500,20,0,1,'activo',1),
  (2,'Punto extra en una leccion','Un punto adicional en la siguiente leccion de la materia.',800,10,0,1,'activo',1),
  (3,'Diploma digital','Reconocimiento digital al esfuerzo del estudiante.',300,0,1,0,'activo',1);

-- --------------------------- Insignias -------------------------------
INSERT INTO `badges` (`code`,`name`,`description`,`icon`,`rule_type`,`rule_value`,`status`) VALUES
  ('primer_nivel','Primer paso','Completaste tu primer nivel','fa-shoe-prints','niveles_completados',1,'activo'),
  ('cinco_niveles','Explorador','Completaste 5 niveles','fa-compass','niveles_completados',5,'activo'),
  ('mil_puntos','Coleccionista','Acumulaste 1000 puntos','fa-coins','puntos_acumulados',1000,'activo');
