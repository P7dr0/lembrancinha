<?php

declare(strict_types=1);

use App\Security;
?>
<section class="wizard-page">
    <div class="container">
        <div class="dashboard-head">
            <div>
                <p class="eyebrow">Olá, <?= Security::e($currentUser['name']) ?></p>
                <h1>Meus Presentes</h1>
            </div>
            <a href="/criar" class="btn btn-primary">+ Criar novo presente</a>
        </div>

        <?php if (empty($gifts)): ?>
        <div class="wizard-card empty-state">
            <h2>Você ainda não criou nenhum presente</h2>
            <p class="section-sub" style="margin-bottom:1.5rem;">
                Monte sua primeira retrospectiva animada com fotos, música do YouTube e carta de amor — leva menos de 3 minutos.
            </p>
            <a href="/criar" class="btn btn-primary">Criar minha primeira retrospectiva</a>
        </div>
        <?php else: ?>
        <div class="gifts-grid">
            <?php foreach ($gifts as $gift): ?>
            <?php $cover = $gift['cover_url'] ?: '/assets/demo/sunset.webp'; ?>
            <article class="gift-card" data-gift-slug="<?= Security::e($gift['slug']) ?>">
                <a href="/p/<?= Security::e($gift['slug']) ?>" class="gift-card-cover">
                    <img src="<?= Security::e($cover) ?>" alt="<?= Security::e($gift['partner_a'] . ' & ' . $gift['partner_b']) ?>" loading="lazy">
                    <span class="gift-theme-pill">
                        <?= ($gift['format'] ?? 'retrospectiva') === 'album' ? 'Livro 3D' : 'Stories' ?> · <?= Security::e(ucfirst((string) $gift['theme'])) ?>
                    </span>
                </a>
                <div class="gift-card-body">
                    <p class="gift-card-meta">
                        <?= (int) $gift['views_count'] ?> <?= (int) $gift['views_count'] === 1 ? 'abertura' : 'aberturas' ?>
                        · <?= (int) $gift['photos_count'] ?> <?= (int) $gift['photos_count'] === 1 ? 'foto' : 'fotos' ?>
                    </p>
                    <h3><?= Security::e($gift['partner_a']) ?> &amp; <?= Security::e($gift['partner_b']) ?></h3>
                    <p class="gift-card-title"><?= Security::e($gift['title']) ?></p>

                    <div class="gift-card-actions">
                        <a href="/p/<?= Security::e($gift['slug']) ?>" class="btn btn-primary btn-sm">Abrir</a>
                        <a href="/pronto/<?= Security::e($gift['slug']) ?>" class="btn btn-secondary btn-sm">QR Code</a>
                        <a href="/editar/<?= Security::e($gift['slug']) ?>" class="btn btn-secondary btn-sm">Editar</a>
                        <button type="button" class="btn btn-ghost btn-sm btn-danger" data-delete-slug="<?= Security::e($gift['slug']) ?>">Excluir</button>
                    </div>
                </div>
            </article>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>
</section>

<script>
(function () {
    const csrf = <?= json_encode($csrfToken) ?>;
    document.querySelectorAll('[data-delete-slug]').forEach((btn) => {
        btn.addEventListener('click', async () => {
            const slug = btn.getAttribute('data-delete-slug');
            if (!confirm('Tem certeza que deseja excluir definitivamente este presente e todas as fotos dele?')) {
                return;
            }
            btn.disabled = true;
            btn.textContent = 'Excluindo...';
            try {
                const res = await fetch('/api/gifts/' + encodeURIComponent(slug) + '/delete', {
                    method: 'POST',
                    headers: { 'X-CSRF-Token': csrf }
                });
                if (!res.ok) {
                    const data = await res.json().catch(() => ({}));
                    throw new Error(data.error || 'Erro ao excluir.');
                }
                const card = btn.closest('.gift-card');
                if (card) card.remove();
                if (!document.querySelector('.gift-card')) {
                    window.location.reload();
                }
            } catch (err) {
                alert(err.message || 'Não foi possível excluir.');
                btn.disabled = false;
                btn.textContent = 'Excluir';
            }
        });
    });
})();
</script>
