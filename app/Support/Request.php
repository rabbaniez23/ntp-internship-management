<?php
declare(strict_types=1);

namespace App\Support;

/** Request HTTP yang sudah dinormalisasi. Tidak ada akses $_GET/$_POST di luar kelas ini. */
final class Request
{
    /** Parameter route, mis. ['id' => 12]. */
    public array $params = [];

    public function __construct(
        public readonly string $method,
        public readonly string $path,
        private readonly array $query,
        private readonly array $post,
        private readonly array $files,
        private readonly array $server,
    ) {
    }

    public static function fromGlobals(): self
    {
        $uri  = (string) ($_SERVER['REQUEST_URI'] ?? '/');
        $path = rawurldecode((string) parse_url($uri, PHP_URL_PATH));
        $path = '/' . trim($path, '/');
        return new self(
            strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')),
            $path,
            $_GET,
            $_POST,
            $_FILES,
            $_SERVER,
        );
    }

    public function query(string $key, mixed $default = null): mixed
    {
        $v = $this->query[$key] ?? $default;
        return is_string($v) ? trim($v) : $v;
    }

    public function input(string $key, mixed $default = null): mixed
    {
        $v = $this->post[$key] ?? $default;
        return is_string($v) ? trim($v) : $v;
    }

    /** Input apa adanya (tanpa trim), untuk password. */
    public function raw(string $key): string
    {
        $v = $this->post[$key] ?? '';
        return is_string($v) ? $v : '';
    }

    public function int(string $key, int $default = 0): int
    {
        $v = $this->post[$key] ?? $this->query[$key] ?? null;
        return is_numeric($v) ? (int) $v : $default;
    }

    public function allPost(): array
    {
        return $this->post;
    }

    public function allQuery(): array
    {
        return $this->query;
    }

    public function file(string $key): ?array
    {
        $f = $this->files[$key] ?? null;
        return is_array($f) && isset($f['error']) && !is_array($f['error']) ? $f : null;
    }

    public function isPost(): bool
    {
        return $this->method === 'POST';
    }

    public function ip(): string
    {
        return (string) ($this->server['REMOTE_ADDR'] ?? '0.0.0.0');
    }

    public function header(string $name): string
    {
        $key = 'HTTP_' . strtoupper(str_replace('-', '_', $name));
        return (string) ($this->server[$key] ?? '');
    }

    public function wantsJson(): bool
    {
        return str_contains($this->header('Accept'), 'application/json');
    }

    public function isHttps(): bool
    {
        return ($this->server['HTTPS'] ?? '') === 'on'
            || strtolower($this->header('X-Forwarded-Proto')) === 'https';
    }

    /** Total body melebihi post_max_size: PHP mengosongkan $_POST dan $_FILES. */
    public function bodyTooLarge(): bool
    {
        $len = (int) ($this->server['CONTENT_LENGTH'] ?? 0);
        return $this->method === 'POST' && $len > 0 && $this->post === [] && $this->files === [];
    }
}
