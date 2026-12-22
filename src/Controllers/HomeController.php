<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Auth;
use App\GiftRepository;
use App\View;

final class HomeController
{
    public function __construct(
        private readonly GiftRepository $repo,
        private readonly Auth $auth,
        private readonly array $config
    ) {}

    public function index(): void
    {
        $totalGifts = $this->repo->countTotalGifts();

        View::render('home', [
            'pageTitle' => 'Lembrancinha — Presentes digitais gratuitos que emocionam',
            'metaDescription' => 'Crie uma retrospectiva animada do casal com fotos, música do YouTube, contador ao vivo, céu daquela noite e carta de amor. 100% gratuito, por link ou QR Code.',
            'totalGifts' => $totalGifts,
            'adsEnabled' => (bool) ($this->config['ads']['enabled'] ?? false),
            'currentUser' => $this->auth->user(),
        ]);
    }
}
