<?php
declare(strict_types=1);

namespace MedTrack\Middleware;

use MedTrack\Core\View;

final class RoleMiddleware
{
    public static function enforce(string $role, array $allowedRoles): void
    {
        if (in_array($role, $allowedRoles, true)) {
            return;
        }

        http_response_code(403);
        View::render('public/error', [
            'title' => 'Akses ditolak',
            'message' => 'Akun kamu tidak memiliki akses ke halaman ini.',
        ]);
        exit;
    }
}
