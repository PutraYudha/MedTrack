<?php
declare(strict_types=1);

namespace MedTrack\Middleware;

use MedTrack\Core\Database;
use MedTrack\Core\Session;
use MedTrack\Repositories\UserRepository;

final class AuthMiddleware
{
    public static function requireRoles(array $allowedRoles): void
    {
        $userId = current_user_id();
        if ($userId === null) {
            flash('error', 'Silakan masuk untuk melanjutkan.');
            redirect('/login');
        }

        $user = (new UserRepository(Database::connection()))->findActiveById($userId);
        if ($user === null) {
            Session::clear();
            Session::regenerate();
            flash('error', 'Akun tidak aktif atau sesi sudah berakhir.');
            redirect('/login');
        }

        if ((int) Session::get('session_version', -1) !== (int) $user['session_version']) {
            Session::clear();
            Session::regenerate();
            flash('info', 'Password atau akses akun berubah. Silakan masuk kembali.');
            redirect('/login');
        }

        if (Session::get('user_role') !== $user['role_name']) {
            Session::regenerate();
        }

        Session::set('user_role', $user['role_name']);
        Session::set('user_name', $user['display_name']);
        RoleMiddleware::enforce((string) $user['role_name'], $allowedRoles);
    }
}
