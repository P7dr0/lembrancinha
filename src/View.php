<?php

declare(strict_types=1);

namespace App;

final class View
{
    public static function render(string $template, array $data = [], ?string $layout = 'layout'): void
    {
        extract($data, EXTR_SKIP);
        $viewPath = __DIR__ . '/../views/' . $template . '.php';

        ob_start();
        require $viewPath;
        $content = (string) ob_get_clean();

        if ($layout !== null) {
            require __DIR__ . '/../views/' . $layout . '.php';
        } else {
            echo $content;
        }
    }

    public static function json(array $payload, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
}
