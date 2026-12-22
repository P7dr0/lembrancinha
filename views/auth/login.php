<?php

declare(strict_types=1);

use App\Security;
?>
<section class="wizard-page">
    <div class="container auth-wrap">
        <div class="wizard-card">
            <p class="eyebrow">Área do criador</p>
            <h1>Entrar na sua conta</h1>
            <p class="section-sub" style="margin-bottom:1.5rem;">
                Acesse para editar fotos, atualizar cartas ou gerenciar seus presentes gratuitos.
            </p>

            <?php if (!empty($error)): ?>
            <div class="alert-error"><?= Security::e($error) ?></div>
            <?php endif; ?>

            <form method="POST" action="/entrar" id="login-form">
                <input type="hidden" name="_csrf" value="<?= Security::e($csrfToken) ?>">
                <input type="hidden" name="claim_slug" value="<?= Security::e($claimSlug ?? '') ?>">
                <input type="hidden" name="claim_token" value="<?= Security::e($claimToken ?? '') ?>">

                <div class="field">
                    <label for="email">E-mail</label>
                    <input type="email" id="email" name="email" class="input" value="<?= Security::e($email ?? '') ?>" placeholder="voce@exemplo.com" required autofocus>
                </div>

                <div class="field">
                    <label for="password">Senha</label>
                    <input type="password" id="password" name="password" class="input" placeholder="Sua senha" required>
                </div>

                <button type="submit" class="btn btn-primary" style="width:100%;" id="login-submit-btn">Entrar</button>
            </form>

            <p class="auth-switch">
                Ainda não tem conta?
                <a href="/cadastrar<?= !empty($claimSlug) ? '?claim=' . urlencode($claimSlug) . '&token=' . urlencode($claimToken) : '' ?>">Criar conta grátis</a>
            </p>
        </div>
    </div>
</section>
