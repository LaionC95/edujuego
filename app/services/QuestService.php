<?php
/**
 * Misiones de EduJuego World.
 *
 * Principio central: la mision NO evalua, NO califica y NO decide si
 * alguien aprobo. Todo eso lo hace el motor academico existente. Este
 * servicio LEE el resultado que dejo el motor y lo traduce a lenguaje de
 * videojuego.
 *
 * Consecuencia practica: es imposible que el mundo altere una nota,
 * porque no tiene ninguna ruta de escritura hacia las tablas
 * academicas.
 */
namespace App\Services;

use App\Core\AppException;
use App\Core\Database;
use App\Repositories\QuestRepository;
use App\Repositories\WorldRepository;

class QuestService
{
    /** Estados de una mision, tal y como los ve el estudiante. */
    const BLOQUEADA    = 'bloqueada';
    const DISPONIBLE   = 'disponible';
    const EN_PROGRESO  = 'en_progreso';
    const COMPLETADA   = 'completada';
    const NO_SUPERADA  = 'no_superada';

    private $quests;
    private $world;

    public function __construct()
    {
        $this->quests = new QuestRepository();
        $this->world = new WorldRepository();
    }

    // -----------------------------------------------------------------
    // Consulta
    // -----------------------------------------------------------------

    public function npcs()
    {
        return $this->quests->npcs();
    }

    /** Todas las misiones del estudiante con su estado ya resuelto. */
    public function forStudent($studentId)
    {
        $rows = $this->quests->forStudent($studentId);
        $list = array();

        foreach ($rows as $row) {
            $state = $this->resolveState($row);

            $list[] = array(
                'id'          => (int) $row['id'],
                'code'        => $row['code'],
                'title'       => $row['title'],
                'summary'     => $row['summary'],
                'description' => $row['description'],
                'type'        => $row['type'],
                'difficulty'  => $row['difficulty'],
                'zone'        => $row['zone_code'],
                'npc_id'      => $row['npc_id'] ? (int) $row['npc_id'] : null,
                'npc_name'    => $row['npc_name'],
                'state'       => $state,
                'level'       => $row['level_id'] ? array(
                    'id'        => (int) $row['level_id'],
                    'name'      => $row['level_name'],
                    'subject'   => $row['subject_name'],
                    'questions' => (int) $row['question_count'],
                    'minutes'   => (int) round($row['time_limit_seconds'] / 60),
                    'max_score' => (float) $row['level_max_score'],
                ) : null,
                'reward'      => array(
                    'bonus_points' => (int) $row['bonus_points'],
                    'badge'        => $row['badge_code'],
                ),
                'result'      => $row['best_score'] !== null ? array(
                    'score'     => (float) $row['best_score'],
                    'max_score' => (float) $row['best_max_score'],
                    'attempts'  => (int) $row['attempts_used'],
                ) : null,
                'locked_reason' => $state === self::BLOQUEADA ? $this->lockReason($row) : null,
            );
        }

        return $list;
    }

    /**
     * Estado de una mision.
     *
     * Se deriva, no se almacena. Guardar "completada" como dato suelto
     * abriria la puerta a que el mundo y el motor academico dijeran
     * cosas distintas sobre el mismo intento.
     */
    private function resolveState(array $row)
    {
        // Encadenamiento: la mision previa debe estar completada.
        if ($row['requires_quest_id'] && $row['required_status'] !== 'completada') {
            return self::BLOQUEADA;
        }

        // Sin nivel asociado: narrativa pura.
        if (!$row['level_id']) {
            return $row['quest_status'] === 'completada' ? self::COMPLETADA : self::DISPONIBLE;
        }

        $hasResult = $row['best_score'] !== null;

        if ($hasResult) {
            if ($this->passes($row)) {
                return self::COMPLETADA;
            }
            // Hay resultado pero no alcanza. Sigue siendo reintentable
            // si el NIVEL lo permite: esa regla es del motor academico,
            // no de la mision.
            return self::NO_SUPERADA;
        }

        if ($row['quest_status'] === 'aceptada') {
            return self::EN_PROGRESO;
        }

        return self::DISPONIBLE;
    }

    /**
     * ¿Se considera superada?
     *
     * Por omision manda el motor academico (`level_results.completed`).
     * Solo si la mision define `min_score` se aplica una exigencia
     * adicional, y siempre POR ENCIMA de la del nivel, nunca por
     * debajo: una mision no puede aprobar a quien el nivel reprobo.
     */
    private function passes(array $row)
    {
        $completed = (int) $row['level_completed'] === 1;

        if ($row['min_score'] === null) {
            return $completed;
        }

        return $completed && (float) $row['best_score'] >= (float) $row['min_score'];
    }

    private function lockReason(array $row)
    {
        if ($row['requires_quest_id']) {
            return 'Completa primero la mision anterior.';
        }
        return 'Todavia no esta disponible.';
    }

    // -----------------------------------------------------------------
    // Aceptar
    // -----------------------------------------------------------------

    /**
     * Aceptar una mision. No otorga nada: solo registra la intencion.
     * @throws AppException
     */
    public function accept($studentId, $questId)
    {
        $quest = $this->quests->findQuest($questId);
        if (!$quest) {
            throw new AppException('Esa mision no existe o no esta disponible.');
        }

        // Se recalcula el estado con los mismos datos que ve el
        // estudiante: aceptar una mision bloqueada no puede colarse por
        // una peticion directa.
        $current = $this->findInList($studentId, $questId);
        if (!$current) {
            throw new AppException('Esa mision no esta disponible para ti.');
        }
        if ($current['state'] === self::BLOQUEADA) {
            throw new AppException($current['locked_reason'] ?: 'Esta mision esta bloqueada.');
        }
        if ($current['state'] === self::COMPLETADA) {
            throw new AppException('Ya completaste esta mision.');
        }

        $this->quests->accept($studentId, $questId);
        $this->world->track($studentId, 'mision_aceptada', $quest['code'], $quest['zone_code'], (int) $questId);

        return $this->findInList($studentId, $questId);
    }

    // -----------------------------------------------------------------
    // Completar
    // -----------------------------------------------------------------

    /**
     * Comprueba si una mision quedo superada y, en su caso, entrega el
     * bono. Se invoca al volver de la evaluacion.
     *
     * El cliente NO dice "he completado la mision, dame la recompensa".
     * Dice "revisa la mision X", y el servidor decide leyendo el
     * resultado que dejo el motor academico.
     *
     * @throws AppException
     */
    public function claim($studentId, $questId)
    {
        $quest = $this->quests->findQuest($questId);
        if (!$quest) {
            throw new AppException('Esa mision no existe.');
        }

        $current = $this->findInList($studentId, $questId);
        if (!$current) {
            throw new AppException('Esa mision no esta disponible para ti.');
        }

        $response = array(
            'quest'   => $current,
            'granted' => array('points' => 0, 'badge' => null),
        );

        if ($current['state'] === self::NO_SUPERADA) {
            $this->quests->markFailed($studentId, $questId);
            $response['outcome'] = self::NO_SUPERADA;
            return $response;
        }

        if ($current['state'] !== self::COMPLETADA) {
            $response['outcome'] = $current['state'];
            return $response;
        }

        // --- Superada: entrega del bono, una sola vez ---------------

        $state = $this->quests->state($studentId, $questId);
        $alreadyGranted = $state && (int) $state['reward_granted'] === 1;

        $result = $quest['level_id']
            ? $this->quests->levelResult($studentId, (int) $quest['level_id'])
            : null;
        $attemptId = $result ? $result['best_attempt_id'] : null;

        if (!$alreadyGranted) {
            $granted = Database::transaction(function () use ($studentId, $quest, $questId) {
                $awarded = array('points' => 0, 'badge' => null);

                if ((int) $quest['bonus_points'] > 0) {
                    // La idempotencia REAL la garantiza el indice
                    // UNIQUE(source, reference_type, reference_id) de
                    // points_transactions: si esta operacion se repite,
                    // la segunda no inserta nada.
                    $transactionId = (new PointsService())->record(
                        $studentId,
                        (int) $quest['bonus_points'],
                        'bonus',
                        'Mision: ' . $quest['title'],
                        'world_quest',
                        (int) $questId
                    );
                    if ($transactionId) {
                        $awarded['points'] = (int) $quest['bonus_points'];
                    }
                }

                if (!empty($quest['badge_code'])) {
                    $badge = $this->quests->findBadge($quest['badge_code']);
                    if ($badge && !$this->quests->hasBadge($studentId, (int) $badge['id'])) {
                        $this->quests->awardBadge($studentId, (int) $badge['id']);
                        $awarded['badge'] = array(
                            'code' => $badge['code'],
                            'name' => $badge['name'],
                            'icon' => $badge['icon'],
                        );
                    }
                }

                return $awarded;
            });

            $response['granted'] = $granted;
        }

        $this->quests->markCompleted($studentId, $questId, $attemptId, true);
        $this->awardProgressBadges($studentId, $response);

        $this->world->track($studentId, 'mision_completada', $quest['code'], $quest['zone_code'], (int) $questId);

        if ($quest['level_id']) {
            (new NotificationService())->toStudent(
                $studentId,
                'Mision completada',
                'Superaste "' . $quest['title'] . '".',
                'exito',
                '/estudiante/mundo',
                'fa-flag-checkered'
            );
        }

        $response['outcome'] = self::COMPLETADA;
        $response['quest'] = $this->findInList($studentId, $questId);
        $response['result'] = $result ? array(
            'score'     => (float) $result['score'],
            'max_score' => (float) $result['max_score'],
            'points'    => (int) $result['points_earned'],
        ) : null;

        return $response;
    }

    /**
     * Insignias por cantidad de misiones. Se apoya en la tabla badges
     * existente y en su campo rule_value: no hay un sistema de logros
     * paralelo.
     */
    private function awardProgressBadges($studentId, array &$response)
    {
        $completed = $this->quests->completedCount($studentId);

        foreach (array('primera_mision' => 1, 'cinco_misiones' => 5) as $code => $needed) {
            if ($completed < $needed) {
                continue;
            }
            $badge = $this->quests->findBadge($code);
            if ($badge && !$this->quests->hasBadge($studentId, (int) $badge['id'])) {
                $this->quests->awardBadge($studentId, (int) $badge['id']);
                if (empty($response['granted']['badge'])) {
                    $response['granted']['badge'] = array(
                        'code' => $badge['code'],
                        'name' => $badge['name'],
                        'icon' => $badge['icon'],
                    );
                }
            }
        }
    }

    // =================================================================
    // ADMINISTRACION (panel docente)
    //
    // Toda la validacion vive aqui. El controlador solo traduce la
    // peticion HTTP y muestra el resultado.
    // =================================================================

    public function listForTeacher($teacherId, $isSupervisor = false)
    {
        $rows = $this->quests->forTeacher($teacherId, $isSupervisor);
        $list = array();

        foreach ($rows as $row) {
            $list[] = $row + array('display_status' => $this->displayStatus($row));
        }
        return $list;
    }

    /**
     * Estado tal y como lo entiende un docente.
     *
     * "Programada" y "Caducada" no son estados almacenados: se derivan
     * de las fechas. Guardarlos como dato obligaria a un proceso que
     * los actualizara cada dia, y ese proceso podria fallar.
     */
    public function displayStatus(array $quest)
    {
        if ($quest['status'] === 'borrador')  { return 'borrador'; }
        if ($quest['status'] === 'inactivo')  { return 'desactivada'; }

        $now = time();
        if (!empty($quest['starts_at']) && strtotime($quest['starts_at']) > $now) {
            return 'programada';
        }
        if (!empty($quest['ends_at']) && strtotime($quest['ends_at']) < $now) {
            return 'caducada';
        }
        return 'publicada';
    }

    /** Datos para el formulario: niveles, NPCs, insignias y cadena. */
    public function formOptions($teacherId, $exceptQuestId = null, $isSupervisor = false)
    {
        return array(
            'levels'  => $this->quests->levelsForTeacher($teacherId, $isSupervisor),
            'npcs'    => $this->quests->npcOptions(),
            'badges'  => $this->quests->badgeOptions(),
            'chain'   => $this->quests->chainCandidates($teacherId, $exceptQuestId, $isSupervisor),
        );
    }

    /**
     * Mision del docente, comprobando propiedad.
     * @throws AppException
     */
    public function findOwned($questId, $teacherId, $isSupervisor = false)
    {
        $quest = $this->quests->findForAdmin($questId);
        if (!$quest) {
            throw new AppException('Esa mision no existe.');
        }
        if (!$isSupervisor && (int) $quest['teacher_id'] !== (int) $teacherId) {
            throw new AppException('Esta mision pertenece al distributivo de otro docente.', 403);
        }
        return $quest;
    }

    /**
     * Crear o actualizar. Devuelve el id de la mision.
     *
     * El nivel se valida SIEMPRE contra el distributivo del docente: da
     * igual lo que llegue por POST, si el nivel no es suyo se rechaza.
     *
     * @throws AppException
     */
    public function save(array $input, $teacherId, $userId, $questId = null, $isSupervisor = false)
    {
        $existing = null;
        if ($questId) {
            $existing = $this->findOwned($questId, $teacherId, $isSupervisor);
        }

        $levelId = (int) $input['level_id'];
        $level = $this->requireOwnedLevel($levelId, $teacherId, $isSupervisor);

        $title = trim((string) $input['title']);
        if ($title === '') {
            throw new AppException('El titulo es obligatorio.');
        }
        if (mb_strlen($title) > 120) {
            throw new AppException('El titulo no puede superar los 120 caracteres.');
        }

        $npcId = (int) $input['npc_id'];
        if ($npcId <= 0) {
            throw new AppException('Debes elegir el NPC que ofrecera la mision.');
        }
        $npc = $this->quests->findNpc($npcId);
        if (!$npc) {
            throw new AppException('Ese personaje no existe o no esta activo.');
        }

        $bonus = (int) $input['bonus_points'];
        if ($bonus < 0 || $bonus > 5000) {
            throw new AppException('El bono debe estar entre 0 y 5000 puntos.');
        }

        $difficulty = in_array($input['difficulty'], array('facil', 'media', 'dificil'), true)
            ? $input['difficulty'] : 'media';

        $type = in_array($input['type'], array('principal', 'secundaria', 'evento'), true)
            ? $input['type'] : 'principal';

        // --- Puntaje minimo -------------------------------------------
        //
        // Se captura en porcentaje porque es como razona un docente, y
        // se guarda en la escala del nivel, que es la que usa el motor
        // academico al comparar.
        $minScore = null;
        $percent = trim((string) $input['min_score_percent']);
        if ($percent !== '') {
            $percent = (float) $percent;
            if ($percent < 0 || $percent > 100) {
                throw new AppException('El puntaje minimo debe estar entre 0 y 100 por ciento.');
            }
            if ($percent > 0) {
                $minScore = round(((float) $level['max_score'] * $percent) / 100, 2);
            }
        }

        // --- Fechas ----------------------------------------------------
        $startsAt = $this->parseDate($input['starts_at']);
        $endsAt   = $this->parseDate($input['ends_at']);

        if ($startsAt && $endsAt && strtotime($endsAt) <= strtotime($startsAt)) {
            throw new AppException('La fecha de fin debe ser posterior a la de inicio.');
        }

        // --- Insignia --------------------------------------------------
        $badgeCode = trim((string) $input['badge_code']);
        if ($badgeCode !== '') {
            $badge = $this->quests->findBadge($badgeCode);
            if (!$badge) {
                throw new AppException('Esa insignia no existe.');
            }
        } else {
            $badgeCode = null;
        }

        // --- Encadenamiento --------------------------------------------
        $requires = (int) $input['requires_quest_id'];
        if ($requires > 0) {
            if ($questId && $requires === (int) $questId) {
                throw new AppException('Una mision no puede depender de si misma.');
            }
            // El requisito debe ser tambien del docente: si no, podria
            // encadenar su mision a una ajena y verla en su panel.
            $this->findOwned($requires, $teacherId, $isSupervisor);

            if ($questId && $this->wouldCycle((int) $questId, $requires)) {
                throw new AppException('Ese encadenamiento crea un ciclo: '
                    . 'la mision terminaria dependiendo de si misma.');
            }
        } else {
            $requires = null;
        }

        $data = array(
            'title'             => $title,
            'summary'           => mb_substr(trim((string) $input['summary']), 0, 255),
            'description'       => trim((string) $input['description']),
            'npc_id'            => $npcId,
            'zone_code'         => $npc['zone_code'],
            'level_id'          => $levelId,
            'type'              => $type,
            'difficulty'        => $difficulty,
            'bonus_points'      => $bonus,
            'badge_code'        => $badgeCode,
            'min_score'         => $minScore,
            'requires_quest_id' => $requires,
            'starts_at'         => $startsAt,
            'ends_at'           => $endsAt,
            'sort_order'        => (int) $input['sort_order'],
        );

        if ($existing) {
            $this->quests->updateQuest($questId, $data);
            AuditService::log('editar', 'misiones', 'Mision #' . $questId . ' "' . $title . '"',
                'world_quest', $questId);
            return (int) $questId;
        }

        $data['code'] = $this->buildCode($title);
        $data['status'] = 'borrador';   // se publica en un paso aparte
        $data['created_by'] = $userId ? (int) $userId : null;

        $newId = $this->quests->insertQuest($data);
        AuditService::log('crear', 'misiones', 'Mision "' . $title . '"', 'world_quest', $newId);
        return (int) $newId;
    }

    /**
     * Publicar. Aqui se concentran las comprobaciones que no tienen
     * sentido mientras la mision es un borrador.
     * @throws AppException
     */
    public function publish($questId, $teacherId, $isSupervisor = false)
    {
        $quest = $this->findOwned($questId, $teacherId, $isSupervisor);
        $errors = $this->publishErrors($quest);

        if ($errors) {
            throw new AppException('No se puede publicar: ' . implode(' ', $errors));
        }

        $this->quests->setStatus($questId, 'activo');
        AuditService::log('publicar', 'misiones', 'Mision #' . $questId, 'world_quest', $questId);
        return true;
    }

    /** Motivos por los que una mision no se puede publicar. */
    public function publishErrors(array $quest)
    {
        $errors = array();

        if (trim((string) $quest['title']) === '') {
            $errors[] = 'Falta el titulo.';
        }
        if (!$quest['level_id']) {
            $errors[] = 'Falta la evaluacion asociada.';
        } elseif (!in_array($quest['level_status'], array('activo', 'publicado'), true)) {
            $errors[] = 'La evaluacion "' . $quest['level_name']
                . '" no esta publicada: los estudiantes no podrian abrirla.';
        }
        if (!$quest['npc_id']) {
            $errors[] = 'Falta el personaje que la ofrecera.';
        }
        if ($quest['ends_at'] && strtotime($quest['ends_at']) < time()) {
            $errors[] = 'La fecha de fin ya paso.';
        }
        if ($quest['requires_quest_id']
            && $this->wouldCycle((int) $quest['id'], (int) $quest['requires_quest_id'])) {
            $errors[] = 'El encadenamiento forma un ciclo.';
        }

        return $errors;
    }

    /** @throws AppException */
    public function deactivate($questId, $teacherId, $isSupervisor = false)
    {
        $this->findOwned($questId, $teacherId, $isSupervisor);
        $this->quests->setStatus($questId, 'inactivo');
        AuditService::log('desactivar', 'misiones', 'Mision #' . $questId, 'world_quest', $questId);

        // El progreso NO se borra: si la mision vuelve a publicarse, los
        // estudiantes que ya la completaron la siguen viendo completada.
        return $this->quests->questUsage($questId);
    }

    /** @throws AppException */
    public function toDraft($questId, $teacherId, $isSupervisor = false)
    {
        $this->findOwned($questId, $teacherId, $isSupervisor);
        $this->quests->setStatus($questId, 'borrador');
        return true;
    }

    /**
     * Detecta ciclos recorriendo la cadena hacia arriba.
     *
     * Si al seguir los requisitos de $requiredId se vuelve a
     * $questId, publicar dejaria una cadena que nadie podria completar.
     * El limite de saltos protege ademas de un ciclo ya existente en
     * datos.
     */
    public function wouldCycle($questId, $requiredId)
    {
        $current = (int) $requiredId;
        $visited = array();

        for ($hops = 0; $hops < 50 && $current; $hops++) {
            if ($current === (int) $questId) {
                return true;
            }
            if (isset($visited[$current])) {
                return true;   // ciclo preexistente
            }
            $visited[$current] = true;
            $current = $this->quests->requiredQuestId($current);
        }

        return false;
    }

    /** Vista previa: la mision tal y como la vera el estudiante. */
    public function preview($questId, $teacherId, $isSupervisor = false)
    {
        $quest = $this->findOwned($questId, $teacherId, $isSupervisor);
        $npc = $quest['npc_id'] ? $this->quests->findNpc((int) $quest['npc_id']) : null;
        $badge = $quest['badge_code'] ? $this->quests->findBadge($quest['badge_code']) : null;

        return array(
            'quest' => $quest,
            'npc'   => $npc,
            'badge' => $badge,
            'errors' => $this->publishErrors($quest),
        );
    }

    // ----------------------- Apoyo de administracion ------------------

    /** @throws AppException */
    private function requireOwnedLevel($levelId, $teacherId, $isSupervisor)
    {
        if ($levelId <= 0) {
            throw new AppException('Debes elegir la evaluacion que sera la mision.');
        }

        $level = Database::selectOne(
            'SELECT l.id, l.name, l.max_score, l.status, l.question_count,
                    ta.teacher_id
             FROM levels l
             INNER JOIN subject_cards sc ON sc.id = l.subject_card_id
             INNER JOIN teacher_assignments ta ON ta.id = sc.teacher_assignment_id
             WHERE l.id = ? LIMIT 1',
            array((int) $levelId)
        );

        if (!$level) {
            throw new AppException('Esa evaluacion no existe.');
        }

        // NO se confia en el id que llega del navegador: se comprueba
        // contra el distributivo, igual que en el resto del area docente.
        if (!$isSupervisor && (int) $level['teacher_id'] !== (int) $teacherId) {
            throw new AppException('Esa evaluacion no pertenece a tu distributivo.', 403);
        }

        return $level;
    }

    private function parseDate($value)
    {
        $value = trim((string) $value);
        if ($value === '') {
            return null;
        }
        $value = str_replace('T', ' ', $value);
        if (strlen($value) === 16) {
            $value .= ':00';
        }
        return strtotime($value) ? $value : null;
    }

    /** Codigo unico legible, derivado del titulo. */
    private function buildCode($title)
    {
        $base = strtolower(trim($title));
        $base = strtr($base, array('á'=>'a','é'=>'e','í'=>'i','ó'=>'o','ú'=>'u','ñ'=>'n','ü'=>'u'));
        $base = preg_replace('/[^a-z0-9]+/', '_', $base);
        $base = trim($base, '_');
        $base = $base === '' ? 'mision' : mb_substr($base, 0, 30);

        $code = $base;
        $suffix = 2;
        while ($this->quests->codeExists($code)) {
            $code = mb_substr($base, 0, 30 - strlen((string) $suffix) - 1) . '_' . $suffix;
            $suffix++;
        }
        return $code;
    }

    // -----------------------------------------------------------------
    // Apoyo
    // -----------------------------------------------------------------

    private function findInList($studentId, $questId)
    {
        foreach ($this->forStudent($studentId) as $quest) {
            if ((int) $quest['id'] === (int) $questId) {
                return $quest;
            }
        }
        return null;
    }
}
