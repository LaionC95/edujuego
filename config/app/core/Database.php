<?php
/**
 * Conexion PDO unica (singleton) + utilidades de transaccion.
 * Todas las consultas del sistema pasan por sentencias preparadas.
 */
namespace App\Core;

use PDO;
use PDOException;

class Database
{
    /** @var PDO|null */
    private static $pdo = null;

    /** @var int Profundidad de transacciones anidadas */
    private static $txDepth = 0;

    public static function connection()
    {
        if (self::$pdo === null) {
            $cfg = Config::get('db');
            $dsn = sprintf(
                'mysql:host=%s;port=%s;dbname=%s;charset=%s',
                $cfg['host'], $cfg['port'], $cfg['database'], $cfg['charset']
            );
            try {
                self::$pdo = new PDO($dsn, $cfg['username'], $cfg['password'], array(
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => false,
                    PDO::ATTR_STRINGIFY_FETCHES  => false,
                    PDO::MYSQL_ATTR_INIT_COMMAND => "SET SESSION sql_mode='STRICT_TRANS_TABLES,NO_ENGINE_SUBSTITUTION'",
                ));
            } catch (PDOException $e) {
                // Nunca exponer credenciales ni el mensaje crudo al usuario.
                Logger::error('Fallo de conexion a la base de datos', array('msg' => $e->getMessage()));
                throw new AppException('No fue posible conectar con la base de datos.', 500);
            }
        }
        return self::$pdo;
    }

    /** Ejecuta una consulta preparada y devuelve el statement. */
    public static function run($sql, array $params = array())
    {
        try {
            $stmt = self::connection()->prepare($sql);
            $stmt->execute($params);
            return $stmt;
        } catch (PDOException $e) {
            Logger::error('Error SQL', array('sql' => $sql, 'msg' => $e->getMessage()));
            throw $e;
        }
    }

    public static function select($sql, array $params = array())
    {
        return self::run($sql, $params)->fetchAll();
    }

    public static function selectOne($sql, array $params = array())
    {
        $row = self::run($sql, $params)->fetch();
        return $row === false ? null : $row;
    }

    public static function scalar($sql, array $params = array(), $default = null)
    {
        $value = self::run($sql, $params)->fetchColumn();
        return $value === false ? $default : $value;
    }

    public static function execute($sql, array $params = array())
    {
        return self::run($sql, $params)->rowCount();
    }

    public static function lastInsertId()
    {
        return (int) self::connection()->lastInsertId();
    }

    // ---- Transacciones (soportan anidamiento mediante SAVEPOINT) ----

    public static function beginTransaction()
    {
        if (self::$txDepth === 0) {
            self::connection()->beginTransaction();
        } else {
            self::connection()->exec('SAVEPOINT sp' . self::$txDepth);
        }
        self::$txDepth++;
    }

    public static function commit()
    {
        if (self::$txDepth <= 0) {
            return;
        }
        self::$txDepth--;
        if (self::$txDepth === 0) {
            self::connection()->commit();
        } else {
            self::connection()->exec('RELEASE SAVEPOINT sp' . self::$txDepth);
        }
    }

    public static function rollBack()
    {
        if (self::$txDepth <= 0) {
            return;
        }
        self::$txDepth--;
        if (self::$txDepth === 0) {
            if (self::connection()->inTransaction()) {
                self::connection()->rollBack();
            }
        } else {
            self::connection()->exec('ROLLBACK TO SAVEPOINT sp' . self::$txDepth);
        }
    }

    /** Envuelve un callable en una transaccion atomica. */
    public static function transaction(callable $callback)
    {
        self::beginTransaction();
        try {
            $result = $callback();
            self::commit();
            return $result;
        } catch (\Exception $e) {
            self::rollBack();
            throw $e;
        }
    }
}
