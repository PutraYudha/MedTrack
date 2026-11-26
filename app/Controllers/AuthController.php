<?php
declare(strict_types=1);

namespace MedTrack\Controllers;

use MedTrack\Core\Database;
use MedTrack\Core\Security;
use MedTrack\Core\View;
use MedTrack\Repositories\AuditLogRepository;
use MedTrack\Repositories\UserRepository;
use MedTrack\Services\AuthService;
use MedTrack\Services\LoginRateLimiter;

final class AuthController
{
    public function showLogin(): void
    {
        $userId = current_user_id();
        if ($userId !== null) {
            try {
                $user = (new UserRepository(Database::connection()))->findActiveById($userId);
                if ($user !== null) {
                    redirect($this->dashboardForRole($user['role_name']));
                }
            } catch (\Throwable $exception) {
                \MedTrack\Core\Logger::error('Could not check active session during login page request.', ['exception' => get_class($exception)]);
            }
        }

        View::render('auth/login', [
            'loggedOut' => ($_GET['logged_out'] ?? '') === '1',
        ]);
    }

    public function login(): void
    {
        $identity = is_string($_POST['identity'] ?? null) ? trim($_POST['identity']) : '';
        $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
        if ($identity === '' || $password === '' || mb_strlen($identity) > 150 || strlen($password) > 255) {
            flash('error', 'Username/email atau password tidak valid.');
            redirect('/login');
        }

        $pdo = Database::connection();
        $config = require MEDTRACK_ROOT . '/config/app.php';
        $limiter = new LoginRateLimiter($config);
        $ipAddress = (string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');

        if ($limiter->isLimited($identity, $ipAddress)) {
            (new AuditLogRepository($pdo))->record(null, 'login_rate_limited', 'authentication', null, 'Login attempt limit reached.');
            flash('error', 'Terlalu banyak percobaan masuk. Coba lagi beberapa saat lagi.');
            redirect('/login');
        }

        $user = (new AuthService($pdo))->authenticate($identity, $password);
        if ($user === null) {
            $limiter->recordFailure($identity, $ipAddress);
            (new AuditLogRepository($pdo))->record(null, 'login_failed', 'authentication', null, 'Invalid or inactive account credentials.');
            flash('error', 'Username/email atau password tidak valid.');
            redirect('/login');
        }

        $limiter->clear($identity, $ipAddress);
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int) $user['id'];
        $_SESSION['user_role'] = $user['role_name'];
        $_SESSION['user_name'] = $user['full_name'];
        unset($_SESSION['_csrf']);
        csrf_token();

        (new AuditLogRepository($pdo))->record((int) $user['id'], 'login_success', 'authentication', (int) $user['id'], 'User signed in.');
        redirect($this->dashboardForRole($user['role_name']));
    }

    public function logout(): void
    {
        $userId = current_user_id();
        if ($userId !== null) {
            try {
                (new AuditLogRepository(Database::connection()))->record($userId, 'logout', 'authentication', $userId, 'User signed out.');
            } catch (\Throwable $exception) {
                \MedTrack\Core\Logger::error('Logout audit event could not be stored.', ['exception' => get_class($exception)]);
            }
        }
        Security::destroySession();
        redirect('/login?logged_out=1');
    }

    private function dashboardForRole(string $role): string
    {
        return match ($role) {
            'admin' => '/admin',
            'doctor' => '/doctor',
            'patient' => '/patient',
            default => '/login',
        };
    }
}
