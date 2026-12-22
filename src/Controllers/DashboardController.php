<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Auth;
use App\GiftRepository;
use App\Security;
use App\View;

final class DashboardController
{
    public function __construct(
        private readonly Auth $auth,
        private readonly GiftRepository $repo
    ) {}

    public function index(): void
    {
        $user = $this->auth->user();
        if ($user === null) {
            header('Location: /entrar');
            exit;
        }

        $gifts = $this->repo->findByUserId((int) $user['id']);

        View::render('dashboard', [
            'pageTitle' => 'Meus Presentes — Lembrancinha',
            'metaDescription' => 'Gerencie, edite ou compartilhe seus presentes digitais.',
            'noIndex' => true,
            'currentUser' => $user,
            'gifts' => $gifts,
            'csrfToken' => Security::csrfToken(),
        ]);
    }
}
