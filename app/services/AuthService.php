<?php
/**
 * Autenticacion centralizada para los tres roles.
 * Incluye control de intentos, bloqueo temporal y auditoria.
 */
namespace App\Services;

use App\Core\AppException;
use App\Core\Auth;
use App\Core\Security;
use App\Repositories\UserRepository;

class AuthService
{
    private $users;

    public function __construct()
    {
        $this->users = new UserRepository();
    }

    /**
     * @throws AppException con mensaje generico (no revela si el usuario existe).
     */
    public function attempt($cedula, $password)
    {
        $cedula = trim((string) $cedula);
        $ip = Security::clientIp();
        $genericError = 'Cedula o contrasena incorrecta.';

        $maxAttempts  = SettingsService::int('max_login_attempts', 5);
        $lockMinutes  = SettingsService::int('lockout_minutes', 15);

        // Defensa por IP: frena ataques distribuidos sobre varias cuentas.
        if ($this->users->recentFailuresFromIp($ip, $lockMinutes) > ($maxAttempts * 4)) {
            AuditService::logAnonymous('login_bloqueado', 'seguridad', 'Demasiados intentos desde la IP ' . $ip);
            throw new AppException('Demasiados intentos fallidos. Intenta nuevamente en unos minutos.', 429);
        }

        if ($cedula === '' || $password === '') {
            throw new AppException($genericError, 401);
        }

        $user = $this->users->findByCedula($cedula);

        if (!$user) {
            // Se compara contra un hash ficticio para igualar los tiempos
            // de respuesta y no revelar si la cedula existe.
            password_verify($password, '$2y$10$usuarioInexistenteHashDeReferencia1234567890abcdefg');
            $this->users->logAttempt($cedula, $ip, false, Security::userAgent());
            throw new AppException($genericError, 401);
        }

        if ($user['status'] !== 'activo') {
            $this->users->logAttempt($cedula, $ip, false, Security::userAgent());
            throw new AppException('Tu cuenta se encuentra inactiva. Comunicate con el area de sistemas.', 403);
        }

        if (!empty($user['locked_until']) && strtotime($user['locked_until']) > time()) {
            $minutes = max(1, (int) ceil((strtotime($user['locked_until']) - time()) / 60));
            throw new AppException('Cuenta bloqueada temporalmente. Intenta en ' . $minutes . ' minuto(s).', 429);
        }

        if (!Security::verifyPassword($password, $user['password_hash'])) {
            $this->users->registerFailedAttempt($user['id'], $maxAttempts, $lockMinutes);
            $this->users->logAttempt($cedula, $ip, false, Security::userAgent());
            AuditService::logAnonymous('login_fallido', 'seguridad', 'Credenciales incorrectas', $user['id'], $user['role_code']);
            throw new AppException($genericError, 401);
        }

        // Migracion transparente del hash si cambia el algoritmo o el costo.
        if (Security::needsRehash($user['password_hash'])) {
            $this->users->updatePassword($user['id'], Security::hashPassword($password), (int) $user['must_change_password']);
        }

        $this->users->registerSuccessfulLogin($user['id']);
        $this->users->logAttempt($cedula, $ip, true, Security::userAgent());

        Auth::login($user);
        AuditService::log('login', 'seguridad', 'Inicio de sesion correcto');

        return $user;
    }

    public function logout()
    {
        AuditService::log('logout', 'seguridad', 'Cierre de sesion');
        Auth::logout();
    }

    /** Cambio de contrasena del propio usuario. */
    public function changePassword($userId, $currentPassword, $newPassword, $confirmation, $requireCurrent = true)
    {
        $user = $this->users->find($userId);
        if (!$user) {
            throw new AppException('Usuario no encontrado.', 404);
        }
        if ($requireCurrent && !Security::verifyPassword($currentPassword, $user['password_hash'])) {
            throw new AppException('La contrasena actual no es correcta.');
        }
        if ($newPassword !== $confirmation) {
            throw new AppException('La confirmacion no coincide con la nueva contrasena.');
        }
        $problems = Security::passwordProblems($newPassword);
        if ($problems) {
            throw new AppException('La nueva contrasena no cumple los requisitos: ' . implode(' ', $problems));
        }
        if (Security::verifyPassword($newPassword, $user['password_hash'])) {
            throw new AppException('La nueva contrasena debe ser diferente a la actual.');
        }
        if ($newPassword === $user['cedula']) {
            throw new AppException('La contrasena no puede ser igual a tu numero de cedula.');
        }

        $this->users->updatePassword($userId, Security::hashPassword($newPassword), 0);
        Auth::clearPasswordChangeFlag();
        AuditService::log('cambio_clave', 'seguridad', 'Cambio de contrasena', 'user', $userId);
        return true;
    }

    /** Restablecimiento por parte del administrador. */
    public function resetPassword($userId, $newPassword, $forceChange = true)
    {
        $problems = Security::passwordProblems($newPassword);
        if ($problems) {
            throw new AppException('La contrasena no cumple los requisitos: ' . implode(' ', $problems));
        }
        $this->users->updatePassword($userId, Security::hashPassword($newPassword), $forceChange ? 1 : 0);
        AuditService::log('reset_clave', 'seguridad', 'Restablecimiento de contrasena', 'user', $userId);
        return true;
    }
}
