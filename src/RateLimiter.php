<?php

declare(strict_types=1);

namespace App;

use PDO;

final class RateLimiter
{
    public function __construct(private readonly PDO $pdo) {}

    public static function clientIp(): string
    {
        $ip = $_SERVER['HTTP_CF_CONNECTING_IP']
            ?? $_SERVER['HTTP_X_FORWARDED_FOR']
            ?? $_SERVER['REMOTE_ADDR']
            ?? '127.0.0.1';
        if (str_contains($ip, ',')) {
            $ip = trim(explode(',', $ip)[0]);
        }
        return substr($ip, 0, 64);
    }

    /**
     * Returns true if the request is allowed, false if rate-limited.
     */
    public function allow(string $action, int $maxHits, int $windowSeconds, ?string $identifier = null): bool
    {
        $key = hash('sha256', $action . '|' . ($identifier ?? self::clientIp()));
        $now = time();

        // Opportunistic cleanup of expired buckets
        if (random_int(1, 25) === 1) {
            $cleanup = $this->pdo->prepare('DELETE FROM rate_limits WHERE reset_at < :now');
            $cleanup->execute(['now' => $now]);
        }

        $stmt = $this->pdo->prepare('SELECT hits, reset_at FROM rate_limits WHERE bucket_key = :key LIMIT 1');
        $stmt->execute(['key' => $key]);
        $row = $stmt->fetch();

        if (!$row || (int) $row['reset_at'] <= $now) {
            $upsert = $this->pdo->prepare('
                REPLACE INTO rate_limits (bucket_key, hits, reset_at)
                VALUES (:key, 1, :reset_at)
            ');
            $upsert->execute(['key' => $key, 'reset_at' => $now + $windowSeconds]);
            return true;
        }

        $hits = (int) $row['hits'];
        if ($hits >= $maxHits) {
            return false;
        }

        $inc = $this->pdo->prepare('UPDATE rate_limits SET hits = hits + 1 WHERE bucket_key = :key');
        $inc->execute(['key' => $key]);
        return true;
    }
}
