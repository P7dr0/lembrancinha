<?php

declare(strict_types=1);

namespace App;

use PDO;

final class Auth
{
    public function __construct(private readonly PDO $pdo) {}

    public function user(): ?array
    {
        Security::startSession();
        $userId = $_SESSION['user_id'] ?? null;
        if (!is_int($userId) && !ctype_digit((string) $userId)) {
            return null;
        }

        $stmt = $this->pdo->prepare('SELECT id, name, email, created_at FROM users WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => (int) $userId]);
        $row = $stmt->fetch();

        return $row ?: null;
    }

    public function id(): ?int
    {
        $u = $this->user();
        return $u ? (int) $u['id'] : null;
    }

    public function check(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array{ok: bool, error?: string, user?: array}
     */
    public function register(string $name, string $email, string $password): array
    {
        $name = mb_substr(trim($name), 0, 80);
        $email = mb_strtolower(trim($email));

        if ($name === '' || mb_strlen($name) < 2) {
            return ['ok' => false, 'error' => 'Informe seu nome (mínimo 2 caracteres).'];
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ['ok' => false, 'error' => 'Informe um e-mail válido.'];
        }
        if (strlen($password) < 6) {
            return ['ok' => false, 'error' => 'A senha deve ter pelo menos 6 caracteres.'];
        }

        $exists = $this->pdo->prepare('SELECT id FROM users WHERE email = :email LIMIT 1');
        $exists->execute(['email' => $email]);
        if ($exists->fetch()) {
            return ['ok' => false, 'error' => 'Já existe uma conta com este e-mail.'];
        }

        $hash = password_hash($password, PASSWORD_DEFAULT);
        $now = gmdate('Y-m-d H:i:s');

        $stmt = $this->pdo->prepare('
            INSERT INTO users (name, email, password_hash, created_at)
            VALUES (:name, :email, :password_hash, :created_at)
        ');
        $stmt->execute([
            'name' => $name,
            'email' => $email,
            'password_hash' => $hash,
            'created_at' => $now,
        ]);

        $id = (int) $this->pdo->lastInsertId();
        $this->loginById($id);

        return [
            'ok' => true,
            'user' => ['id' => $id, 'name' => $name, 'email' => $email, 'created_at' => $now],
        ];
    }

    /**
     * @return array{ok: bool, error?: string, user?: array}
     */
    public function attempt(string $email, string $password): array
    {
        $email = mb_strtolower(trim($email));
        $stmt = $this->pdo->prepare('SELECT * FROM users WHERE email = :email LIMIT 1');
        $stmt->execute(['email' => $email]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($password, (string) $user['password_hash'])) {
            return ['ok' => false, 'error' => 'E-mail ou senha incorretos.'];
        }

        $this->loginById((int) $user['id']);
        return ['ok' => true, 'user' => $user];
    }

    public function loginById(int $userId): void
    {
        Security::startSession();
        session_regenerate_id(true);
        $_SESSION['user_id'] = $userId;
    }

    public function logout(): void
    {
        Security::startSession();
        unset($_SESSION['user_id']);
        session_regenerate_id(true);
    }
}
