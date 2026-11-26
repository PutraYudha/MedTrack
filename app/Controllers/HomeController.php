<?php
declare(strict_types=1);

namespace MedTrack\Controllers;

use MedTrack\Core\View;

final class HomeController
{
    public function index(): void
    {
        View::render('public/home');
    }
}
