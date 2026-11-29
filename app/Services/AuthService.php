<?php
declare(strict_types=1);

namespace MedTrack\Services;

use MedTrack\Repositories\UserRepository;
use PDO;

final class AuthService
{
    private static ?string $dummyPasswordHash = null;

    public function __construct(private readonly PDO $pdo)
    {
    }

    public function authenticate(string $identity, string $password): ?array
    {
        $user = (new UserRepository($this->pdo))->findByIdentity(trim($identity));
        $storedHash = $user['password_hash'] ?? self::dummyPasswordHash();
        $passwordMatches = password_verify($password, $storedHash);
        if ($user === null || $user['status'] !== 'active' || !$passwordMatches) {
            return null;
        }

        if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
            (new UserRepository($this->pdo))->updatePassword((int) $user['id'], password_hash($password, PASSWORD_DEFAULT));
            $user = (new UserRepository($this->pdo))->findByIdentity(trim($identity));
        }

        return $user;
    }

    private static function dummyPasswordHash(): string
    {
        self::$dummyPasswordHash ??= password_hash(bin2hex(random_bytes(32)), PASSWORD_DEFAULT);
        return self::$dummyPasswordHash;
    }
}
