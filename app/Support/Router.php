<?php
declare(strict_types=1);

namespace App\Support;

/**
 * Router kecil dengan tabel route eksplisit (routes/web.php).
 * Opsi route: 'auth' => true | ['hr', ...]  (wajib login / role tertentu)
 *             'guest' => true               (hanya untuk yang belum login)
 *             'csrf' => false                (default true untuk POST)
 */
final class Router
{
    private array $routes = [];
    private array $redirects = [];

    public function get(string $pattern, string $handler, array $options = []): void
    {
        $this->add('GET', $pattern, $handler, $options);
    }

    public function post(string $pattern, string $handler, array $options = []): void
    {
        $this->add('POST', $pattern, $handler, $options);
    }

    /** Pengalihan permanen alamat lama (mis. halaman .html prototype). */
    public function redirect(string $from, string $to): void
    {
        $this->redirects[$from] = $to;
    }

    private function add(string $method, string $pattern, string $handler, array $options): void
    {
        $regex = '#^' . preg_replace('#\{([a-z_]+)\}#', '(?P<$1>[1-9][0-9]{0,18})', $pattern) . '$#';
        $this->routes[] = compact('method', 'pattern', 'regex', 'handler', 'options');
    }

    public function dispatch(Request $request): Response
    {
        if (isset($this->redirects[$request->path])) {
            return Response::redirect($this->redirects[$request->path], 301);
        }

        $allowed = [];
        foreach ($this->routes as $route) {
            if (!preg_match($route['regex'], $request->path, $m)) {
                continue;
            }
            if ($route['method'] !== $request->method) {
                $allowed[] = $route['method'];
                continue;
            }
            $request->params = array_map('intval', array_filter($m, 'is_string', ARRAY_FILTER_USE_KEY));
            return $this->run($route, $request);
        }

        if ($allowed !== []) {
            throw new HttpException(405, 'METHOD_NOT_ALLOWED', 'Metode request tidak didukung untuk alamat ini.');
        }
        throw HttpException::notFound();
    }

    private function run(array $route, Request $request): Response
    {
        $opt = $route['options'];

        if ($request->isPost()) {
            if ($request->bodyTooLarge()) {
                throw new HttpException(413, 'FILE_TOO_LARGE', 'Ukuran file terlalu besar. Maksimal 10 MB per file.');
            }
            if (($opt['csrf'] ?? true) && !Csrf::verify($request)) {
                throw new HttpException(403, 'CSRF_INVALID', 'Sesi formulir sudah kedaluwarsa. Muat ulang halaman lalu kirim lagi.');
            }
        }

        if (!empty($opt['guest']) && Auth::user() !== null) {
            return Response::redirect(Auth::homeUrl(Auth::user()));
        }

        if (!empty($opt['auth'])) {
            $user = Auth::user();
            if ($user === null) {
                Session::set('intended', $request->method === 'GET' ? $request->path : null);
                if ($request->wantsJson()) {
                    throw new HttpException(401, 'AUTH_REQUIRED', 'Silakan masuk terlebih dahulu.');
                }
                Flash::add('error', 'Silakan masuk terlebih dahulu.');
                return Response::redirect('/login');
            }
            if (is_array($opt['auth']) && !in_array($user['role'], $opt['auth'], true)) {
                throw HttpException::forbidden();
            }
        }

        [$class, $method] = explode('@', $route['handler']);
        $fqcn = 'App\\Controllers\\' . $class;
        $controller = new $fqcn();
        return $controller->$method($request, ...array_values($request->params));
    }
}
