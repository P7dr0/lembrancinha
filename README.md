# Lembrancinha ✦

Plataforma **100% gratuita** em **PHP 8.2+ puro** para criar e compartilhar presentes digitais emocionantes (Retrospectiva Animada em Stories, e em breve Álbum Livro 3D).

## Recursos Implementados

### Fase 1 — MVP Retrospectiva em Stories
- **Zero dependências externas no backend**: PHP 8.2+ puro com autoloader PSR-4, roteador próprio e PDO (SQLite por padrão em dev, pronto para MySQL em produção).
- **Retrospectiva em Stories (`/p/{slug}`)**: 4 temas (`Vinho`, `Noite`, `Vintage`, `Botânico`), contador ao vivo, mapa estelar + fase real da lua em Canvas, música via **YouTube IFrame API**, galeria de momentos com compressão automática **WebP** no navegador, quiz interativo e carta em envelope lacrado.
- **Entrega (`/pronto/{slug}`)**: link exclusivo, envio no WhatsApp, QR Code em PNG (gerador local em JS puro, sem CDN) e cartão pronto para imprimir.

### Fase 2 — Contas, Painel, Cloudflare R2 & Segurança Pública
- **Contas de criador (`/entrar`, `/cadastrar`, `/sair`)**: senhas com `password_hash`, CSRF e proteção de sessão. Presentes criados sem login podem ser vinculados à conta na tela `/pronto/{slug}`.
- **Painel Meus Presentes (`/meus-presentes`)**: visão dos seus presentes, contagem de aberturas, atalho de QR Code, **edição completa (`/editar/{slug}`)** mantendo o mesmo link/QR Code, e **exclusão definitiva** (apagando também as fotos no storage).
- **Storage plugável (Local ou Cloudflare R2)**: driver `R2Storage` implementado com **AWS Signature Version 4 em PHP puro** (zero Composer, egress gratuito).
- **Proteção anti-abuso**: rate-limiting persistido no banco (`rate_limits`) para login, uploads e criação + integração pronta com **Cloudflare Turnstile** via variáveis de ambiente.

### Fase 3 — Álbum Interativo (Livro 3D) & Micro-Interações
- **Motor de Livro 3D (`/p/{slug}` com `format=album`)**: páginas que viram em 3D (clique, swipe ou teclado) com som sutil de folha sintetizado via **Web Audio API** (zero arquivos de áudio externos).
- **Widgets exclusivos**: capa dura com moldura em arco dourado, sumário clicável, contador ao vivo, **Vitrola** com disco de vinil girando sincronizado ao YouTube, céu daquela noite, fotos em polaroid com washi tape, **Pote de Motivos** com rolha interativa, **Cartas “Abra quando...”**, **Carta lacrada com cera** e página **“Aceita?”** (com botão “Não” que foge e confetes no “Sim”).
- Exemplo pronto: `http://localhost:8080/p/album-exemplo`.

## Como rodar localmente

Requisitos: **PHP 8.2+** com extensões `pdo_sqlite` (ou `pdo_mysql`) e `fileinfo`.

```bash
php -S 0.0.0.0:8080 -t public public/router.php
```

Acesse:
- Landing page: `http://localhost:8080/`
- Exemplo Stories: `http://localhost:8080/p/exemplo`
- Exemplo Livro 3D: `http://localhost:8080/p/album-exemplo`
- Criar presente: `http://localhost:8080/criar`
- Entrar / Cadastrar: `http://localhost:8080/entrar` · `http://localhost:8080/cadastrar`

## Variáveis de Ambiente para Produção

| Variável | Descrição | Padrão |
|---|---|---|
| `APP_URL` | URL pública do site (ex: `https://lembrancinha.com.br`) | auto-detect |
| `DB_DRIVER` | `sqlite` ou `mysql` | `sqlite` |
| `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | Credenciais MySQL | — |
| `STORAGE_DRIVER` | `local` ou `r2` (Cloudflare R2) | `local` |
| `R2_ACCOUNT_ID`, `R2_ACCESS_KEY_ID`, `R2_SECRET_ACCESS_KEY`, `R2_BUCKET`, `R2_PUBLIC_URL` | Credenciais Cloudflare R2 | — |
| `TURNSTILE_SITE_KEY`, `TURNSTILE_SECRET_KEY` | Chaves Cloudflare Turnstile (anti-bot gratuito) | desativado |

## Deploy rápido no InfinityFree (Hospedagem PHP Gratuita)
1. Copie `config/local.example.php` para `config/local.php` e preencha `base_url` e os 4 dados do MySQL do painel da InfinityFree.
2. Envie via FTP (FileZilla) para dentro de `/htdocs/`: `.htaccess`, `config/`, `public/`, `src/`, `storage/` e `views/`.
3. Confirme que o PHP da conta está em **8.2+** e acesse o domínio — as tabelas MySQL e os exemplos `/p/exemplo` e `/p/album-exemplo` são criados automaticamente na primeira visita.
