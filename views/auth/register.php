<?php

declare(strict_types=1);

use App\Security;
?>
<section class="wizard-page">
    <div class="container auth-wrap">
        <div class="wizard-card">
            <p class="eyebrow">100% gratuito</p>
            <h1>Criar sua conta</h1>
            <p class="section-sub" style="margin-bottom:1.5rem;">
                Salve seus presentes no seu painel para adicionar novas fotos ou editar quando quiser, mantendo sempre o mesmo link e QR Code.
            </p>

            <?php if (!empty($error)): ?>
            <div class="alert-error"><?= Security::e($error) ?></div>
            <?php endif; ?>

            <form method="POST" action="/cadastrar" id="register-form">
                <input type="hidden" name="_csrf" value="<?= Security::e($csrfToken) ?>">
                <input type="hidden" name="claim_slug" value="<?= Security::e($claimSlug ?? '') ?>">
                <input type="hidden" name="claim_token" value="<?= Security::e($claimToken ?? '') ?>">

                <div class="field">
                    <label for="name">Seu nome</label>
                    <input type="text" id="name" name="name" class="input" value="<?= Security::e($name ?? '') ?>" placeholder="Ex: Pedro" maxlength="80" required autofocus>
                </div>

                <div class="field">
                    <label for="email">E-mail</label>
                    <input type="email" id="email" name="email" class="input" value="<?= Security::e($email ?? '') ?>" placeholder="voce@exemplo.com" maxlength="160" required>
                </div>

                <div class="field">
                    <label for="password">Senha (mínimo 6 caracteres)</label>
                    <input type="password" id="password" name="password" class="input" placeholder="Crie uma senha" minlength="6" required>
                </div>

                <?php if (!empty($turnstileSiteKey)): ?>
                <div class="field">
                    <div class="cf-turnstile" data-sitekey="<?= Security::e($turnstileSiteKey) ?>"></div>
                </div>
                <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
                <?php endif; ?>

                <button type="submit" class="btn btn-primary" style="width:100%;" id="register-submit-btn">Criar conta grátis</button>
            </form>

            <p class="auth-switch">
                Já tem conta?
                <a href="/entrar<?= !empty($claimSlug) ? '?claim=' . urlencode($claimSlug) . '&token=' . urlencode($claimToken) : '' ?>">Entrar</a>
            </p>
        </div>
    </div>
</section>
