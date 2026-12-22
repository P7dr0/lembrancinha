<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Auth;
use App\GiftRepository;
use App\RateLimiter;
use App\Security;
use App\TurnstileVerifier;
use App\View;

final class AuthController
{
    public function __construct(
        private readonly Auth $auth,
        private readonly GiftRepository $repo,
        private readonly RateLimiter $limiter,
        private readonly TurnstileVerifier $turnstile
    ) {}

    public function showLogin(): void
    {
        if ($this->auth->check()) {
            header('Location: /meus-presentes');
            exit;
        }

        View::render('auth/login', [
            'pageTitle' => 'Entrar — Lembrancinha',
            'metaDescription' => 'Acesse sua conta gratuita para gerenciar e editar seus presentes digitais.',
            'noIndex' => true,
            'csrfToken' => Security::csrfToken(),
            'error' => '',
            'email' => '',
            'claimSlug' => trim((string) ($_GET['claim'] ?? '')),
            'claimToken' => trim((string) ($_GET['token'] ?? '')),
            'currentUser' => null,
        ]);
    }

    public function login(): void
    {
        $token = (string) ($_POST['_csrf'] ?? '');
        $email = trim((string) ($_POST['email'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        $claimSlug = trim((string) ($_POST['claim_slug'] ?? ''));
        $claimToken = trim((string) ($_POST['claim_token'] ?? ''));

        if (!Security::verifyCsrf($token)) {
            $this->renderLoginError('Sessão expirada. Tente novamente.', $email, $claimSlug, $claimToken);
            return;
        }

        if (!$this->limiter->allow('login', 15, 900)) {
            $this->renderLoginError('Muitas tentativas em pouco tempo. Aguarde alguns minutos.', $email, $claimSlug, $claimToken);
            return;
        }

        $res = $this->auth->attempt($email, $password);
        if (!$res['ok']) {
            $this->renderLoginError((string) $res['error'], $email, $claimSlug, $claimToken);
            return;
        }

        if ($claimSlug !== '' && $claimToken !== '') {
            $this->repo->claimGiftByToken($claimSlug, $claimToken, (int) $res['user']['id']);
        }

        header('Location: /meus-presentes');
        exit;
    }

    public function showRegister(): void
    {
        if ($this->auth->check()) {
            header('Location: /meus-presentes');
            exit;
        }

        View::render('auth/register', [
            'pageTitle' => 'Criar conta grátis — Lembrancinha',
            'metaDescription' => 'Crie sua conta gratuita para salvar, editar fotos e gerenciar seus presentes digitais.',
            'noIndex' => true,
            'csrfToken' => Security::csrfToken(),
            'error' => '',
            'name' => '',
            'email' => '',
            'claimSlug' => trim((string) ($_GET['claim'] ?? '')),
            'claimToken' => trim((string) ($_GET['token'] ?? '')),
            'turnstileSiteKey' => $this->turnstile->isEnabled() ? $this->turnstile->siteKey() : '',
            'currentUser' => null,
        ]);
    }

    public function register(): void
    {
        $token = (string) ($_POST['_csrf'] ?? '');
        $name = trim((string) ($_POST['name'] ?? ''));
        $email = trim((string) ($_POST['email'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        $claimSlug = trim((string) ($_POST['claim_slug'] ?? ''));
        $claimToken = trim((string) ($_POST['claim_token'] ?? ''));

        if (!Security::verifyCsrf($token)) {
            $this->renderRegisterError('Sessão expirada. Tente novamente.', $name, $email, $claimSlug, $claimToken);
            return;
        }

        if (!$this->limiter->allow('register', 10, 3600)) {
            $this->renderRegisterError('Muitos cadastros a partir deste endereço. Tente novamente mais tarde.', $name, $email, $claimSlug, $claimToken);
            return;
        }

        if (!$this->turnstile->verify($_POST['cf-turnstile-response'] ?? null)) {
            $this->renderRegisterError('Verificação anti-robô falhou. Tente novamente.', $name, $email, $claimSlug, $claimToken);
            return;
        }

        $res = $this->auth->register($name, $email, $password);
        if (!$res['ok']) {
            $this->renderRegisterError((string) $res['error'], $name, $email, $claimSlug, $claimToken);
            return;
        }

        if ($claimSlug !== '' && $claimToken !== '') {
            $this->repo->claimGiftByToken($claimSlug, $claimToken, (int) $res['user']['id']);
        }

        header('Location: /meus-presentes');
        exit;
    }

    public function logout(): void
    {
        $token = (string) ($_POST['_csrf'] ?? '');
        if (Security::verifyCsrf($token)) {
            $this->auth->logout();
        }
        header('Location: /');
        exit;
    }

    private function renderLoginError(string $error, string $email, string $claimSlug, string $claimToken): void
    {
        http_response_code(422);
        View::render('auth/login', [
            'pageTitle' => 'Entrar — Lembrancinha',
            'metaDescription' => 'Acesse sua conta gratuita.',
            'noIndex' => true,
            'csrfToken' => Security::csrfToken(),
            'error' => $error,
            'email' => $email,
            'claimSlug' => $claimSlug,
            'claimToken' => $claimToken,
            'currentUser' => null,
        ]);
    }

    private function renderRegisterError(string $error, string $name, string $email, string $claimSlug, string $claimToken): void
    {
        http_response_code(422);
        View::render('auth/register', [
            'pageTitle' => 'Criar conta grátis — Lembrancinha',
            'metaDescription' => 'Crie sua conta gratuita.',
            'noIndex' => true,
            'csrfToken' => Security::csrfToken(),
            'error' => $error,
            'name' => $name,
            'email' => $email,
            'claimSlug' => $claimSlug,
            'claimToken' => $claimToken,
            'turnstileSiteKey' => $this->turnstile->isEnabled() ? $this->turnstile->siteKey() : '',
            'currentUser' => null,
        ]);
    }
}
