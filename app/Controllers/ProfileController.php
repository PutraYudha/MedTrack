<?php
declare(strict_types=1);

namespace MedTrack\Controllers;

use MedTrack\Core\Database;
use MedTrack\Core\Response;
use MedTrack\Core\View;
use MedTrack\Repositories\UserRepository;

final class ProfileController
{
    public function show(): void
    {
        $user = (new UserRepository(Database::connection()))->findById((int) current_user_id());
        if ($user === null) {
            Response::setStatus(404);
            View::render('public/error', [
                'title' => 'Profil tidak ditemukan',
                'message' => 'Informasi akun tidak tersedia.',
            ]);
            return;
        }

        View::render('profile/show', ['user' => $user]);
    }
}
