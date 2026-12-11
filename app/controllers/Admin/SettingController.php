<?php
namespace App\Controllers\Admin;

use App\Core\AppException;
use App\Core\Auth;
use App\Core\Controller;
use App\Core\Request;
use App\Core\Uploader;
use App\Repositories\SettingRepository;
use App\Services\AuditService;
use App\Services\SettingsService;

class SettingController extends Controller
{
    /** Solo estas claves pueden escribirse desde el formulario. */
    private static $editable = array(
        'institution_name', 'system_name', 'color_primary', 'color_secondary',
        'session_lifetime_minutes', 'max_login_attempts', 'lockout_minutes', 'max_upload_mb',
        'ranking_display_mode', 'ranking_top_size', 'ranking_enabled',
        'store_enabled', 'store_requires_approval',
        'student_can_change_password', 'teacher_default_password',
        'ai_dashboard_enabled', 'timezone',
    );

    public function index(Request $request)
    {
        $this->view('admin/settings', array(
            'title'    => 'Configuracion',
            'settings' => (new SettingRepository())->byGroup(),
        ));
    }

    public function update(Request $request)
    {
        $userId = Auth::id();
        $changed = array();

        foreach (self::$editable as $key) {
            $value = $request->input($key, null);
            if ($value === null) {
                // Los checkboxes no enviados equivalen a 0.
                if (in_array($key, array('ranking_enabled', 'store_enabled', 'store_requires_approval',
                        'student_can_change_password', 'ai_dashboard_enabled'), true)) {
                    $value = '0';
                } else {
                    continue;
                }
            }
            $value = $this->sanitize($key, $value);
            SettingsService::set($key, $value, $userId);
            $changed[] = $key;
        }

        try {
            $logo = Uploader::image($request->file('logo'), 'logo', 1200, 1200);
            if ($logo) {
                SettingsService::set('logo_path', $logo, $userId);
                $changed[] = 'logo_path';
            }
            $favicon = Uploader::image($request->file('favicon'), 'logo', 512, 512);
            if ($favicon) {
                SettingsService::set('favicon_path', $favicon, $userId);
                $changed[] = 'favicon_path';
            }
        } catch (AppException $e) {
            $this->error($e->getMessage(), '/admin/configuracion');
            return;
        }

        AuditService::log('configurar', 'configuracion', 'Actualizacion de configuracion', 'settings', null,
            array('claves' => $changed));
        $this->success('Configuracion actualizada.', '/admin/configuracion');
    }

    private function sanitize($key, $value)
    {
        $value = trim((string) $value);
        switch ($key) {
            case 'color_primary':
            case 'color_secondary':
                return preg_match('/^#[0-9A-Fa-f]{6}$/', $value) ? $value : '#0B5ED7';
            case 'session_lifetime_minutes':
                return (string) max(5, min(480, (int) $value));
            case 'max_login_attempts':
                return (string) max(3, min(20, (int) $value));
            case 'lockout_minutes':
                return (string) max(1, min(1440, (int) $value));
            case 'max_upload_mb':
                return (string) max(1, min(20, (int) $value));
            case 'ranking_top_size':
                return (string) max(3, min(50, (int) $value));
            case 'ranking_display_mode':
                return in_array($value, array('nombre_completo', 'nombre_inicial', 'alias'), true)
                    ? $value : 'nombre_inicial';
            case 'ranking_enabled':
            case 'store_enabled':
            case 'store_requires_approval':
            case 'student_can_change_password':
            case 'ai_dashboard_enabled':
                return in_array($value, array('1', 'on', 'true'), true) ? '1' : '0';
            default:
                return mb_substr($value, 0, 250);
        }
    }
}
