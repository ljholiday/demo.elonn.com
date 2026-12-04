<?php

declare(strict_types=1);

namespace App\View;

final class View
{
    public function __construct(private readonly string $basePath)
    {
    }

    /**
     * @param array<string, mixed> $data
     */
    public function render(string $template, array $data = []): string
    {
        $file = rtrim($this->basePath, '/') . '/templates/' . ltrim($template, '/');
        if (!str_ends_with($file, '.php')) {
            $file .= '.php';
        }

        if (!is_file($file)) {
            throw new \RuntimeException('Template not found: ' . $template);
        }

        extract($data, EXTR_SKIP);

        ob_start();
        require $file;
        return (string) ob_get_clean();
    }
}
