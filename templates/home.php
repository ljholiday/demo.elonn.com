<?php

declare(strict_types=1);

/** @var string $title */
/** @var string $appUrl */
/** @var string $environment */
/** @var array<int, array<string, string>> $routes */
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($title, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></title>
    <style>
        :root {
            color-scheme: dark;
            --bg: #0b1020;
            --panel: #111827;
            --text: #e5e7eb;
            --muted: #94a3b8;
            --accent: #7dd3fc;
            --border: #243045;
        }
        body {
            margin: 0;
            background: var(--bg);
            color: var(--text);
            font-family: system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
        }
        main {
            max-width: 72rem;
            margin: 0 auto;
            padding: 3rem 1.5rem 4rem;
        }
        h1 {
            margin: 0 0 0.5rem;
            font-size: 2.2rem;
        }
        p, li, td {
            line-height: 1.55;
        }
        code {
            font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
        }
        .panel {
            background: var(--panel);
            border: 1px solid var(--border);
            border-radius: 0.75rem;
            padding: 1.25rem;
            margin-top: 1.25rem;
        }
        .muted {
            color: var(--muted);
        }
        a {
            color: var(--accent);
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        th, td {
            border-bottom: 1px solid var(--border);
            text-align: left;
            padding: 0.65rem 0.5rem;
            vertical-align: top;
        }
        th {
            color: var(--muted);
            font-size: 0.85rem;
            text-transform: uppercase;
            letter-spacing: 0.04em;
        }
    </style>
</head>
<body>
<main>
    <h1><?= htmlspecialchars($title, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></h1>
    <p class="muted">Demonstration-presentation Service for Elonn.</p>

    <section class="panel">
        <p><strong>App URL:</strong> <code><?= htmlspecialchars($appUrl, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></code></p>
        <p><strong>Environment:</strong> <code><?= htmlspecialchars($environment, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></code></p>
    </section>

    <section class="panel">
        <h2>Routes</h2>
        <table>
            <thead>
            <tr>
                <th>Method</th>
                <th>Path</th>
                <th>Description</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($routes as $route): ?>
                <tr>
                    <td><code><?= htmlspecialchars($route['method'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></code></td>
                    <td><code><?= htmlspecialchars($route['path'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></code></td>
                    <td><?= htmlspecialchars($route['description'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </section>
</main>
</body>
</html>
