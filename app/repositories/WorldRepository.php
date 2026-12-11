<?php
/**
 * Acceso a datos de EduJuego World.
 * No toca ninguna tabla del sistema academico salvo para LEER.
 */
namespace App\Repositories;

use App\Core\Database;

class WorldRepository
{
    // ------------------------------ Zonas -----------------------------

    /** Caché por peticion: zoneAt() las consulta en cada sincronizacion. */
    private static $zonesCache = null;

    public function zones()
    {
        if (self::$zonesCache !== null) {
            return self::$zonesCache;
        }
        self::$zonesCache = Database::select(
            'SELECT code, name, description, icon, color, center_x, center_z,
                    size_x, size_z, height, action
             FROM world_zones WHERE status = "activo" ORDER BY sort_order'
        );
        return self::$zonesCache;
    }

    // ----------------------------- Jugador ----------------------------

    public function findPlayer($studentId)
    {
        return Database::selectOne(
            'SELECT * FROM world_players WHERE student_id = ? LIMIT 1',
            array((int) $studentId)
        );
    }

    /** Crea el perfil de juego la primera vez que el estudiante entra. */
    public function createPlayer($studentId, $color, $shirt)
    {
        Database::execute(
            'INSERT INTO world_players (student_id, avatar_color, avatar_shirt, last_seen_at, total_visits)
             VALUES (?,?,?,NOW(),1)
             ON DUPLICATE KEY UPDATE last_seen_at = NOW(), total_visits = total_visits + 1',
            array((int) $studentId, $color, $shirt)
        );
        return $this->findPlayer($studentId);
    }

    public function touchPlayer($studentId, $zoneCode, $x, $z)
    {
        Database::execute(
            'UPDATE world_players
             SET last_seen_at = NOW(), last_zone_code = ?, spawn_x = ?, spawn_z = ?
             WHERE student_id = ?',
            array($zoneCode, (float) $x, (float) $z, (int) $studentId)
        );
    }

    public function updateAppearance($studentId, $color, $shirt)
    {
        Database::execute(
            'UPDATE world_players SET avatar_color = ?, avatar_shirt = ? WHERE student_id = ?',
            array($color, $shirt, (int) $studentId)
        );
    }

    // ---------------------------- Presencia ---------------------------

    public function enter($studentId, array $data)
    {
        Database::execute(
            'INSERT INTO world_presence
                (student_id, display_name, course_name, zone_code, pos_x, pos_y, pos_z,
                 rot_y, state, avatar_color, avatar_shirt, joined_at, updated_at)
             VALUES (?,?,?,?,?,?,?,?,?,?,?,NOW(),NOW())
             ON DUPLICATE KEY UPDATE
                display_name = VALUES(display_name),
                course_name  = VALUES(course_name),
                zone_code    = VALUES(zone_code),
                avatar_color = VALUES(avatar_color),
                avatar_shirt = VALUES(avatar_shirt),
                updated_at   = NOW()',
            array(
                (int) $studentId, $data['display_name'], $data['course_name'], $data['zone_code'],
                (float) $data['pos_x'], (float) $data['pos_y'], (float) $data['pos_z'],
                (float) $data['rot_y'], 'idle', $data['avatar_color'], $data['avatar_shirt'],
            )
        );
    }

    public function updatePosition($studentId, array $data)
    {
        Database::execute(
            'UPDATE world_presence
             SET pos_x = ?, pos_y = ?, pos_z = ?, rot_y = ?, state = ?, zone_code = ?, updated_at = NOW()
             WHERE student_id = ?',
            array(
                (float) $data['pos_x'], (float) $data['pos_y'], (float) $data['pos_z'],
                (float) $data['rot_y'], $data['state'], $data['zone_code'], (int) $studentId,
            )
        );
    }

    public function currentPresence($studentId)
    {
        return Database::selectOne(
            'SELECT * FROM world_presence WHERE student_id = ? LIMIT 1',
            array((int) $studentId)
        );
    }

    /**
     * Jugadores conectados distintos del propio. El filtro por
     * updated_at descarta a quien cerro el navegador sin avisar.
     */
    public function othersOnline($studentId, $ttlSeconds)
    {
        // El intervalo va interpolado, no enlazado: PDO envia los
        // parametros como cadena y "INTERVAL '20' SECOND" no es valido
        // en todas las configuraciones de MySQL. El valor es un entero
        // casteado, asi que no hay riesgo de inyeccion.
        $ttl = (int) $ttlSeconds;

        return Database::select(
            'SELECT p.student_id, p.display_name, p.course_name, p.zone_code,
                    p.pos_x, p.pos_y, p.pos_z, p.rot_y, p.state,
                    p.avatar_color, p.avatar_shirt, p.phrase_id,
                    UNIX_TIMESTAMP(p.phrase_at) AS phrase_ts
             FROM world_presence p
             WHERE p.student_id <> ?
               AND p.updated_at >= DATE_SUB(NOW(), INTERVAL ' . $ttl . ' SECOND)
             ORDER BY p.student_id
             LIMIT 60',
            array((int) $studentId)
        );
    }

    public function onlineCount($ttlSeconds)
    {
        $ttl = (int) $ttlSeconds;
        return (int) Database::scalar(
            'SELECT COUNT(*) FROM world_presence
             WHERE updated_at >= DATE_SUB(NOW(), INTERVAL ' . $ttl . ' SECOND)',
            array(), 0
        );
    }

    public function leave($studentId)
    {
        Database::execute('DELETE FROM world_presence WHERE student_id = ?', array((int) $studentId));
    }

    /** Limpieza de fantasmas: navegadores cerrados sin cerrar sesion. */
    /**
     * Limpieza probabilistica: se ejecuta una de cada N veces.
     * Purgar en cada sincronizacion seria un DELETE inutil 100 veces por
     * segundo con 25 jugadores.
     */
    public function purgeStaleSometimes($ttlSeconds, $chance = 40)
    {
        if (mt_rand(1, (int) $chance) === 1) {
            $this->purgeStale($ttlSeconds);
        }
    }

    public function purgeStale($ttlSeconds)
    {
        $ttl = (int) $ttlSeconds * 3;
        return Database::execute(
            'DELETE FROM world_presence WHERE updated_at < DATE_SUB(NOW(), INTERVAL ' . $ttl . ' SECOND)',
            array()
        );
    }

    // ------------------------------ Chat ------------------------------

    public function phrases()
    {
        return Database::select(
            'SELECT id, text, emoji, category FROM world_phrases
             WHERE status = "activo" ORDER BY sort_order, id'
        );
    }

    public function phraseExists($phraseId)
    {
        return (int) Database::scalar(
            'SELECT COUNT(*) FROM world_phrases WHERE id = ? AND status = "activo"',
            array((int) $phraseId), 0
        ) > 0;
    }

    public function lastPhraseAt($studentId)
    {
        return Database::scalar(
            'SELECT UNIX_TIMESTAMP(phrase_at) FROM world_presence WHERE student_id = ?',
            array((int) $studentId), null
        );
    }

    public function saySomething($studentId, $phraseId, $zoneCode, $x, $z)
    {
        Database::execute(
            'UPDATE world_presence SET phrase_id = ?, phrase_at = NOW() WHERE student_id = ?',
            array((int) $phraseId, (int) $studentId)
        );
        Database::execute(
            'INSERT INTO world_chat_events (student_id, phrase_id, zone_code, pos_x, pos_z)
             VALUES (?,?,?,?,?)',
            array((int) $studentId, (int) $phraseId, $zoneCode, (float) $x, (float) $z)
        );
    }

    // ---------------------------- Telemetria --------------------------

    public function track($studentId, $event, $detail = null, $zoneCode = null, $value = null)
    {
        Database::execute(
            'INSERT INTO world_telemetry (student_id, event, detail, zone_code, value_int)
             VALUES (?,?,?,?,?)',
            array($studentId ? (int) $studentId : null, $event, $detail, $zoneCode, $value)
        );
    }

    // ------------------------- Datos derivados ------------------------

    /**
     * XP acumulado. Se DERIVA del libro mayor de puntos: es el mismo
     * dato, no un contador paralelo que pueda desincronizarse.
     */
    public function experience($studentId)
    {
        return (int) Database::scalar(
            'SELECT COALESCE(SUM(amount),0) FROM points_transactions
             WHERE student_id = ? AND amount > 0',
            array((int) $studentId), 0
        );
    }

    public function completedLevels($studentId)
    {
        return (int) Database::scalar(
            'SELECT COUNT(*) FROM level_results WHERE student_id = ? AND completed = 1',
            array((int) $studentId), 0
        );
    }

    public function badges($studentId)
    {
        return Database::select(
            'SELECT b.code, b.name, b.description, b.icon, b.image_path, sb.awarded_at
             FROM student_badges sb
             INNER JOIN badges b ON b.id = sb.badge_id
             WHERE sb.student_id = ? ORDER BY sb.awarded_at DESC',
            array((int) $studentId)
        );
    }
}
