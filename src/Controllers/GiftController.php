<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Auth;
use App\GiftRepository;
use App\Security;
use App\View;

final class GiftController
{
    public function __construct(
        private readonly GiftRepository $repo,
        private readonly Auth $auth,
        private readonly array $config
    ) {}

    public function show(string $slug): void
    {
        $gift = $this->repo->findBySlug($slug);
        if ($gift === null) {
            http_response_code(404);
            View::render('errors/404', [
                'pageTitle' => 'Presente não encontrado — Lembrancinha',
                'metaDescription' => 'Este presente não existe ou foi removido.',
                'noIndex' => true,
                'currentUser' => $this->auth->user(),
            ]);
            return;
        }

        $this->repo->incrementViews((int) $gift['id']);

        $baseUrl = Security::baseUrl($this->config);
        $coverPhoto = $gift['photos'][0]['file_url'] ?? '/assets/demo/sunset.webp';
        $ogImage = str_starts_with($coverPhoto, 'http') ? $coverPhoto : $baseUrl . $coverPhoto;

        $template = ($gift['format'] ?? 'retrospectiva') === 'album'
            ? 'gift/album'
            : 'gift/stories';

        View::render($template, [
            'pageTitle' => $gift['partner_a'] . ' & ' . $gift['partner_b'] . ' — ' . $gift['title'],
            'metaDescription' => 'Um presente especial preparado com carinho para ' . $gift['partner_b'] . '.',
            'ogImage' => $ogImage,
            'noIndex' => !in_array($slug, ['exemplo', 'album-exemplo'], true),
            'gift' => $gift,
        ], null);
    }

    public function ready(string $slug): void
    {
        $gift = $this->repo->findBySlug($slug);
        if ($gift === null) {
            http_response_code(404);
            View::render('errors/404', [
                'pageTitle' => 'Presente não encontrado — Lembrancinha',
                'metaDescription' => 'Este presente não existe ou foi removido.',
                'noIndex' => true,
                'currentUser' => $this->auth->user(),
            ]);
            return;
        }

        $baseUrl = Security::baseUrl($this->config);
        $shareUrl = $baseUrl . '/p/' . $gift['slug'];
        $currentUser = $this->auth->user();

        Security::startSession();
        $sessionToken = $_SESSION['created_tokens'][$gift['slug']] ?? '';
        $canClaim = $currentUser === null && empty($gift['user_id']) && is_string($sessionToken) && $sessionToken !== '';
        $canEdit = ($currentUser !== null && (int) ($gift['user_id'] ?? 0) === (int) $currentUser['id'])
            || ($sessionToken !== '' && hash_equals((string) $gift['edit_token'], (string) $sessionToken));

        View::render('ready', [
            'pageTitle' => 'Seu presente está pronto! — Lembrancinha',
            'metaDescription' => 'Compartilhe o link, baixe o QR Code ou imprima o cartão do seu presente.',
            'noIndex' => true,
            'gift' => $gift,
            'shareUrl' => $shareUrl,
            'adsEnabled' => (bool) ($this->config['ads']['enabled'] ?? false),
            'currentUser' => $currentUser,
            'canClaim' => $canClaim,
            'claimToken' => $canClaim ? $sessionToken : '',
            'canEdit' => $canEdit,
        ]);
    }
}
