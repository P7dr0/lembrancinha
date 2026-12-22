<?php

declare(strict_types=1);

use App\Security;

$pageTitle = $pageTitle ?? 'Lembrancinha — Presentes digitais gratuitos';
$metaDescription = $metaDescription ?? 'Crie presentes digitais emocionantes com fotos, música e carta de amor — 100% gratuito.';
$noIndex = $noIndex ?? false;
$ogImage = $ogImage ?? '';
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= Security::e($pageTitle) ?></title>
    <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><rect width='100' height='100' rx='24' fill='%237B1E2E'/><text x='50%' y='56%' dominant-baseline='middle' text-anchor='middle' font-size='58' fill='%23FAF6F1'>✦</text></svg>">
    <meta name="description" content="<?= Security::e($metaDescription) ?>">
    <?php if ($noIndex): ?>
    <meta name="robots" content="noindex, nofollow">
    <?php endif; ?>

    <meta property="og:type" content="website">
    <meta property="og:title" content="<?= Security::e($pageTitle) ?>">
    <meta property="og:description" content="<?= Security::e($metaDescription) ?>">
    <?php if ($ogImage !== ''): ?>
    <meta property="og:image" content="<?= Security::e($ogImage) ?>">
    <?php endif; ?>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,500;0,600;0,700;1,400;1,500&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/assets/css/app.css">
</head>
<body>
    <header class="site-header">
        <div class="container header-inner">
            <a href="/" class="brand" aria-label="Lembrancinha — Página inicial">
                <span class="brand-mark" aria-hidden="true">✦</span>
                <span class="brand-name">Lembrancinha</span>
            </a>

            <nav class="site-nav" aria-label="Navegação principal">
                <a href="/#como-funciona">Como funciona</a>
                <a href="/p/exemplo">Ver exemplo</a>
                <?php if (!empty($currentUser)): ?>
                    <a href="/meus-presentes">Meus presentes</a>
                    <a href="/criar" class="btn btn-primary btn-sm">Criar grátis</a>
                    <form method="POST" action="/sair" style="display:inline;margin:0;">
                        <input type="hidden" name="_csrf" value="<?= Security::e(Security::csrfToken()) ?>">
                        <button type="submit" class="btn btn-ghost btn-sm">Sair</button>
                    </form>
                <?php else: ?>
                    <a href="/entrar">Entrar</a>
                    <a href="/criar" class="btn btn-primary btn-sm">Criar grátis</a>
                <?php endif; ?>
            </nav>
        </div>
    </header>

    <main>
        <?= $content ?>
    </main>

    <footer class="site-footer">
        <div class="container footer-inner">
            <div>
                <a href="/" class="brand">
                    <span class="brand-mark" aria-hidden="true">✦</span>
                    <span class="brand-name">Lembrancinha</span>
                </a>
                <p class="footer-note">
                    Presentes digitais feitos com carinho, 100% gratuitos e sem marca d'água.
                    Quem recebe abre direto no navegador — sem anúncios dentro da surpresa.
                </p>
            </div>
            <div class="footer-links">
                <a href="/criar">Criar Retrospectiva</a>
                <a href="/p/exemplo">Exemplo Real</a>
                <a href="/#como-funciona">Como Funciona</a>
            </div>
        </div>
    </footer>
</body>
</html>
