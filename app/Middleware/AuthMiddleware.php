<?php
declare(strict_types=1);

namespace MedTrack\Middleware;

use MedTrack\Core\Database;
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
            $_SESSION = [];
            session_regenerate_id(true);
            flash('error', 'Akun tidak aktif atau sesi sudah berakhir.');
            redirect('/login');
        }

        if (($_SESSION['user_role'] ?? null) !== $user['role_name']) {
            session_regenerate_id(true);
        }

        $_SESSION['user_role'] = $user['role_name'];
        $_SESSION['user_name'] = $user['display_name'];
        RoleMiddleware::enforce((string) $user['role_name'], $allowedRoles);
    }
}
