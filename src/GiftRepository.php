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
        $gift['album'] = json_decode((string) ($gift['album_json'] ?? '{}'), true) ?: [];

        return $gift;
    }

    public function findByUserId(int $userId): array
    {
        $stmt = $this->pdo->prepare('
            SELECT g.*,
                (SELECT gm.file_url FROM gift_media gm WHERE gm.gift_id = g.id ORDER BY gm.order_index ASC, gm.id ASC LIMIT 1) AS cover_url,
                (SELECT COUNT(*) FROM gift_media gm WHERE gm.gift_id = g.id) AS photos_count
            FROM gifts g
            WHERE g.user_id = :user_id
            ORDER BY g.created_at DESC, g.id DESC
        ');
        $stmt->execute(['user_id' => $userId]);
        return $stmt->fetchAll();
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
    public function create(array $data, array $photos, ?int $userId = null): array
    {
        $slug = $this->generateUniqueSlug((string) $data['partner_a'], (string) $data['partner_b']);
        $editToken = bin2hex(random_bytes(16));
        $now = gmdate('Y-m-d H:i:s');

        $this->pdo->beginTransaction();
        try {
            $stmt = $this->pdo->prepare('
                INSERT INTO gifts (
                    user_id, slug, edit_token, format, theme, title, partner_a, partner_b,
                    start_date, city, music_provider, music_id, music_title,
                    letter, quiz_json, album_json, status, views_count, created_at, updated_at
                ) VALUES (
                    :user_id, :slug, :edit_token, :format, :theme, :title, :partner_a, :partner_b,
                    :start_date, :city, :music_provider, :music_id, :music_title,
                    :letter, :quiz_json, :album_json, :status, 0, :created_at, :updated_at
                )
            ');

            $stmt->execute([
                'user_id' => $userId,
                'slug' => $slug,
                'edit_token' => $editToken,
                'format' => $data['format'] ?? 'retrospectiva',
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
                'album_json' => json_encode($data['album'] ?? [], JSON_UNESCAPED_UNICODE),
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

    /**
     * Updates a gift and replaces its photo list. Returns list of removed photo URLs for cleanup.
     *
     * @param array<string, mixed> $data
     * @param array<int, array{file_url: string, caption: string, moment_date: string}> $photos
     * @return array<int, string>
     */
    public function update(int $giftId, array $data, array $photos): array
    {
        $now = gmdate('Y-m-d H:i:s');

        $oldStmt = $this->pdo->prepare('SELECT file_url FROM gift_media WHERE gift_id = :gift_id');
        $oldStmt->execute(['gift_id' => $giftId]);
        $oldUrls = array_column($oldStmt->fetchAll(), 'file_url');

        $newUrls = array_column($photos, 'file_url');
        $removedUrls = array_values(array_diff($oldUrls, $newUrls));

        $this->pdo->beginTransaction();
        try {
            $stmt = $this->pdo->prepare('
                UPDATE gifts SET
                    format = :format,
                    theme = :theme,
                    title = :title,
                    partner_a = :partner_a,
                    partner_b = :partner_b,
                    start_date = :start_date,
                    city = :city,
                    music_id = :music_id,
                    music_title = :music_title,
                    letter = :letter,
                    quiz_json = :quiz_json,
                    album_json = :album_json,
                    updated_at = :updated_at
                WHERE id = :id
            ');

            $stmt->execute([
                'id' => $giftId,
                'format' => $data['format'] ?? 'retrospectiva',
                'theme' => $data['theme'],
                'title' => $data['title'],
                'partner_a' => $data['partner_a'],
                'partner_b' => $data['partner_b'],
                'start_date' => $data['start_date'],
                'city' => $data['city'],
                'music_id' => $data['music_id'],
                'music_title' => $data['music_title'],
                'letter' => $data['letter'],
                'quiz_json' => json_encode($data['quiz'], JSON_UNESCAPED_UNICODE),
                'album_json' => json_encode($data['album'] ?? [], JSON_UNESCAPED_UNICODE),
                'updated_at' => $now,
            ]);

            $del = $this->pdo->prepare('DELETE FROM gift_media WHERE gift_id = :gift_id');
            $del->execute(['gift_id' => $giftId]);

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

        return $removedUrls;
    }

    /**
     * Deletes a gift and returns all its media URLs so storage can be freed.
     *
     * @return array<int, string>
     */
    public function delete(int $giftId): array
    {
        $mediaStmt = $this->pdo->prepare('SELECT file_url FROM gift_media WHERE gift_id = :gift_id');
        $mediaStmt->execute(['gift_id' => $giftId]);
        $urls = array_column($mediaStmt->fetchAll(), 'file_url');

        $del = $this->pdo->prepare('DELETE FROM gifts WHERE id = :id');
        $del->execute(['id' => $giftId]);

        return $urls;
    }

    public function claimGiftByToken(string $slug, string $editToken, int $userId): bool
    {
        $stmt = $this->pdo->prepare('
            UPDATE gifts
            SET user_id = :user_id
            WHERE slug = :slug AND edit_token = :token AND user_id IS NULL
        ');
        $stmt->execute([
            'user_id' => $userId,
            'slug' => $slug,
            'token' => $editToken,
        ]);
        return $stmt->rowCount() > 0;
    }
}
