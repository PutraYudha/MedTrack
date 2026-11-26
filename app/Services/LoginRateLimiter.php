<?php
declare(strict_types=1);

namespace MedTrack\Services;

use JsonException;
use RuntimeException;

final class LoginRateLimiter
{
    private readonly string $storePath;

    public function __construct(private readonly array $config, ?string $storePath = null)
    {
        $root = defined('MEDTRACK_ROOT') ? MEDTRACK_ROOT : dirname(__DIR__, 2);
        $this->storePath = $storePath ?? $root . '/storage/rate-limits/login_attempts.json';
    }

    public function isLimited(string $identity, string $ipAddress): bool
    {
        $identityHash = $this->identityHash($identity);
        $ipHash = $this->ipHash($ipAddress);
        $cutoff = time() - (int) $this->config['login_window_seconds'];

        return $this->withLockedRecords(function (array &$records) use ($identityHash, $ipHash, $cutoff): bool {
            $records = array_values(array_filter(
                $records,
                static fn (array $record): bool => $record['attempted_at'] >= $cutoff
            ));
            $ipAttempts = 0;
            $identityAttempts = 0;
            foreach ($records as $record) {
                $ipAttempts += $record['ip_hash'] === $ipHash ? 1 : 0;
                $identityAttempts += $record['identity_hash'] === $identityHash ? 1 : 0;
            }

            return $ipAttempts >= (int) $this->config['login_attempt_limit']
                || $identityAttempts >= (int) $this->config['login_attempt_limit'];
        });
    }

    public function recordFailure(string $identity, string $ipAddress): void
    {
        $cutoff = time() - (int) $this->config['login_window_seconds'];
        $identityHash = $this->identityHash($identity);
        $ipHash = $this->ipHash($ipAddress);
        $this->withLockedRecords(function (array &$records) use ($cutoff, $identityHash, $ipHash): void {
            $records = array_values(array_filter(
                $records,
                static fn (array $record): bool => $record['attempted_at'] >= $cutoff
            ));
            $records[] = [
                'identity_hash' => $identityHash,
                'ip_hash' => $ipHash,
                'attempted_at' => time(),
            ];
        });
    }

    public function clear(string $identity, string $ipAddress): void
    {
        $identityHash = $this->identityHash($identity);
        $ipHash = $this->ipHash($ipAddress);
        $this->withLockedRecords(function (array &$records) use ($identityHash, $ipHash): void {
            $records = array_values(array_filter(
                $records,
                static fn (array $record): bool => $record['identity_hash'] !== $identityHash
                    || $record['ip_hash'] !== $ipHash
            ));
        });
    }

    private function withLockedRecords(callable $operation): mixed
    {
        $directory = dirname($this->storePath);
        if (is_link($directory)) {
            throw new RuntimeException('Login rate-limit storage must not be a symbolic link.');
        }
        if (!is_dir($directory) && !mkdir($directory, 0700, true) && !is_dir($directory)) {
            throw new RuntimeException('Login rate-limit storage is unavailable.');
        }
        if (!chmod($directory, 0700) || is_link($this->storePath)) {
            throw new RuntimeException('Login rate-limit storage permissions are unsafe.');
        }

        $handle = fopen($this->storePath, 'c+b');
        if ($handle === false) {
            throw new RuntimeException('Login rate-limit storage is unavailable.');
        }

        try {
            if (!chmod($this->storePath, 0600) || !flock($handle, LOCK_EX)) {
                throw new RuntimeException('Login rate-limit storage cannot be locked securely.');
            }
            rewind($handle);
            $json = stream_get_contents($handle);
            if ($json === false) {
                throw new RuntimeException('Login rate-limit storage cannot be read.');
            }
            try {
                $records = $json === '' ? [] : json_decode($json, true, 512, JSON_THROW_ON_ERROR);
            } catch (JsonException $exception) {
                throw new RuntimeException('Login rate-limit storage is invalid.', 0, $exception);
            }
            if (!is_array($records) || !$this->hasValidRecords($records)) {
                throw new RuntimeException('Login rate-limit storage is invalid.');
            }

            $result = $operation($records);
            $encoded = json_encode($records, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);
            if (!ftruncate($handle, 0) || !rewind($handle)) {
                throw new RuntimeException('Login rate-limit storage cannot be updated.');
            }
            $written = 0;
            $length = strlen($encoded);
            while ($written < $length) {
                $chunk = fwrite($handle, substr($encoded, $written));
                if ($chunk === false || $chunk === 0) {
                    throw new RuntimeException('Login rate-limit storage cannot be updated.');
                }
                $written += $chunk;
            }
            if (!fflush($handle)) {
                throw new RuntimeException('Login rate-limit storage cannot be flushed.');
            }

            return $result;
        } finally {
            flock($handle, LOCK_UN);
            fclose($handle);
        }
    }

    private function hasValidRecords(array $records): bool
    {
        foreach ($records as $record) {
            if (!is_array($record)
                || !isset($record['identity_hash'], $record['ip_hash'], $record['attempted_at'])
                || !is_string($record['identity_hash'])
                || !preg_match('/\A[a-f0-9]{64}\z/', $record['identity_hash'])
                || !is_string($record['ip_hash'])
                || !preg_match('/\A[a-f0-9]{64}\z/', $record['ip_hash'])
                || !is_int($record['attempted_at'])) {
                return false;
            }
        }

        return true;
    }

    private function identityHash(string $identity): string
    {
        return hash('sha256', mb_strtolower(trim($identity)));
    }

    private function ipHash(string $ipAddress): string
    {
        $safeIp = filter_var($ipAddress, FILTER_VALIDATE_IP) ? $ipAddress : '0.0.0.0';
        return hash('sha256', $safeIp);
    }
}
