<?php
/**
 * Estado de autenticacion del usuario actual (leido de la sesion).
 * La AUTORIZACION real se resuelve siempre en el backend.
 */
namespace App\Core;

class Auth
{
    const ROLE_ADMIN   = 'admin';
    const ROLE_TEACHER = 'docente';
    const ROLE_STUDENT = 'estudiante';

    private static $user = null;

    public static function login(array $user)
    {
        Session::regenerate();
        Session::set('auth_user', array(
            'id'         => (int) $user['id'],
            'cedula'     => $user['cedula'],
            'first_name' => $user['first_name'],
            'last_name'  => $user['last_name'],
            'role'       => $user['role_code'],
            'role_id'    => (int) $user['role_id'],
            'student_id' => isset($user['student_id']) ? (int) $user['student_id'] : null,
            'teacher_id' => isset($user['teacher_id']) ? (int) $user['teacher_id'] : null,
            'must_change_password' => (int) $user['must_change_password'] === 1,
            'photo_path' => isset($user['photo_path']) ? $user['photo_path'] : null,
        ));
        self::$user = Session::get('auth_user');
    }

    public static function logout()
    {
        self::$user = null;
        Session::destroy();
    }

    public static function check()
    {
        return Session::has('auth_user');
    }

    public static function user()
    {
        if (self::$user === null) {
            self::$user = Session::get('auth_user');
        }
        return self::$user;
    }

    public static function id()
    {
        $user = self::user();
        return $user ? (int) $user['id'] : null;
    }

    public static function role()
    {
        $user = self::user();
        return $user ? $user['role'] : null;
    }

    public static function is($role)
    {
        return self::role() === $role;
    }

    public static function isAdmin()
    {
        return self::is(self::ROLE_ADMIN);
    }

    public static function isTeacher()
    {
        return self::is(self::ROLE_TEACHER);
    }

    public static function isStudent()
    {
        return self::is(self::ROLE_STUDENT);
    }

    public static function studentId()
    {
        $user = self::user();
        return $user && $user['student_id'] ? (int) $user['student_id'] : null;
    }

    public static function teacherId()
    {
        $user = self::user();
        return $user && $user['teacher_id'] ? (int) $user['teacher_id'] : null;
    }

    public static function fullName()
    {
        $user = self::user();
        return $user ? $user['first_name'] . ' ' . $user['last_name'] : '';
    }

    public static function mustChangePassword()
    {
        $user = self::user();
        return $user ? (bool) $user['must_change_password'] : false;
    }

    public static function clearPasswordChangeFlag()
    {
        $user = Session::get('auth_user');
        if ($user) {
            $user['must_change_password'] = false;
            Session::set('auth_user', $user);
            self::$user = $user;
        }
    }

    /** Ruta del dashboard segun el rol. */
    public static function homePath()
    {
        switch (self::role()) {
            case self::ROLE_ADMIN:   return '/admin/dashboard';
            case self::ROLE_TEACHER: return '/docente/dashboard';
            case self::ROLE_STUDENT: return '/estudiante';
            default:                 return '/login';
        }
    }
}
