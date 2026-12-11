<?php
/**
 * Repositorio base: acceso a datos. Ningun controlador ni vista
 * escribe SQL directamente, siempre pasa por un repositorio.
 */
namespace App\Repositories;

use App\Core\Database;

abstract class BaseRepository
{
    /** @var string Nombre de la tabla */
    protected $table;

    /** @var string Clave primaria */
    protected $primaryKey = 'id';

    public function find($id)
    {
        return Database::selectOne(
            'SELECT * FROM `' . $this->table . '` WHERE `' . $this->primaryKey . '` = ? LIMIT 1',
            array((int) $id)
        );
    }

    public function findActive($id)
    {
        return Database::selectOne(
            'SELECT * FROM `' . $this->table . '` WHERE `' . $this->primaryKey . '` = ? AND `status` <> "eliminado" LIMIT 1',
            array((int) $id)
        );
    }

    public function all($orderBy = 'id', $direction = 'ASC')
    {
        $direction = strtoupper($direction) === 'DESC' ? 'DESC' : 'ASC';
        return Database::select(
            'SELECT * FROM `' . $this->table . '` WHERE `status` <> "eliminado" ORDER BY `' . $this->sanitizeColumn($orderBy) . '` ' . $direction
        );
    }

    public function insert(array $data)
    {
        $columns = array_keys($data);
        $placeholders = array_fill(0, count($columns), '?');
        $sql = 'INSERT INTO `' . $this->table . '` (`' . implode('`,`', $columns) . '`) VALUES (' . implode(',', $placeholders) . ')';
        Database::execute($sql, array_values($data));
        return Database::lastInsertId();
    }

    public function update($id, array $data)
    {
        if (!$data) {
            return 0;
        }
        $sets = array();
        foreach (array_keys($data) as $column) {
            $sets[] = '`' . $column . '` = ?';
        }
        $params = array_values($data);
        $params[] = (int) $id;
        $sql = 'UPDATE `' . $this->table . '` SET ' . implode(',', $sets) . ' WHERE `' . $this->primaryKey . '` = ?';
        return Database::execute($sql, $params);
    }

    /** Eliminacion logica: la informacion historica nunca se borra. */
    public function softDelete($id)
    {
        return Database::execute(
            'UPDATE `' . $this->table . '` SET `status` = "eliminado" WHERE `' . $this->primaryKey . '` = ?',
            array((int) $id)
        );
    }

    protected function sanitizeColumn($column)
    {
        return preg_replace('/[^a-zA-Z0-9_]/', '', (string) $column);
    }

    protected function sanitizeDirection($direction)
    {
        return strtoupper($direction) === 'DESC' ? 'DESC' : 'ASC';
    }
}
