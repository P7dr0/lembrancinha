<?php

declare(strict_types=1);

/**
 * Copie este arquivo para `config/local.php` e preencha com os dados do seu servidor
 * (por exemplo, InfinityFree / cPanel / VPS).
 *
 * O arquivo `config/local.php` está no `.gitignore` para nunca vazar suas senhas no GitHub.
 */
return [
    // URL pública completa do seu site (sem barra no final)
    'base_url' => 'https://seu-dominio.infinityfreeapp.com',

    // Banco de dados MySQL (dados disponíveis em "MySQL Databases" no painel da InfinityFree)
    'db' => [
        'driver' => 'mysql',
        'host' => 'sqlXXX.infinityfree.com',
        'port' => '3306',
        'database' => 'if0_XXXXXXXX_lembrancinha',
        'username' => 'if0_XXXXXXXX',
        'password' => 'SUA_SENHA_MYSQL_AQUI',
    ],

    // Storage de fotos: 'local' funciona direto no InfinityFree (sem precisar configurar R2)
    'storage' => [
        'driver' => 'local',
    ],

    // Opcional: Cloudflare Turnstile anti-bot (deixe vazio para desativar)
    'turnstile' => [
        'site_key' => '',
        'secret_key' => '',
    ],

    // Opcional: Google AdSense (exibido apenas fora dos presentes /p/{slug})
    'ads' => [
        'enabled' => false,
        'client_id' => '',
    ],
];
