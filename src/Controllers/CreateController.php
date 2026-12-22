<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Auth;
use App\GiftRepository;
use App\RateLimiter;
use App\Security;
use App\TurnstileVerifier;
use App\UploadService;
use App\View;

final class CreateController
{
    private const ALLOWED_THEMES = ['vinho', 'noite', 'vintage', 'botanico'];

    public function __construct(
        private readonly GiftRepository $repo,
        private readonly UploadService $uploads,
        private readonly Auth $auth,
        private readonly RateLimiter $limiter,
        private readonly TurnstileVerifier $turnstile,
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
            'turnstileSiteKey' => $this->turnstile->isEnabled() ? $this->turnstile->siteKey() : '',
            'currentUser' => $this->auth->user(),
            'editGift' => null,
        ]);
    }

    public function showEdit(string $slug): void
    {
        $gift = $this->repo->findBySlug($slug);
        if ($gift === null || !$this->canManage($gift)) {
            http_response_code(403);
            View::render('errors/404', [
                'pageTitle' => 'Acesso não permitido — Lembrancinha',
                'metaDescription' => 'Entre na conta criadora para editar este presente.',
                'noIndex' => true,
                'currentUser' => $this->auth->user(),
            ]);
            return;
        }

        View::render('create', [
            'pageTitle' => 'Editar Presente — Lembrancinha',
            'metaDescription' => 'Atualize fotos, textos, música ou quiz do seu presente mantendo o mesmo link e QR Code.',
            'noIndex' => true,
            'csrfToken' => Security::csrfToken(),
            'maxPhotos' => (int) $this->config['uploads']['max_photos_per_gift'],
            'adsEnabled' => false,
            'turnstileSiteKey' => '',
            'currentUser' => $this->auth->user(),
            'editGift' => $gift,
        ]);
    }

    public function uploadPhoto(): void
    {
        $token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($_POST['_csrf'] ?? '');
        if (!Security::verifyCsrf(is_string($token) ? $token : null)) {
            View::json(['error' => 'Sessão expirada. Recarregue a página e tente novamente.'], 403);
            return;
        }

        if (!$this->limiter->allow('upload', 45, 3600)) {
            View::json(['error' => 'Muitos uploads em pouco tempo. Aguarde alguns minutos.'], 429);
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

        if (!$this->limiter->allow('create_gift', 10, 3600)) {
            View::json(['error' => 'Limite de criação por hora atingido. Tente novamente mais tarde.'], 429);
            return;
        }

        $input = $this->decodeJsonBody();
        if ($input === null) {
            View::json(['error' => 'Dados inválidos.'], 400);
            return;
        }

        if (!$this->turnstile->verify(is_string($input['turnstile_token'] ?? null) ? $input['turnstile_token'] : null)) {
            View::json(['error' => 'Verificação anti-robô falhou. Recarregue e tente novamente.'], 422);
            return;
        }

        $parsed = $this->validateAndSanitize($input);
        if (isset($parsed['error'])) {
            View::json(['error' => $parsed['error']], 422);
            return;
        }

        $created = $this->repo->create($parsed['data'], $parsed['photos'], $this->auth->id());

        // Store edit_token in session so creator can immediately claim/edit on /pronto/{slug}
        Security::startSession();
        $_SESSION['created_tokens'][$created['slug']] = $created['edit_token'];

        View::json([
            'slug' => $created['slug'],
            'ready_url' => '/pronto/' . $created['slug'],
            'gift_url' => '/p/' . $created['slug'],
        ], 201);
    }

    public function updateGift(string $slug): void
    {
        $token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
        if (!Security::verifyCsrf(is_string($token) ? $token : null)) {
            View::json(['error' => 'Sessão expirada. Recarregue a página e tente novamente.'], 403);
            return;
        }

        $gift = $this->repo->findBySlug($slug);
        if ($gift === null || !$this->canManage($gift)) {
            View::json(['error' => 'Você não tem permissão para editar este presente.'], 403);
            return;
        }

        $input = $this->decodeJsonBody();
        if ($input === null) {
            View::json(['error' => 'Dados inválidos.'], 400);
            return;
        }

        $parsed = $this->validateAndSanitize($input);
        if (isset($parsed['error'])) {
            View::json(['error' => $parsed['error']], 422);
            return;
        }

        $removedUrls = $this->repo->update((int) $gift['id'], $parsed['data'], $parsed['photos']);
        foreach ($removedUrls as $url) {
            $this->uploads->deletePhotoByUrl($url);
        }

        View::json([
            'slug' => $slug,
            'ready_url' => '/pronto/' . $slug,
            'gift_url' => '/p/' . $slug,
        ]);
    }

    public function deleteGift(string $slug): void
    {
        $token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
        if (!Security::verifyCsrf(is_string($token) ? $token : null)) {
            View::json(['error' => 'Sessão expirada.'], 403);
            return;
        }

        $gift = $this->repo->findBySlug($slug);
        if ($gift === null || $slug === 'exemplo' || !$this->canManage($gift)) {
            View::json(['error' => 'Você não tem permissão para excluir este presente.'], 403);
            return;
        }

        $urls = $this->repo->delete((int) $gift['id']);
        foreach ($urls as $url) {
            $this->uploads->deletePhotoByUrl($url);
        }

        View::json(['deleted' => true]);
    }

    private function canManage(array $gift): bool
    {
        if (in_array($gift['slug'] ?? '', ['exemplo', 'album-exemplo'], true)) {
            return false;
        }
        $userId = $this->auth->id();
        if ($userId !== null && (int) ($gift['user_id'] ?? 0) === $userId) {
            return true;
        }
        Security::startSession();
        $sessionToken = $_SESSION['created_tokens'][$gift['slug']] ?? '';
        return is_string($sessionToken) && $sessionToken !== '' && hash_equals((string) $gift['edit_token'], $sessionToken);
    }

    private function decodeJsonBody(): ?array
    {
        $raw = file_get_contents('php://input');
        $input = json_decode((string) $raw, true);
        return is_array($input) ? $input : null;
    }

    /**
     * @return array{error?: string, data?: array<string, mixed>, photos?: array<int, array{file_url: string, caption: string, moment_date: string}>}
     */
    private function validateAndSanitize(array $input): array
    {
        $format = (string) ($input['format'] ?? 'retrospectiva');
        if (!in_array($format, ['retrospectiva', 'album'], true)) {
            $format = 'retrospectiva';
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
            return ['error' => 'Informe os nomes do casal.'];
        }
        if ($startDate === '') {
            return ['error' => 'Informe a data em que tudo começou.'];
        }
        if (!in_array($theme, self::ALLOWED_THEMES, true)) {
            $theme = 'vinho';
        }

        $musicId = Security::extractYouTubeId($musicUrl);

        $maxPhotos = (int) $this->config['uploads']['max_photos_per_gift'];
        $photosInput = is_array($input['photos'] ?? null) ? array_slice($input['photos'], 0, $maxPhotos) : [];
        $photos = [];
        foreach ($photosInput as $p) {
            if (!is_array($p)) {
                continue;
            }
            $fileUrl = trim((string) ($p['file_url'] ?? ''));
            if ($fileUrl === '' || !$this->uploads->isAllowedPhotoUrl($fileUrl)) {
                continue;
            }
            $photos[] = [
                'file_url' => $fileUrl,
                'caption' => mb_substr(trim((string) ($p['caption'] ?? '')), 0, 240),
                'moment_date' => mb_substr(trim((string) ($p['moment_date'] ?? '')), 0, 40),
            ];
        }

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

        // Sanitize Album 3D widgets
        $albumInput = is_array($input['album'] ?? null) ? $input['album'] : [];
        $reasons = [];
        if (is_array($albumInput['reasons'] ?? null)) {
            foreach (array_slice($albumInput['reasons'], 0, 15) as $r) {
                $clean = mb_substr(trim((string) $r), 0, 220);
                if ($clean !== '') {
                    $reasons[] = $clean;
                }
            }
        }

        $openWhen = [];
        if (is_array($albumInput['open_when'] ?? null)) {
            foreach (array_slice($albumInput['open_when'], 0, 6) as $ow) {
                if (!is_array($ow)) {
                    continue;
                }
                $lbl = mb_substr(trim((string) ($ow['label'] ?? '')), 0, 90);
                $msg = mb_substr(trim((string) ($ow['message'] ?? '')), 0, 800);
                if ($lbl !== '' && $msg !== '') {
                    $openWhen[] = ['label' => $lbl, 'message' => $msg];
                }
            }
        }

        $propIn = is_array($albumInput['proposal'] ?? null) ? $albumInput['proposal'] : [];
        $proposal = [
            'enabled' => !empty($propIn['enabled']),
            'question' => mb_substr(trim((string) ($propIn['question'] ?? '')), 0, 180),
            'yes_message' => mb_substr(trim((string) ($propIn['yes_message'] ?? '')), 0, 240),
        ];

        return [
            'data' => [
                'format' => $format,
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
                'album' => [
                    'reasons' => $reasons,
                    'open_when' => $openWhen,
                    'proposal' => $proposal,
                ],
            ],
            'photos' => $photos,
        ];
    }
}
