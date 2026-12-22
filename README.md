# Lembrancinha ✦

Plataforma **100% gratuita** em **PHP 8.2+ puro** para criar e compartilhar presentes digitais emocionantes (Retrospectiva Animada em Stories, e em breve Álbum Livro 3D).

## Recursos da Fase 1 (MVP)
- **Zero dependências externas no backend**: PHP 8.2+ puro com autoloader PSR-4, roteador próprio e PDO (SQLite por padrão em dev, pronto para MySQL em produção).
- **Retrospectiva em Stories (`/p/{slug}`)**:
  - 4 temas visuais (`Vinho`, `Noite`, `Vintage`, `Botânico`).
  - Contador de tempo juntos ao vivo (anos, meses, dias, horas, minutos e segundos).
  - Mapa estelar e fase real da lua daquela noite (calculado em JS no navegador).
  - Trilha sonora via **YouTube IFrame API** (zero custo de banda e sem direitos autorais).
  - Galeria de momentos com compressão automática para **WebP** no navegador antes do upload.
  - Quiz interativo do casal e carta de amor dentro de envelope lacrado.
  - Experiência 100% limpa e sem anúncios para quem recebe.
- **Editor guiado (`/criar`)** com prévia ao vivo em moldura de celular.
- **Entrega (`/pronto/{slug}`)**: link exclusivo, envio no WhatsApp, QR Code em PNG e cartão pronto para imprimir.

## Como rodar localmente

Requisitos: **PHP 8.2+** com extensões `pdo_sqlite` (ou `pdo_mysql`) e `fileinfo`.

```bash
php -S 0.0.0.0:8080 -t public public/router.php
```

Acesse:
- Landing page: `http://localhost:8080/`
- Exemplo real pré-populado: `http://localhost:8080/p/exemplo`
- Criar presente: `http://localhost:8080/criar`

## Deploy em produção (Hospedagem PHP / VPS)
1. Aponte o DocumentRoot do Apache/Nginx para a pasta `public/`.
2. Configure as variáveis de ambiente para MySQL (`DB_DRIVER=mysql`, `DB_HOST`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`) e `APP_URL`.
3. Dê permissão de escrita em `storage/uploads` (e `storage/database` se usar SQLite).
