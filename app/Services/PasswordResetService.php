<?php
declare(strict_types=1);

namespace MedTrack\Services;

use DateTimeImmutable;
use DateTimeZone;
use MedTrack\Repositories\AuditLogRepository;
use MedTrack\Repositories\UserRepository;
use PDO;
use Throwable;

final class PasswordResetService
{
    public function __construct(private readonly PDO $pdo, private readonly array $config)
    {
    }

    public function requestReset(string $identity): void
    {
        $user = (new UserRepository($this->pdo))->findByIdentity(trim($identity));
        if ($user === null || $user['status'] !== 'active') {
            return;
        }

        $token = bin2hex(random_bytes(32));
        $tokenHash = hash('sha256', $token);
        $timezone = new DateTimeZone((string) $this->config['timezone']);
        $now = new DateTimeImmutable('now', $timezone);
        $expiresAt = $now->modify('+' . (int) $this->config['password_reset_token_minutes'] . ' minutes');
        $statement = $this->pdo->prepare(
            'INSERT INTO password_reset_tokens (user_id, token_hash, expires_at, used_at)
             VALUES (:user_id, :token_hash, :expires_at, NULL)
             ON DUPLICATE KEY UPDATE token_hash = VALUES(token_hash), expires_at = VALUES(expires_at),
                used_at = NULL, created_at = CURRENT_TIMESTAMP'
        );
        $statement->execute([
            'user_id' => (int) $user['id'],
            'token_hash' => $tokenHash,
            'expires_at' => $expiresAt->format('Y-m-d H:i:s'),
        ]);

        $resetUrl = (string) $this->config['base_url'] . '/reset-password?token=' . rawurlencode($token);
        $body = "Kami menerima permintaan untuk mengatur ulang password MedTrack Anda.\n\n"
            . "Buka tautan berikut dalam " . (int) $this->config['password_reset_token_minutes'] . " menit:\n"
            . $resetUrl . "\n\n"
            . "Jika Anda tidak meminta pengaturan ulang, abaikan email ini. Password tidak akan berubah.\n";
        try {
            if (!MailService::send((string) $user['email'], 'Atur ulang password MedTrack', $body, $this->config)) {
                throw new \RuntimeException('Mail transport rejected the password reset message.');
            }
        } catch (Throwable $exception) {
            $delete = $this->pdo->prepare('DELETE FROM password_reset_tokens WHERE user_id = :user_id AND token_hash = :token_hash');
            $delete->execute(['user_id' => (int) $user['id'], 'token_hash' => $tokenHash]);
            throw $exception;
        }
    }

    public function completeReset(string $token, string $newPassword): bool
    {
        if (!preg_match('/\A[a-f0-9]{64}\z/', $token) || Validator::password($newPassword) !== null) {
            return false;
        }

        $tokenHash = hash('sha256', $token);
        $this->pdo->beginTransaction();
        try {
            $statement = $this->pdo->prepare(
                "SELECT prt.id, prt.user_id
                 FROM password_reset_tokens prt
                 JOIN users u ON u.id = prt.user_id
                 WHERE prt.token_hash = :token_hash AND prt.used_at IS NULL
                   AND prt.expires_at > NOW() AND u.status = 'active'
                 LIMIT 1 FOR UPDATE"
            );
            $statement->execute(['token_hash' => $tokenHash]);
            $reset = $statement->fetch();
            if ($reset === false) {
                $this->pdo->rollBack();
                return false;
            }

            $updateUser = $this->pdo->prepare(
                'UPDATE users SET password_hash = :password_hash, session_version = session_version + 1 WHERE id = :user_id'
            );
            $updateUser->execute([
                'password_hash' => password_hash($newPassword, PASSWORD_DEFAULT),
                'user_id' => (int) $reset['user_id'],
            ]);
            $markUsed = $this->pdo->prepare('UPDATE password_reset_tokens SET used_at = NOW() WHERE id = :id');
            $markUsed->execute(['id' => (int) $reset['id']]);
            (new AuditLogRepository($this->pdo))->record((int) $reset['user_id'], 'password_reset_completed', 'user', (int) $reset['user_id'], 'Password reset completed by the account owner.');
            $this->pdo->commit();
            return true;
        } catch (Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $exception;
        }
    }
}
