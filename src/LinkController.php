<?php

declare(strict_types=1);

namespace Zipline;

/**
 * HTTP handlers. Each method writes the response directly.
 */
final class LinkController
{
    public function __construct(
        private readonly LinkRepository $links,
        private readonly string $baseUrl,
    ) {
    }

    public function home(): void
    {
        header('Content-Type: text/html; charset=utf-8');
        echo $this->landingPage();
    }

    public function shorten(): void
    {
        $payload = $this->jsonBody();
        $target  = trim((string) ($payload['url'] ?? ''));
        $code    = isset($payload['code']) ? trim((string) $payload['code']) : null;

        try {
            $link = $this->links->create($target, $code !== '' ? $code : null);
            $this->json([
                'code'  => $link['code'],
                'short' => rtrim($this->baseUrl, '/') . '/' . $link['code'],
                'url'   => $link['target'],
            ], 201);
        } catch (\InvalidArgumentException $e) {
            $this->json(['error' => $e->getMessage()], 422);
        } catch (\RuntimeException $e) {
            $this->json(['error' => $e->getMessage()], 409);
        }
    }

    public function redirect(string $code): void
    {
        $target = $this->links->resolve($code);
        if ($target === null) {
            $this->notFound();

            return;
        }

        header('Location: ' . $target, response_code: 302);
    }

    public function index(): void
    {
        $this->json(['links' => $this->links->all()]);
    }

    public function notFound(): void
    {
        $this->json(['error' => 'Not found'], 404);
    }

    /**
     * @return array<string, mixed>
     */
    private function jsonBody(): array
    {
        $raw = file_get_contents('php://input') ?: '';
        if ($raw === '') {
            return $_POST;
        }

        try {
            /** @var array<string, mixed> $data */
            $data = json_decode($raw, true, flags: JSON_THROW_ON_ERROR);

            return $data;
        } catch (\JsonException) {
            return [];
        }
    }

    /**
     * @param array<string, mixed> $data
     */
    private function json(array $data, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    }

    private function landingPage(): string
    {
        return <<<HTML
        <!doctype html>
        <html lang="en">
        <head>
          <meta charset="utf-8">
          <meta name="viewport" content="width=device-width, initial-scale=1">
          <title>Zipline · URL shortener</title>
          <style>
            body { font: 16px/1.5 system-ui, sans-serif; max-width: 38rem; margin: 4rem auto; padding: 0 1rem; }
            h1 { font-size: 2rem; }
            input, button { font: inherit; padding: .6rem .8rem; border-radius: .5rem; border: 1px solid #ccc; }
            input { width: 100%; box-sizing: border-box; margin-bottom: .6rem; }
            button { background: #4f46e5; color: #fff; border: 0; cursor: pointer; }
            #out { margin-top: 1rem; word-break: break-all; }
            code { background: #f3f4f6; padding: .2rem .4rem; border-radius: .3rem; }
          </style>
        </head>
        <body>
          <h1>🛫 Zipline</h1>
          <p>Paste a long URL and get a short one back.</p>
          <input id="url" placeholder="https://example.com/very/long/link" autofocus>
          <button onclick="go()">Shorten</button>
          <div id="out"></div>
          <script>
            async function go() {
              const url = document.getElementById('url').value;
              const res = await fetch('/api/shorten', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ url })
              });
              const data = await res.json();
              document.getElementById('out').innerHTML = res.ok
                ? '<code>' + data.short + '</code>'
                : '⚠ ' + data.error;
            }
          </script>
        </body>
        </html>
        HTML;
    }
}
