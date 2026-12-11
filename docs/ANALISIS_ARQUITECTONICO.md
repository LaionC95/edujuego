# EduJuego — Análisis arquitectónico

Documento exigido por la sección 1 del requerimiento: qué problemas se detectaron en el planteamiento original, qué se decidió en su lugar y por qué. Cada punto describe el riesgo concreto que evita.

---

## 1. La cartilla cuelga del distributivo, no de la materia

**Planteado:** cartilla → materia.

**Problema:** una materia es un catálogo institucional ("Matemática"), no un espacio de trabajo. Si la cartilla se cuelga de la materia, tres preguntas quedan sin respuesta: ¿de qué curso es?, ¿de qué periodo?, ¿qué docente puede editarla? Cada una obligaría a un campo suelto adicional y a validar la coherencia entre ellos en cada operación.

**Decisión:** la cartilla pertenece a un registro de `teacher_assignments` (curso + materia + docente + periodo, con índice `UNIQUE`).

**Consecuencia:** el permiso se resuelve con una sola comparación —¿la asignación es del docente?— en lugar de cuatro validaciones cruzadas. El historial por año lectivo queda separado por construcción: la cartilla del año pasado apunta a la asignación del año pasado.

---

## 2. La matrícula se separa del estudiante

**Planteado:** el estudiante tiene un `curso`.

**Problema:** al promocionar de año habría que sobrescribir ese campo. En ese momento todo el historial anterior pasa a leerse como si el estudiante siempre hubiera estado en el curso nuevo: los reportes del año pasado cambiarían de resultado.

**Decisión:** tabla `student_enrollments` (estudiante + curso + año lectivo + estado). El curso "actual" es la matrícula activa.

**Consecuencia:** la promoción es un `INSERT`, no un `UPDATE` destructivo. Los reportes históricos siguen siendo correctos años después.

---

## 3. Snapshot inmutable de cada pregunta al iniciar el intento

**Problema:** si el resultado guarda solo `question_id`, editar o eliminar una pregunta reescribe el pasado. Un estudiante podría abrir la revisión de un examen rendido en mayo y ver un enunciado distinto al que respondió, o una opción correcta diferente.

**Decisión:** al iniciar el intento se copian a `attempt_questions` el enunciado, las opciones (JSON), la respuesta correcta, los puntos y la explicación. Las respuestas se califican **contra esa copia**, no contra la pregunta viva. Editar una pregunta incrementa su versión y no toca ningún intento pasado.

**Consecuencia:** el docente puede corregir una errata sin miedo. La revisión de un intento muestra exactamente lo que el estudiante vio.

---

## 4. Los puntos son un libro mayor, no un contador

**Planteado:** `total_points` en el estudiante.

**Problema:** un contador acumulado no se puede auditar. Si aparece un saldo incorrecto no hay forma de saber de dónde salió, y una doble ejecución (doble clic, reintento de red, F5) lo infla en silencio.

**Decisión:** `points_transactions` con `amount`, `concept`, `source`, `balance_after` y un índice `UNIQUE(source, reference_type, reference_id)`. `student_points_balance` es solo una caché consultable; el saldo real siempre se puede reconstruir sumando el libro mayor.

**Consecuencia:** acreditar dos veces el mismo intento es imposible — la segunda inserción choca contra el índice único, no contra una validación que puede fallar bajo concurrencia. La ficha del estudiante compara caché contra libro mayor y avisa si difieren.

---

## 5. Calificación académica y puntos de juego son cosas distintas

**Decisión explícita:** la calificación se calcula como `correctas / total × calificación_máxima` del nivel. Los puntos son la suma de los puntos de las preguntas acertadas más lo que el docente asigne manualmente.

**Por qué importa:** los puntos se gastan en la tienda; las notas no. Si un estudiante canjea una recompensa, su calificación no puede moverse. Manteniéndolos en columnas y flujos separados, ninguna operación de gamificación puede tocar una nota. La asignación manual de puntos tiene un tope por operación (5000) y exige un motivo registrado con el nombre del docente.

---

## 6. El tiempo lo decide el servidor

**Problema:** un temporizador en JavaScript se pausa, se retrasa y se manipula desde la consola del navegador.

**Decisión:** al crear el intento se guarda `expires_at` calculado en el servidor. Cada respuesta se valida contra ese instante; el navegador consulta el tiempo restante cada 15 segundos y el reloj visible es solo informativo. Un intento vencido se cierra y se califica con lo respondido, aunque el estudiante nunca vuelva a abrir la página.

---

## 7. Responder dos veces la misma pregunta es imposible por diseño

**Decisión:** `student_answers` tiene `UNIQUE(attempt_question_id)` y las respuestas entran con `INSERT IGNORE`. La calificación no depende de que la validación en PHP llegue primero.

**Por qué:** con conexiones lentas, los reenvíos son normales. Una validación "¿ya respondió?" seguida de un `INSERT` tiene una ventana de carrera entre ambas consultas; una restricción del motor no.

---

## 8. El canje es una sola transacción con bloqueo

**Riesgo:** dos canjes simultáneos de la última unidad. Con lecturas sin bloqueo, ambos ven `stock = 1` y ambos proceden.

**Decisión:** dentro de una transacción se bloquea el saldo (`SELECT ... FOR UPDATE`), se bloquea la recompensa, se descuenta el stock con la condición `stock > 0` en el propio `UPDATE`, se registra la transacción de puntos y se crea el canje con una `idempotency_key` única. Cancelar un canje devuelve puntos y repone stock en la misma forma atómica.

**Consecuencia:** no hay sobreventa ni saldos negativos, ni siquiera con doble clic o dos pestañas abiertas.

---

## 9. Tipos de pregunta como catálogo

El requerimiento pide empezar con opción múltiple pero poder crecer. En lugar de un `ENUM`, existe la tabla `question_types` con un catálogo (verdadero/falso, emparejar, ordenar, respuesta corta...) donde solo opción múltiple está activa. El motor de intentos trabaja sobre el snapshot genérico, así que agregar un tipo nuevo es implementar su forma de calificar, no rehacer el flujo.

---

## 10. Los periodos son configurables

El requerimiento advierte explícitamente que no se asuma "quimestre". `academic_periods` guarda nombre libre, orden, fechas y estado. La institución define quimestres, trimestres, parciales o lo que use; el sistema no tiene ningún término académico incrustado en el código.

---

## 11. Privacidad de menores en los rankings

Los estudiantes son menores de edad. La configuración define cómo se los nombra en los rankings públicos: nombre e inicial del apellido (predeterminado), alias elegido por el estudiante, o nombre completo. La cédula **nunca** aparece en pantallas de listado ni en rankings, aunque sea el usuario de acceso. Los rankings se pueden desactivar por completo.

---

## 12. `level_results` como consolidado

Recalcular "el mejor intento de cada estudiante en cada nivel" con agregaciones sobre `student_attempts` funciona con 50 estudiantes y se degrada con 2000. `level_results` guarda el resultado vigente según la política del nivel (mejor calificación, mayor puntaje o último intento) y se refresca al cerrar cada intento. Las consultas de desbloqueo, avance y reportes leen de ahí.

---

## 13. Autorización en el servidor, no en la interfaz

Cada ruta declara sus middlewares y cada acción vuelve a verificar la propiedad del recurso. Ocultar un botón no protege nada: cambiar el `id` en la URL es la prueba más básica que hará cualquier estudiante curioso. Por eso el docente valida pertenencia al distributivo y el estudiante valida pertenencia del intento **en cada operación**, no solo al pintar el menú.

---

## 14. Eliminación lógica en todo lo que tenga historia

Cursos, materias, cartillas, niveles, preguntas, estudiantes y docentes se desactivan; no se borran. Un `DELETE` real sobre un nivel se llevaría por delante intentos, respuestas y notas de estudiantes que ya rindieron. La eliminación lógica conserva el registro académico y permite revertir un error de operación.

---

## Riesgos conocidos y trabajo pendiente

| Tema | Situación |
|---|---|
| PDF | Se genera HTML imprimible y se guarda como PDF desde el navegador. Para PDF nativo haría falta una librería sin Composer (mPDF/TCPDF copiada a mano). |
| Excel | Se exporta CSV con BOM UTF-8 y protección contra inyección de fórmulas. XLSX nativo requeriría librería adicional. |
| Insignias y XP | Las tablas existen y están sembradas; la asignación automática por reglas queda para una fase siguiente. |
| API | No hay endpoints públicos. El router ya soporta prefijos y middlewares para montar `/api/v1` sin refactor. |
| Cierre de intentos | Se cierran al reingresar o mediante tarea programada; sin tarea, un intento abandonado queda abierto hasta la siguiente visita. |
| Notificaciones | Internas dentro del sistema. No hay correo ni push. |
| IA | Opcional y apagada por omisión. Ninguna funcionalidad del sistema depende de ella. |
