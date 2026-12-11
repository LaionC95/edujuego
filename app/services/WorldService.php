<?php
/**
 * Reglas de negocio de EduJuego World.
 *
 * Principio rector: el cliente PIDE, el servidor DECIDE. Ninguna
 * recompensa, XP ni progreso proviene del navegador. El mundo 3D lee y
 * muestra datos que ya calculan los servicios academicos existentes.
 */
namespace App\Services;

use App\Core\AppException;
use App\Repositories\RankingRepository;
use App\Repositories\StudentRepository;
use App\Repositories\WorldRepository;

class WorldService
{
    /** Limite del mapa en metros desde el centro. */
    const MAP_LIMIT = 45.0;

    /** Velocidad maxima admitida, en metros por segundo. */
    const MAX_SPEED = 12.0;

    /**
     * Rangos de progresion.
     *
     * Se llaman RANGO y no "nivel" a proposito: en EduJuego un nivel es
     * una unidad de evaluacion. Reutilizar la palabra generaria
     * ambiguedad permanente entre docentes, estudiantes y codigo.
     */
    private static $ranks = array(
        array('code' => 'novato',     'name' => 'Novato',            'xp' => 0),
        array('code' => 'explorador', 'name' => 'Explorador',        'xp' => 100),
        array('code' => 'aprendiz',   'name' => 'Aprendiz',          'xp' => 300),
        array('code' => 'estudioso',  'name' => 'Estudioso',         'xp' => 600),
        array('code' => 'erudito',    'name' => 'Erudito',           'xp' => 1000),
        array('code' => 'maestro',    'name' => 'Maestro',           'xp' => 1600),
        array('code' => 'sabio',      'name' => 'Sabio de Ejemplo','xp' => 2500),
    );

    private $world;
    private $students;

    public function __construct()
    {
        $this->world = new WorldRepository();
        $this->students = new StudentRepository();
    }

    // ---------------------------------------------------------------
    // Entrada al mundo
    // ---------------------------------------------------------------

    /**
     * Estado inicial completo. Se llama una vez al cargar la pantalla.
     * @throws AppException
     */
    public function bootstrap($studentId)
    {
        if (!SettingsService::bool('world_enabled', true)) {
            throw new AppException('EduJuego World no esta disponible en este momento.');
        }

        $ttl = (int) SettingsService::get('world_presence_ttl', 20);
        $max = (int) SettingsService::get('world_max_players', 40);

        $this->world->purgeStale($ttl);

        $student = $this->students->findDetailed($studentId);
        if (!$student) {
            throw new AppException('No encontramos tu ficha de estudiante.');
        }

        // Aforo: mejor un mensaje claro que un mundo inutilizable.
        if ($this->world->onlineCount($ttl) >= $max && !$this->world->currentPresence($studentId)) {
            throw new AppException('El mundo esta lleno en este momento. Intenta en unos minutos.');
        }

        $player = $this->world->findPlayer($studentId);
        if (!$player) {
            $player = $this->world->createPlayer($studentId, '#4FC3F7', $this->colorFromId($studentId));
        } else {
            $this->world->createPlayer($studentId, $player['avatar_color'], $player['avatar_shirt']);
        }

        $name = $this->displayName($student);

        $this->world->enter($studentId, array(
            'display_name' => $name,
            'course_name'  => $student['course_name'],
            'zone_code'    => 'plaza',
            'pos_x'        => 0,
            'pos_y'        => 0,
            'pos_z'        => 8,
            'rot_y'        => 0,
            'avatar_color' => $player['avatar_color'],
            'avatar_shirt' => $player['avatar_shirt'],
        ));

        $this->world->track($studentId, 'entrada', null, 'plaza');

        return array(
            'player'  => $this->profile($studentId, $student, $player, $name),
            'zones'   => $this->world->zones(),
            'phrases' => $this->world->phrases(),
            'config'  => array(
                'sync_hz'       => max(1, min(10, (int) SettingsService::get('world_sync_hz', 4))),
                'presence_ttl'  => $ttl,
                'chat_cooldown' => (int) SettingsService::get('world_chat_cooldown', 3),
                'map_limit'     => self::MAP_LIMIT,
            ),
        );
    }

    public function leave($studentId)
    {
        $this->world->leave($studentId);
        $this->world->track($studentId, 'salida');
    }

    // ---------------------------------------------------------------
    // Sincronizacion
    // ---------------------------------------------------------------

    /**
     * Recibe la posicion del jugador y devuelve la de los demas.
     *
     * La posicion recibida se VALIDA: limites del mapa y velocidad
     * maxima respecto a la ultima conocida. No es un anticheat serio
     * -no lo necesita un juego sin competencia-, pero evita que alguien
     * se teletransporte o se salga del campus con la consola abierta.
     */
    public function sync($studentId, array $input)
    {
        $ttl = (int) SettingsService::get('world_presence_ttl', 20);
        $previous = $this->world->currentPresence($studentId);

        if (!$previous) {
            throw new AppException('Tu sesion en el mundo expiro. Vuelve a entrar.', 409);
        }

        $x = $this->clamp((float) $input['x'], -self::MAP_LIMIT, self::MAP_LIMIT);
        $y = $this->clamp((float) $input['y'], -5, 30);
        $z = $this->clamp((float) $input['z'], -self::MAP_LIMIT, self::MAP_LIMIT);

        $elapsed = max(0.05, time() - strtotime($previous['updated_at']));
        $distance = sqrt(pow($x - (float) $previous['pos_x'], 2) + pow($z - (float) $previous['pos_z'], 2));
        $maxDistance = self::MAX_SPEED * min(5.0, $elapsed) + 2.0;

        if ($distance > $maxDistance) {
            // Movimiento imposible: se conserva la posicion anterior.
            $x = (float) $previous['pos_x'];
            $z = (float) $previous['pos_z'];
        }

        $zone = $this->zoneAt($x, $z);

        $this->world->updatePosition($studentId, array(
            'pos_x'     => $x,
            'pos_y'     => $y,
            'pos_z'     => $z,
            'rot_y'     => (float) $input['rot'],
            'state'     => in_array($input['state'], array('idle', 'walk', 'run'), true) ? $input['state'] : 'idle',
            'zone_code' => $zone,
        ));

        // Solo al CAMBIAR de zona: telemetria y ultima posicion conocida.
        // En movimiento normal no se paga ninguna escritura extra.
        if ($previous['zone_code'] !== $zone) {
            $this->world->track($studentId, 'zona', null, $zone);
            $this->world->touchPlayer($studentId, $zone, $x, $z);
        }

        // Limpieza de presencias fantasma, de vez en cuando.
        $this->world->purgeStaleSometimes($ttl);

        $others = $this->world->othersOnline($studentId, $ttl);
        $players = array();
        foreach ($others as $row) {
            $players[] = array(
                'id'     => (int) $row['student_id'],
                'name'   => $row['display_name'],
                'course' => $row['course_name'],
                'x'      => round((float) $row['pos_x'], 2),
                'y'      => round((float) $row['pos_y'], 2),
                'z'      => round((float) $row['pos_z'], 2),
                'rot'    => round((float) $row['rot_y'], 3),
                'state'  => $row['state'],
                'color'  => $row['avatar_color'],
                'shirt'  => $row['avatar_shirt'],
                // La frase solo viaja si es reciente: evita globos zombis.
                'phrase' => ($row['phrase_id'] && $row['phrase_ts'] && (time() - (int) $row['phrase_ts']) <= 6)
                    ? (int) $row['phrase_id'] : null,
            );
        }

        return array(
            'zone'    => $zone,
            'players' => $players,
            // Se deriva de la lista ya consultada en vez de lanzar un
            // COUNT aparte: una consulta menos en el endpoint que mas
            // veces se ejecuta. El +1 es el propio jugador.
            'online'  => count($players) + 1,
            'server'  => time(),
        );
    }

    // ---------------------------------------------------------------
    // Chat
    // ---------------------------------------------------------------

    /** El cliente envia un ID de frase, jamas texto libre. */
    public function say($studentId, $phraseId, $x, $z)
    {
        if (!$this->world->phraseExists($phraseId)) {
            throw new AppException('Esa frase no esta disponible.');
        }

        $cooldown = (int) SettingsService::get('world_chat_cooldown', 3);
        $last = $this->world->lastPhraseAt($studentId);
        if ($last && (time() - (int) $last) < $cooldown) {
            throw new AppException('Espera un momento antes de volver a hablar.', 429);
        }

        $zone = $this->zoneAt((float) $x, (float) $z);
        $this->world->saySomething($studentId, $phraseId, $zone, $x, $z);

        return array('ok' => true);
    }

    // ---------------------------------------------------------------
    // Perfil, XP y rango
    // ---------------------------------------------------------------

    public function profile($studentId, array $student = null, array $player = null, $name = null)
    {
        if ($student === null) {
            $student = $this->students->findDetailed($studentId);
        }
        if ($player === null) {
            $player = $this->world->findPlayer($studentId);
        }

        $xp = $this->world->experience($studentId);
        $rank = $this->rankFor($xp);

        return array(
            'id'        => (int) $studentId,
            'name'      => $name !== null ? $name : $this->displayName($student),
            'course'    => $student ? $student['course_name'] : null,
            'coins'     => (int) ($student ? $student['points_balance'] : 0),
            'xp'        => $xp,
            'rank'      => $rank,
            'levels'    => $this->world->completedLevels($studentId),
            'badges'    => $this->world->badges($studentId),
            'position'  => ($student && $student['course_id'])
                ? (new RankingRepository())->positionInCourse($studentId, (int) $student['course_id'])
                : null,
            'color'     => $player ? $player['avatar_color'] : '#4FC3F7',
            'shirt'     => $player ? $player['avatar_shirt'] : '#0B5ED7',
        );
    }

    /** Rango actual, siguiente y progreso hacia el. */
    public function rankFor($xp)
    {
        $xp = (int) $xp;
        $current = self::$ranks[0];
        $next = null;

        foreach (self::$ranks as $index => $rank) {
            if ($xp >= $rank['xp']) {
                $current = $rank;
                $next = isset(self::$ranks[$index + 1]) ? self::$ranks[$index + 1] : null;
            }
        }

        $progress = 100;
        if ($next) {
            $span = $next['xp'] - $current['xp'];
            $progress = $span > 0 ? (int) round((($xp - $current['xp']) / $span) * 100) : 0;
        }

        return array(
            'code'      => $current['code'],
            'name'      => $current['name'],
            'index'     => $this->rankIndex($current['code']) + 1,
            'total'     => count(self::$ranks),
            'next_name' => $next ? $next['name'] : null,
            'next_xp'   => $next ? $next['xp'] : null,
            'progress'  => max(0, min(100, $progress)),
        );
    }

    // ---------------------------------------------------------------
    // Apoyo
    // ---------------------------------------------------------------

    /**
     * Nombre visible. Respeta la MISMA politica de privacidad que los
     * rankings: son menores de edad y la configuracion institucional
     * decide cuanto se expone.
     */
    private function displayName(array $student = null)
    {
        if (!$student) {
            return 'Estudiante';
        }
        return display_student_name(
            $student['first_name'],
            $student['last_name'],
            isset($student['alias']) ? $student['alias'] : null
        );
    }

    /** Zona en la que cae un punto del mapa. */
    private function zoneAt($x, $z)
    {
        foreach ($this->world->zones() as $zone) {
            if ($zone['code'] === 'plaza') {
                continue;
            }
            $halfX = ((float) $zone['size_x'] / 2) + 1.5;
            $halfZ = ((float) $zone['size_z'] / 2) + 1.5;
            if (abs($x - (float) $zone['center_x']) <= $halfX
                && abs($z - (float) $zone['center_z']) <= $halfZ) {
                return $zone['code'];
            }
        }
        return 'plaza';
    }

    private function rankIndex($code)
    {
        foreach (self::$ranks as $index => $rank) {
            if ($rank['code'] === $code) {
                return $index;
            }
        }
        return 0;
    }

    private function clamp($value, $min, $max)
    {
        return max($min, min($max, $value));
    }

    /** Color estable por estudiante: mismo alumno, misma camiseta. */
    private function colorFromId($studentId)
    {
        $palette = array('#0B5ED7', '#E8453C', '#2E9E5B', '#F2A227', '#7B4FC3', '#0277BD', '#C2185B');
        return $palette[(int) $studentId % count($palette)];
    }
}
