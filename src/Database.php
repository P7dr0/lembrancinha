<?php

declare(strict_types=1);

namespace App;

use PDO;
use RuntimeException;

final class Database
{
    private static ?PDO $pdo = null;

    public static function connect(array $config): PDO
    {
        if (self::$pdo !== null) {
            return self::$pdo;
        }

        $db = $config['db'];
        $driver = $db['driver'] ?? 'sqlite';

        if ($driver === 'sqlite') {
            $path = $db['sqlite_path'];
            $dir = dirname($path);
            if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
                throw new RuntimeException("Não foi possível criar diretório do banco: {$dir}");
            }
            $pdo = new PDO('sqlite:' . $path);
            $pdo->exec('PRAGMA foreign_keys = ON;');
            $pdo->exec('PRAGMA journal_mode = WAL;');
        } elseif ($driver === 'mysql') {
            $dsn = sprintf(
                'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
                $db['host'],
                $db['port'],
                $db['database']
            );
            $pdo = new PDO($dsn, $db['username'], $db['password']);
        } else {
            throw new RuntimeException("Driver de banco não suportado: {$driver}");
        }

        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

        self::$pdo = $pdo;
        self::migrate($pdo, $driver);
        self::seedDemoIfMissing($pdo);
        self::seedAlbumDemoIfMissing($pdo);

        return self::$pdo;
    }

    private static function migrate(PDO $pdo, string $driver): void
    {
        $isMysql = $driver === 'mysql';
        $autoId = $isMysql
            ? 'INT UNSIGNED AUTO_INCREMENT PRIMARY KEY'
            : 'INTEGER PRIMARY KEY AUTOINCREMENT';
        $fkInt = $isMysql ? 'INT UNSIGNED' : 'INTEGER';
        $tableOpts = $isMysql ? ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci' : '';

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS users (
                id {$autoId},
                name VARCHAR(80) NOT NULL,
                email VARCHAR(160) NOT NULL UNIQUE,
                password_hash VARCHAR(255) NOT NULL,
                created_at VARCHAR(32) NOT NULL
            ){$tableOpts}
        ");

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS rate_limits (
                bucket_key VARCHAR(64) PRIMARY KEY,
                hits INTEGER NOT NULL DEFAULT 1,
                reset_at INTEGER NOT NULL
            ){$tableOpts}
        ");

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS gifts (
                id {$autoId},
                user_id {$fkInt} NULL,
                slug VARCHAR(80) NOT NULL UNIQUE,
                edit_token VARCHAR(64) NOT NULL,
                format VARCHAR(32) NOT NULL DEFAULT 'retrospectiva',
                theme VARCHAR(32) NOT NULL DEFAULT 'vinho',
                title VARCHAR(160) NOT NULL,
                partner_a VARCHAR(80) NOT NULL,
                partner_b VARCHAR(80) NOT NULL,
                start_date VARCHAR(32) NOT NULL,
                city VARCHAR(120) NOT NULL DEFAULT 'São Paulo, Brasil',
                music_provider VARCHAR(24) NOT NULL DEFAULT 'youtube',
                music_id VARCHAR(64) NOT NULL DEFAULT '',
                music_title VARCHAR(160) NOT NULL DEFAULT '',
                letter TEXT NOT NULL,
                quiz_json TEXT NOT NULL,
                album_json TEXT NULL,
                status VARCHAR(24) NOT NULL DEFAULT 'published',
                views_count INTEGER NOT NULL DEFAULT 0,
                created_at VARCHAR(32) NOT NULL,
                updated_at VARCHAR(32) NOT NULL
            ){$tableOpts}
        ");

        // Safe migrations for existing databases
        self::ensureGiftsColumn($pdo, $driver, 'user_id', 'INTEGER NULL', 'INT UNSIGNED NULL AFTER id');
        self::ensureGiftsColumn($pdo, $driver, 'album_json', "TEXT NOT NULL DEFAULT '{}'", 'TEXT NULL AFTER quiz_json');

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS gift_media (
                id {$autoId},
                gift_id {$fkInt} NOT NULL,
                file_url VARCHAR(255) NOT NULL,
                caption VARCHAR(240) NOT NULL DEFAULT '',
                moment_date VARCHAR(40) NOT NULL DEFAULT '',
                order_index INTEGER NOT NULL DEFAULT 0,
                created_at VARCHAR(32) NOT NULL,
                FOREIGN KEY (gift_id) REFERENCES gifts(id) ON DELETE CASCADE
            ){$tableOpts}
        ");
    }

    private static function ensureGiftsColumn(PDO $pdo, string $driver, string $name, string $sqliteDef, string $mysqlDef): void
    {
        if ($driver === 'sqlite') {
            $cols = $pdo->query('PRAGMA table_info(gifts)')->fetchAll();
            foreach ($cols as $col) {
                if (($col['name'] ?? '') === $name) {
                    return;
                }
            }
            $pdo->exec("ALTER TABLE gifts ADD COLUMN {$name} {$sqliteDef}");
        } else {
            $stmt = $pdo->query("SHOW COLUMNS FROM gifts LIKE '{$name}'");
            if (!$stmt->fetch()) {
                $pdo->exec("ALTER TABLE gifts ADD COLUMN {$name} {$mysqlDef}");
            }
        }
    }

    private static function seedDemoIfMissing(PDO $pdo): void
    {
        $stmt = $pdo->prepare('SELECT id FROM gifts WHERE slug = :slug LIMIT 1');
        $stmt->execute(['slug' => 'exemplo']);
        if ($stmt->fetch()) {
            return;
        }

        $now = gmdate('Y-m-d H:i:s');
        $quiz = [
            [
                'question' => 'Onde aconteceu o nosso primeiro café juntos?',
                'options' => ['Na padaria da esquina', 'Naquele café pequenininho da rua das flores', 'No shopping'],
                'answer' => 1,
            ],
            [
                'question' => 'Quem disse "eu te amo" primeiro?',
                'options' => ['Lucas, todo nervoso', 'Marina, sem pensar duas vezes', 'Os dois ao mesmo tempo'],
                'answer' => 0,
            ],
        ];

        $letter = "Marina,\n\nDesde aquele fim de tarde em que a gente perdeu a noção da hora conversando, a minha vida ficou mais leve e muito mais bonita.\n\nCada café apressado, cada viagem improvisada e até os domingos sem plano viram a minha memória favorita quando estou com você.\n\nObrigado por ser casa, riso fácil e parceria todos os dias. Que venham muitos outros capítulos da nossa história.\n\nCom todo o meu amor,\nLucas";

        $insert = $pdo->prepare('
            INSERT INTO gifts (
                slug, edit_token, format, theme, title, partner_a, partner_b,
                start_date, city, music_provider, music_id, music_title,
                letter, quiz_json, album_json, status, views_count, created_at, updated_at
            ) VALUES (
                :slug, :edit_token, :format, :theme, :title, :partner_a, :partner_b,
                :start_date, :city, :music_provider, :music_id, :music_title,
                :letter, :quiz_json, :album_json, :status, :views_count, :created_at, :updated_at
            )
        ');

        $insert->execute([
            'slug' => 'exemplo',
            'edit_token' => bin2hex(random_bytes(16)),
            'format' => 'retrospectiva',
            'theme' => 'vinho',
            'title' => 'Nossa História',
            'partner_a' => 'Lucas',
            'partner_b' => 'Marina',
            'start_date' => '2024-06-12T19:30',
            'city' => 'Florianópolis, Brasil',
            'music_provider' => 'youtube',
            'music_id' => 'GxldQ9eX2wo',
            'music_title' => 'Until I Found You — Stephen Sanchez',
            'letter' => $letter,
            'quiz_json' => json_encode($quiz, JSON_UNESCAPED_UNICODE),
            'album_json' => '{}',
            'status' => 'published',
            'views_count' => 0,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $giftId = (int) $pdo->lastInsertId();

        $photos = [
            [
                'file_url' => '/assets/demo/sunset.webp',
                'caption' => 'O pôr do sol em que a gente decidiu que queria caminhar lado a lado.',
                'moment_date' => 'Junho de 2024',
            ],
            [
                'file_url' => '/assets/demo/coffee.webp',
                'caption' => 'Nosso ritual favorito de sábado de manhã: café quente e conversa sem pressa.',
                'moment_date' => 'Setembro de 2024',
            ],
            [
                'file_url' => '/assets/demo/stars.webp',
                'caption' => 'A noite em que olhamos as estrelas e fizemos planos para os próximos dez anos.',
                'moment_date' => 'Janeiro de 2025',
            ],
        ];

        $mediaStmt = $pdo->prepare('
            INSERT INTO gift_media (gift_id, file_url, caption, moment_date, order_index, created_at)
            VALUES (:gift_id, :file_url, :caption, :moment_date, :order_index, :created_at)
        ');

        foreach ($photos as $idx => $photo) {
            $mediaStmt->execute([
                'gift_id' => $giftId,
                'file_url' => $photo['file_url'],
                'caption' => $photo['caption'],
                'moment_date' => $photo['moment_date'],
                'order_index' => $idx,
                'created_at' => $now,
            ]);
        }
    }

    private static function seedAlbumDemoIfMissing(PDO $pdo): void
    {
        $stmt = $pdo->prepare('SELECT id FROM gifts WHERE slug = :slug LIMIT 1');
        $stmt->execute(['slug' => 'album-exemplo']);
        if ($stmt->fetch()) {
            return;
        }

        $now = gmdate('Y-m-d H:i:s');
        $album = [
            'reasons' => [
                'O jeito como você ri de olhos fechados quando algo te surpreende.',
                'A paz que eu sinto só de encostar a cabeça no seu ombro no fim do dia.',
                'Como você transforma qualquer café simples no melhor programa da semana.',
                'A forma carinhosa com que você cuida de quem ama.',
                'Porque com você, até o silêncio é confortável e bonito.',
            ],
            'open_when' => [
                [
                    'label' => 'Quando estiver com saudade',
                    'message' => 'Feche os olhos por cinco segundos e lembra do nosso último abraço demorado. Eu provavelmente estou pensando em você agora mesmo.',
                ],
                [
                    'label' => 'Num dia difícil',
                    'message' => 'Respira fundo, amor. Você não precisa carregar tudo sozinha — eu estou aqui, do seu lado, para dividir o peso e celebrar quando passar.',
                ],
                [
                    'label' => 'Quando quiser sorrir',
                    'message' => 'Lembra daquela vez em que a gente errou o caminho e acabou descobrindo a melhor vista da viagem? Meu lugar favorito sempre vai ser perdido com você.',
                ],
            ],
            'proposal' => [
                'enabled' => true,
                'question' => 'Aceita continuar escrevendo esse livro comigo por muitos e muitos anos?',
                'yes_message' => 'Sabia que você ia dizer sim! Prometo cuidar da nossa história todos os dias ♥',
            ],
        ];

        $letter = "Meu amor,\n\nGuardei neste pequeno livro algumas das páginas que mais aquecem o meu coração.\n\nCada foto, cada música e cada motivo aqui dentro é só um lembrete de como eu tenho sorte de dividir a vida com você.\n\nQue a gente nunca perca a vontade de colecionar capítulos novos juntos.\n\nPara sempre seu,\nLucas";

        $insert = $pdo->prepare('
            INSERT INTO gifts (
                slug, edit_token, format, theme, title, partner_a, partner_b,
                start_date, city, music_provider, music_id, music_title,
                letter, quiz_json, album_json, status, views_count, created_at, updated_at
            ) VALUES (
                :slug, :edit_token, :format, :theme, :title, :partner_a, :partner_b,
                :start_date, :city, :music_provider, :music_id, :music_title,
                :letter, :quiz_json, :album_json, :status, 0, :created_at, :updated_at
            )
        ');

        $insert->execute([
            'slug' => 'album-exemplo',
            'edit_token' => bin2hex(random_bytes(16)),
            'format' => 'album',
            'theme' => 'vinho',
            'title' => 'Nosso Livro de Memórias',
            'partner_a' => 'Lucas',
            'partner_b' => 'Marina',
            'start_date' => '2024-06-12T19:30',
            'city' => 'Florianópolis, Brasil',
            'music_provider' => 'youtube',
            'music_id' => 'GxldQ9eX2wo',
            'music_title' => 'Until I Found You — Stephen Sanchez',
            'letter' => $letter,
            'quiz_json' => '[]',
            'album_json' => json_encode($album, JSON_UNESCAPED_UNICODE),
            'status' => 'published',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $giftId = (int) $pdo->lastInsertId();
        $photos = [
            [
                'file_url' => '/assets/demo/sunset.webp',
                'caption' => 'Nosso primeiro pôr do sol caminhando de mãos dadas.',
                'moment_date' => 'Junho de 2024',
            ],
            [
                'file_url' => '/assets/demo/coffee.webp',
                'caption' => 'Café da manhã de sábado que virou tradição.',
                'moment_date' => 'Setembro de 2024',
            ],
            [
                'file_url' => '/assets/demo/stars.webp',
                'caption' => 'Olhando o céu estrelado e planejando o futuro.',
                'moment_date' => 'Janeiro de 2025',
            ],
        ];

        $mediaStmt = $pdo->prepare('
            INSERT INTO gift_media (gift_id, file_url, caption, moment_date, order_index, created_at)
            VALUES (:gift_id, :file_url, :caption, :moment_date, :order_index, :created_at)
        ');
        foreach ($photos as $idx => $photo) {
            $mediaStmt->execute([
                'gift_id' => $giftId,
                'file_url' => $photo['file_url'],
                'caption' => $photo['caption'],
                'moment_date' => $photo['moment_date'],
                'order_index' => $idx,
                'created_at' => $now,
            ]);
        }
    }
}
