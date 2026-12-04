<?php

declare(strict_types=1);

/** @var array{id:string,email:string,username:?string,display_name:?string} $identity */
/** @var array<string, mixed> $status */
/** @var string $csrf */
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Demo Environment</title>
    <style>
        :root {
            color-scheme: dark;
            --bg: #0b1020;
            --panel: #111827;
            --text: #e5e7eb;
            --muted: #94a3b8;
            --accent: #7dd3fc;
            --action: #34d399;
            --border: #243045;
        }
        body {
            margin: 0;
            background: var(--bg);
            color: var(--text);
            font-family: system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
        }
        main {
            max-width: 48rem;
            margin: 0 auto;
            padding: 3rem 1.5rem 4rem;
        }
        h1 {
            margin: 0 0 0.5rem;
            font-size: 2rem;
        }
        .muted {
            color: var(--muted);
        }
        .panel {
            background: var(--panel);
            border: 1px solid var(--border);
            border-radius: 0.75rem;
            padding: 1.25rem;
            margin-top: 1.25rem;
        }
        button {
            background: var(--action);
            color: #042014;
            border: none;
            border-radius: 0.5rem;
            padding: 0.6rem 1.1rem;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
        }
        button:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }
        pre {
            white-space: pre-wrap;
            word-break: break-word;
        }
    </style>
</head>
<body>
<main>
    <h1>Demo Environment</h1>
    <p class="muted">Signed in as <?= htmlspecialchars((string) $identity['email'], ENT_QUOTES, 'UTF-8') ?></p>

    <div class="panel">
        <h2>Status</h2>
        <pre><?= htmlspecialchars((string) json_encode($status, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES), ENT_QUOTES, 'UTF-8') ?></pre>
    </div>

    <div class="panel">
        <h2>Provision</h2>
        <p class="muted">
            Idempotently ensures the persistent demo population (one demo member, supporting
            members, a community, events and a document) exists, through each owning Service's
            own real operations. Safe to run repeatedly -- this only adds whatever is still
            missing; nothing already present is deleted or recreated, and nothing outside the
            demo-tagged accounts is ever touched.
        </p>
        <form id="sync-form">
            <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
            <button type="submit">Provision Demo Environment</button>
        </form>
        <pre id="sync-result" class="muted"></pre>
    </div>

    <script>
        document.getElementById('sync-form').addEventListener('submit', async function (event) {
            event.preventDefault();
            var button = event.target.querySelector('button');
            var result = document.getElementById('sync-result');
            button.disabled = true;
            result.textContent = 'Provisioning...';
            try {
                var response = await fetch('/demo/environment/sync', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: new URLSearchParams(new FormData(event.target)),
                });
                var payload = await response.json();
                result.textContent = JSON.stringify(payload, null, 2);
            } catch (error) {
                result.textContent = 'Request failed: ' + error;
            } finally {
                button.disabled = false;
            }
        });
    </script>
</main>
</body>
</html>
