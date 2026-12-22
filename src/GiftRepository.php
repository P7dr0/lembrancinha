<?php

declare(strict_types=1);

namespace App;

use PDO;

final class GiftRepository
{
    public function __construct(private readonly PDO $pdo) {}

    public function findBySlug(string $slug): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM gifts WHERE slug = :slug LIMIT 1');
        $stmt->execute(['slug' => $slug]);
        $gift = $stmt->fetch();

        if (!$gift) {
            return null;
        }

        $mediaStmt = $this->pdo->prepare('
            SELECT id, file_url, caption, moment_date, order_index
            FROM gift_media
            WHERE gift_id = :gift_id
            ORDER BY order_index ASC, id ASC
        ');
        $mediaStmt->execute(['gift_id' => $gift['id']]);
        $gift['photos'] = $mediaStmt->fetchAll();
        $gift['quiz'] = json_decode((string) $gift['quiz_json'], true) ?: [];

        return $gift;
    }

    public function incrementViews(int $giftId): void
    {
        $stmt = $this->pdo->prepare('UPDATE gifts SET views_count = views_count + 1 WHERE id = :id');
        $stmt->execute(['id' => $giftId]);
    }

    public function countTotalGifts(): int
    {
        return (int) $this->pdo->query('SELECT COUNT(*) FROM gifts')->fetchColumn();
    }

    public function generateUniqueSlug(string $partnerA, string $partnerB): string
    {
        $base = Security::slugify($partnerA . '-e-' . $partnerB);
        for ($i = 0; $i < 8; $i++) {
            $suffix = substr(bin2hex(random_bytes(3)), 0, 5);
            $candidate = $base . '-' . $suffix;
            $stmt = $this->pdo->prepare('SELECT 1 FROM gifts WHERE slug = :slug LIMIT 1');
            $stmt->execute(['slug' => $candidate]);
            if (!$stmt->fetch()) {
                return $candidate;
            }
        }
        return $base . '-' . bin2hex(random_bytes(4));
    }

    /**
     * @param array<string, mixed> $data
     * @param array<int, array{file_url: string, caption: string, moment_date: string}> $photos
     */
    public function create(array $data, array $photos): array
    {
        $slug = $this->generateUniqueSlug((string) $data['partner_a'], (string) $data['partner_b']);
        $editToken = bin2hex(random_bytes(16));
        $now = gmdate('Y-m-d H:i:s');

        $this->pdo->beginTransaction();
        try {
            $stmt = $this->pdo->prepare('
                INSERT INTO gifts (
                    slug, edit_token, format, theme, title, partner_a, partner_b,
                    start_date, city, music_provider, music_id, music_title,
                    letter, quiz_json, status, views_count, created_at, updated_at
                ) VALUES (
                    :slug, :edit_token, :format, :theme, :title, :partner_a, :partner_b,
                    :start_date, :city, :music_provider, :music_id, :music_title,
                    :letter, :quiz_json, :status, 0, :created_at, :updated_at
                )
            ');

            $stmt->execute([
                'slug' => $slug,
                'edit_token' => $editToken,
                'format' => 'retrospectiva',
                'theme' => $data['theme'],
                'title' => $data['title'],
                'partner_a' => $data['partner_a'],
                'partner_b' => $data['partner_b'],
                'start_date' => $data['start_date'],
                'city' => $data['city'],
                'music_provider' => 'youtube',
                'music_id' => $data['music_id'],
                'music_title' => $data['music_title'],
                'letter' => $data['letter'],
                'quiz_json' => json_encode($data['quiz'], JSON_UNESCAPED_UNICODE),
                'status' => 'published',
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            $giftId = (int) $this->pdo->lastInsertId();

            $mediaStmt = $this->pdo->prepare('
                INSERT INTO gift_media (gift_id, file_url, caption, moment_date, order_index, created_at)
                VALUES (:gift_id, :file_url, :caption, :moment_date, :order_index, :created_at)
            ');

            foreach ($photos as $idx => $photo) {
                $mediaStmt->execute([
                    'gift_id' => $giftId,
                    'file_url' => $photo['file_url'],
                    'caption' => $photo['caption'],
                    'moment_date' => $photo['moment_date'],
                    'order_index' => $idx,
                    'created_at' => $now,
                ]);
            }

            $this->pdo->commit();
        } catch (\Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }

        return [
            'id' => $giftId,
            'slug' => $slug,
            'edit_token' => $editToken,
        ];
    }
}
