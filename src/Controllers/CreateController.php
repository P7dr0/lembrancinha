<?php

declare(strict_types=1);

namespace App\Controllers;

use App\GiftRepository;
use App\Security;
use App\UploadService;
use App\View;

final class CreateController
{
    private const ALLOWED_THEMES = ['vinho', 'noite', 'vintage', 'botanico'];

    public function __construct(
        private readonly GiftRepository $repo,
        private readonly UploadService $uploads,
        private readonly array $config
    ) {}

    public function showWizard(): void
    {
        View::render('create', [
            'pageTitle' => 'Criar Retrospectiva Gratuita — Lembrancinha',
            'metaDescription' => 'Monte sua retrospectiva animada com fotos, música e carta em poucos minutos, totalmente grátis.',
            'csrfToken' => Security::csrfToken(),
            'maxPhotos' => (int) $this->config['uploads']['max_photos_per_gift'],
            'adsEnabled' => (bool) ($this->config['ads']['enabled'] ?? false),
        ]);
    }

    public function uploadPhoto(): void
    {
        $token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($_POST['_csrf'] ?? '');
        if (!Security::verifyCsrf(is_string($token) ? $token : null)) {
            View::json(['error' => 'Sessão expirada. Recarregue a página e tente novamente.'], 403);
            return;
        }

        if (empty($_FILES['photo'])) {
            View::json(['error' => 'Nenhuma foto enviada.'], 400);
            return;
        }

        try {
            $url = $this->uploads->saveUploadedImage($_FILES['photo']);
            View::json(['url' => $url], 201);
        } catch (\Throwable $e) {
            View::json(['error' => $e->getMessage()], 422);
        }
    }

    public function storeGift(): void
    {
        $token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
        if (!Security::verifyCsrf(is_string($token) ? $token : null)) {
            View::json(['error' => 'Sessão expirada. Recarregue a página e tente novamente.'], 403);
            return;
        }

        $raw = file_get_contents('php://input');
        $input = json_decode((string) $raw, true);
        if (!is_array($input)) {
            View::json(['error' => 'Dados inválidos.'], 400);
            return;
        }

        $partnerA = trim((string) ($input['partner_a'] ?? ''));
        $partnerB = trim((string) ($input['partner_b'] ?? ''));
        $title = trim((string) ($input['title'] ?? 'Nossa História'));
        $startDate = trim((string) ($input['start_date'] ?? ''));
        $city = trim((string) ($input['city'] ?? 'Brasil'));
        $theme = (string) ($input['theme'] ?? 'vinho');
        $musicUrl = trim((string) ($input['music_url'] ?? ''));
        $musicTitle = trim((string) ($input['music_title'] ?? ''));
        $letter = trim((string) ($input['letter'] ?? ''));

        if ($partnerA === '' || $partnerB === '') {
            View::json(['error' => 'Informe os nomes do casal.'], 422);
            return;
        }

        if ($startDate === '') {
            View::json(['error' => 'Informe a data em que tudo começou.'], 422);
            return;
        }

        if (!in_array($theme, self::ALLOWED_THEMES, true)) {
            $theme = 'vinho';
        }

        $musicId = Security::extractYouTubeId($musicUrl);

        // Sanitize photos
        $maxPhotos = (int) $this->config['uploads']['max_photos_per_gift'];
        $photosInput = is_array($input['photos'] ?? null) ? array_slice($input['photos'], 0, $maxPhotos) : [];
        $photos = [];
        foreach ($photosInput as $p) {
            if (!is_array($p)) {
                continue;
            }
            $fileUrl = trim((string) ($p['file_url'] ?? ''));
            // Only allow local uploaded or demo assets
            if ($fileUrl === '' || (!str_starts_with($fileUrl, '/uploads/') && !str_starts_with($fileUrl, '/assets/demo/'))) {
                continue;
            }
            $photos[] = [
                'file_url' => $fileUrl,
                'caption' => mb_substr(trim((string) ($p['caption'] ?? '')), 0, 240),
                'moment_date' => mb_substr(trim((string) ($p['moment_date'] ?? '')), 0, 40),
            ];
        }

        // Sanitize quiz
        $quizInput = is_array($input['quiz'] ?? null) ? array_slice($input['quiz'], 0, 5) : [];
        $quiz = [];
        foreach ($quizInput as $q) {
            if (!is_array($q)) {
                continue;
            }
            $question = mb_substr(trim((string) ($q['question'] ?? '')), 0, 180);
            $options = is_array($q['options'] ?? null) ? array_values(array_filter(array_map(
                static fn($opt): string => mb_substr(trim((string) $opt), 0, 120),
                $q['options']
            ), static fn(string $v): bool => $v !== '')) : [];

            if ($question !== '' && count($options) >= 2) {
                $answer = (int) ($q['answer'] ?? 0);
                if ($answer < 0 || $answer >= count($options)) {
                    $answer = 0;
                }
                $quiz[] = [
                    'question' => $question,
                    'options' => $options,
                    'answer' => $answer,
                ];
            }
        }

        $created = $this->repo->create([
            'theme' => $theme,
            'title' => mb_substr($title !== '' ? $title : 'Nossa História', 0, 160),
            'partner_a' => mb_substr($partnerA, 0, 80),
            'partner_b' => mb_substr($partnerB, 0, 80),
            'start_date' => mb_substr($startDate, 0, 32),
            'city' => mb_substr($city !== '' ? $city : 'Brasil', 0, 120),
            'music_id' => $musicId,
            'music_title' => mb_substr($musicTitle, 0, 160),
            'letter' => mb_substr($letter, 0, 5000),
            'quiz' => $quiz,
        ], $photos);

        View::json([
            'slug' => $created['slug'],
            'ready_url' => '/pronto/' . $created['slug'],
            'gift_url' => '/p/' . $created['slug'],
        ], 201);
    }
}
