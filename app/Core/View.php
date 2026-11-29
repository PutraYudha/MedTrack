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
        try {
            require $templatePath;
            $content = (string) ob_get_clean();
            ob_start();
            require dirname(__DIR__) . '/Views/layouts/app.php';
            $html = (string) ob_get_clean();
        } catch (\Throwable $exception) {
            while (ob_get_level() > 0) {
                ob_end_clean();
            }
            throw $exception;
        }
        Response::html($html);
    }
}
