<?php
declare(strict_types=1);

namespace MedTrack\Controllers;

use MedTrack\Core\Database;
use MedTrack\Core\Request;
use MedTrack\Core\Security;
use MedTrack\Core\Session;
use MedTrack\Core\View;
use MedTrack\Repositories\AuditLogRepository;
use MedTrack\Repositories\UserRepository;
use MedTrack\Services\AuthService;
use MedTrack\Services\LoginRateLimiter;
use MedTrack\Services\PasswordResetService;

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
            'loggedOut' => Request::current()->query('logged_out') === '1',
        ]);
    }

    public function login(): void
    {
        $request = Request::current();
        $identityValue = $request->post('identity');
        $passwordValue = $request->post('password');
        $identity = is_string($identityValue) ? trim($identityValue) : '';
        $password = is_string($passwordValue) ? $passwordValue : '';
        if ($identity === '' || $password === '' || mb_strlen($identity) > 150 || strlen($password) > 255) {
            flash('error', 'Username/email atau password tidak valid.');
            redirect('/login');
        }

        $pdo = Database::connection();
        $config = require MEDTRACK_ROOT . '/config/app.php';
        $limiter = new LoginRateLimiter($config);
        $ipAddress = $request->clientIp();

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
        Session::regenerate();
        Session::set('user_id', (int) $user['id']);
        Session::set('user_role', $user['role_name']);
        Session::set('user_name', $user['full_name']);
        Session::set('session_version', (int) $user['session_version']);
        Session::remove('_csrf');
        csrf_token();

        (new AuditLogRepository($pdo))->record((int) $user['id'], 'login_success', 'authentication', (int) $user['id'], 'User signed in.');
        redirect($this->dashboardForRole($user['role_name']));
    }

    public function showForgotPassword(): void
    {
        View::render('auth/forgot-password');
    }

    public function requestPasswordReset(): void
    {
        $identityValue = Request::current()->post('identity');
        $identity = is_string($identityValue) ? trim($identityValue) : '';
        $config = require MEDTRACK_ROOT . '/config/app.php';
        $ipAddress = Request::current()->clientIp();
        $limiter = new LoginRateLimiter($config);
        if ($identity !== '' && mb_strlen($identity) <= 150 && !$limiter->isLimited('reset:' . $identity, $ipAddress)) {
            $limiter->recordFailure('reset:' . $identity, $ipAddress);
            try {
                (new PasswordResetService(Database::connection(), $config))->requestReset($identity);
            } catch (\Throwable $exception) {
                \MedTrack\Core\Logger::error('Password reset request could not be delivered.', ['exception' => get_class($exception)]);
            }
        }

        flash('success', 'Jika akun aktif cocok dengan data tersebut, tautan pemulihan akan dikirim ke email akun.');
        redirect('/forgot-password');
    }

    public function showResetPassword(): void
    {
        $tokenValue = Request::current()->query('token');
        $token = is_string($tokenValue) && preg_match('/\A[a-f0-9]{64}\z/', $tokenValue) ? $tokenValue : '';
        View::render('auth/reset-password', ['token' => $token]);
    }

    public function resetPassword(): void
    {
        $request = Request::current();
        $tokenValue = $request->post('token');
        $passwordValue = $request->post('password');
        $confirmationValue = $request->post('password_confirmation');
        $token = is_string($tokenValue) ? $tokenValue : '';
        $password = is_string($passwordValue) ? $passwordValue : '';
        $confirmation = is_string($confirmationValue) ? $confirmationValue : '';
        if (Validator::password($password) !== null || !hash_equals($password, $confirmation)) {
            flash('error', 'Password minimal 12 karakter dan kedua isian harus sama.');
            redirect('/reset-password?token=' . rawurlencode($token));
        }

        try {
            $updated = (new PasswordResetService(Database::connection(), require MEDTRACK_ROOT . '/config/app.php'))
                ->completeReset($token, $password);
        } catch (\Throwable $exception) {
            \MedTrack\Core\Logger::error('Password reset could not be completed.', ['exception' => get_class($exception)]);
            $updated = false;
        }
        if (!$updated) {
            flash('error', 'Tautan pemulihan tidak valid atau sudah kedaluwarsa. Minta tautan baru.');
            redirect('/forgot-password');
        }

        flash('success', 'Password berhasil diperbarui. Silakan masuk kembali.');
        redirect('/login');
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
