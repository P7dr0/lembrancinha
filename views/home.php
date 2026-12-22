<?php

declare(strict_types=1);

use App\Security;
?>
<section class="hero">
    <div class="container hero-grid">
        <div class="hero-copy">
            <p class="eyebrow">100% gratuito · Sem cadastro para quem recebe</p>
            <h1>Conte a história de vocês num presente que emociona.</h1>
            <p class="hero-lead">
                Monte pelo celular uma <strong>Retrospectiva em Stories</strong> ou um <strong>Álbum Interativo em Livro 3D</strong>
                com fotos, música do YouTube, vitrola, pote de motivos, céu daquela noite e carta lacrada.
                Entregue por link ou QR Code — de graça, para sempre.
            </p>

            <div class="hero-actions">
                <a href="/criar" id="cta-create-hero" class="btn btn-primary btn-lg">Criar grátis agora</a>
                <a href="/p/album-exemplo" id="cta-album-demo" class="btn btn-secondary btn-lg">Folhear Livro 3D</a>
                <a href="/p/exemplo" id="cta-demo-hero" class="btn btn-ghost btn-lg">Ver Stories</a>
            </div>

            <dl class="hero-meta">
                <div>
                    <dt>Preço</dt>
                    <dd>R$ 0,00</dd>
                </div>
                <div>
                    <dt>Formatos</dt>
                    <dd>Stories &amp; Livro 3D</dd>
                </div>
                <div>
                    <dt>Entrega</dt>
                    <dd>Link + QR Code</dd>
                </div>
            </dl>
        </div>

        <div class="hero-showcase" aria-label="Prévia de uma retrospectiva no celular">
            <div class="phone-frame">
                <div class="phone-notch" aria-hidden="true"></div>
                <div class="phone-screen">
                    <div class="mock-bars" aria-hidden="true">
                        <span class="done"></span>
                        <span class="active"></span>
                        <span></span>
                        <span></span>
                        <span></span>
                    </div>
                    <img src="/assets/demo/sunset.webp" alt="Casal caminhando na praia ao pôr do sol" class="mock-photo">
                    <div class="mock-overlay">
                        <span class="mock-tag">Nossa História</span>
                        <h2 class="mock-names">Lucas &amp; Marina</h2>
                        <p class="mock-caption">“O pôr do sol em que a gente decidiu caminhar lado a lado.”</p>
                        <div class="mock-music">
                            <span class="music-dot" aria-hidden="true">♪</span>
                            <span>Until I Found You · Stephen Sanchez</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<section id="o-que-vem" class="section section-tinted">
    <div class="container">
        <div class="section-head">
            <p class="eyebrow">Tudo incluso, sem planos pagos</p>
            <h2>O que vem dentro da Retrospectiva</h2>
            <p class="section-sub">
                Enquanto outros sites cobram por cada detalhe ou tiram seu presente do ar em 24 horas,
                no Lembrancinha todas as experiências são liberadas gratuitamente.
            </p>
        </div>

        <div class="features-grid">
            <article class="feature-item">
                <span class="feature-num">01</span>
                <h3>Contador de tempo ao vivo</h3>
                <p>Anos, meses, dias, horas, minutos e segundos desde o dia em que tudo começou, atualizando em tempo real.</p>
            </article>

            <article class="feature-item">
                <span class="feature-num">02</span>
                <h3>A música de vocês</h3>
                <p>Cole qualquer link do YouTube e a trilha sonora acompanha toda a retrospectiva enquanto quem você ama assiste.</p>
            </article>

            <article class="feature-item">
                <span class="feature-num">03</span>
                <h3>O céu daquela noite</h3>
                <p>Mapa estelar e fase exata da lua calculados para a data especial de vocês, desenhados diretamente na tela.</p>
            </article>

            <article class="feature-item">
                <span class="feature-num">04</span>
                <h3>Linha do tempo com fotos</h3>
                <p>Até 15 fotos otimizadas automaticamente no navegador, com legendas, datas e transições suaves em tela cheia.</p>
            </article>

            <article class="feature-item">
                <span class="feature-num">05</span>
                <h3>Carta num envelope interativo</h3>
                <p>Sua declaração guardada num envelope lacrado que se abre ao toque, com tipografia pensada para emocionar.</p>
            </article>

            <article class="feature-item">
                <span class="feature-num">06</span>
                <h3>Quiz do casal &amp; QR Code</h3>
                <p>Perguntas divertidas sobre a história de vocês + link exclusivo, QR Code em PNG e cartão pronto para imprimir.</p>
            </article>
        </div>
    </div>
</section>

<section id="como-funciona" class="section">
    <div class="container">
        <div class="section-head">
            <p class="eyebrow">Pronto em menos de 3 minutos</p>
            <h2>Como funciona</h2>
        </div>

        <ol class="steps-list">
            <li>
                <span class="step-index">1</span>
                <div>
                    <h3>Conte a história de vocês</h3>
                    <p>Preencha os nomes, a data especial, cole o link da música no YouTube e escolha o tema visual.</p>
                </div>
            </li>
            <li>
                <span class="step-index">2</span>
                <div>
                    <h3>Adicione fotos, carta e quiz</h3>
                    <p>Selecione suas fotos favoritas direto da galeria do celular, escreva sua carta e acompanhe a prévia ao vivo.</p>
                </div>
            </li>
            <li>
                <span class="step-index">3</span>
                <div>
                    <h3>Entregue por link ou QR Code</h3>
                    <p>Mande pelo WhatsApp ou imprima o cartão com QR Code para colocar junto de flores, chocolates ou uma caixinha.</p>
                </div>
            </li>
        </ol>

        <div class="center-cta">
            <a href="/criar" class="btn btn-primary btn-lg">Começar agora — é grátis</a>
        </div>
    </div>
</section>

<section class="container ad-container" aria-label="Espaço de apoio">
    <div class="ad-slot">
        <span class="ad-label">Apoio</span>
        <p>
            O <strong>Lembrancinha</strong> se mantém gratuito com anúncios discretos apenas nas páginas de criação —
            <strong>nunca dentro do presente que seu amor vai abrir</strong>.
        </p>
    </div>
</section>
