<?php

declare(strict_types=1);

namespace App\Controllers;

use App\GiftRepository;
use App\Security;
use App\View;

final class GiftController
{
    public function __construct(
        private readonly GiftRepository $repo,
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
            ]);
            return;
        }

        $this->repo->incrementViews((int) $gift['id']);

        $baseUrl = Security::baseUrl($this->config);
        $coverPhoto = $gift['photos'][0]['file_url'] ?? '/assets/demo/sunset.webp';

        View::render('gift/stories', [
            'pageTitle' => $gift['partner_a'] . ' & ' . $gift['partner_b'] . ' — ' . $gift['title'],
            'metaDescription' => 'Um presente especial preparado com carinho para ' . $gift['partner_b'] . '.',
            'ogImage' => $baseUrl . $coverPhoto,
            'noIndex' => $slug !== 'exemplo',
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
            ]);
            return;
        }

        $baseUrl = Security::baseUrl($this->config);
        $shareUrl = $baseUrl . '/p/' . $gift['slug'];

        View::render('ready', [
            'pageTitle' => 'Seu presente está pronto! — Lembrancinha',
            'metaDescription' => 'Compartilhe o link, baixe o QR Code ou imprima o cartão do seu presente.',
            'noIndex' => true,
            'gift' => $gift,
            'shareUrl' => $shareUrl,
            'adsEnabled' => (bool) ($this->config['ads']['enabled'] ?? false),
        ]);
    }
}
