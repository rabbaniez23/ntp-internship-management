<?php
declare(strict_types=1);

namespace App\Support;

/** Respons HTTP sederhana: HTML, redirect, JSON, atau stream file. */
final class Response
{
    /** @var callable|null */
    private $streamer = null;

    public function __construct(
        public string $body = '',
        public int $status = 200,
        public array $headers = [],
    ) {
    }

    public static function html(string $html, int $status = 200): self
    {
        return new self($html, $status, ['Content-Type' => 'text/html; charset=utf-8']);
    }

    public static function view(string $view, array $data = [], int $status = 200, ?string $layout = 'app'): self
    {
        return self::html(View::render($view, $data, $layout), $status);
    }

    /** POST/Redirect/GET: 303 setelah mutasi sukses. */
    public static function redirect(string $to, int $status = 303): self
    {
        return new self('', $status, ['Location' => $to]);
    }

    public static function json(array $data, int $status = 200): self
    {
        return new self(
            (string) json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            $status,
            ['Content-Type' => 'application/json; charset=utf-8']
        );
    }

    /** Stream file privat sebagai lampiran. */
    public static function download(string $path, string $downloadName, string $mime): self
    {
        $safe = preg_replace('/[^A-Za-z0-9._ -]/', '_', $downloadName) ?: 'berkas.pdf';
        $r = new self('', 200, [
            'Content-Type'        => $mime,
            'Content-Length'      => (string) filesize($path),
            'Content-Disposition' => 'attachment; filename="' . $safe . '"; filename*=UTF-8\'\'' . rawurlencode($downloadName),
            'Cache-Control'       => 'private, no-store',
        ]);
        $r->streamer = static function () use ($path): void {
            readfile($path);
        };
        return $r;
    }

    public function withHeader(string $name, string $value): self
    {
        $this->headers[$name] = $value;
        return $this;
    }

    public function send(): void
    {
        if (!headers_sent()) {
            http_response_code($this->status);
            foreach ($this->headers as $k => $v) {
                header($k . ': ' . $v);
            }
        }
        if ($this->streamer !== null) {
            ($this->streamer)();
            return;
        }
        echo $this->body;
    }
}
