<?php
namespace App\Repositories;

use App\Core\Database;

class SettingRepository
{
    public function all()
    {
        return Database::select('SELECT * FROM system_settings ORDER BY group_name, setting_key');
    }

    public function asMap()
    {
        $map = array();
        foreach (Database::select('SELECT setting_key, setting_value FROM system_settings') as $row) {
            $map[$row['setting_key']] = $row['setting_value'];
        }
        return $map;
    }

    public function byGroup()
    {
        $grouped = array();
        foreach ($this->all() as $row) {
            $grouped[$row['group_name']][] = $row;
        }
        return $grouped;
    }

    public function set($key, $value, $userId = null)
    {
        return Database::execute(
            'INSERT INTO system_settings (setting_key, setting_value, updated_by)
             VALUES (?,?,?)
             ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), updated_by = VALUES(updated_by)',
            array($key, $value, $userId)
        );
    }
}
