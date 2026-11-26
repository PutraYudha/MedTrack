<?php
declare(strict_types=1);

namespace MedTrack\Core;

use RuntimeException;

final class View
{
    public static function render(string $template, array $data = []): void
    {
        $templatePath = dirname(__DIR__) . '/Views/' . $template . '.php';
        if (!is_file($templatePath)) {
            throw new RuntimeException('View template not found.');
        }

        extract($data, EXTR_SKIP);
        ob_start();
        require $templatePath;
        $content = (string) ob_get_clean();
        require dirname(__DIR__) . '/Views/layouts/app.php';
    }
}
