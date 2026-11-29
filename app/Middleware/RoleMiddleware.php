<?php
declare(strict_types=1);

namespace MedTrack\Middleware;

use MedTrack\Core\View;
use MedTrack\Core\Response;

final class RoleMiddleware
{
    public static function enforce(string $role, array $allowedRoles): void
    {
        if (in_array($role, $allowedRoles, true)) {
            return;
        }

        Response::setStatus(403);
        View::render('public/error', [
            'title' => 'Akses ditolak',
            'message' => 'Akun kamu tidak memiliki akses ke halaman ini.',
        ]);
        exit;
    }
}
