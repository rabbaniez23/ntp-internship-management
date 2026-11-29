<?php
declare(strict_types=1);

namespace App\Support;

use Throwable;

/** Kernel HTTP: request → router → response, dengan header keamanan dan penanganan error. */
final class App
{
    public static function run(): void
    {
        $request = Request::fromGlobals();
        try {
            Session::start($request->isHttps());
            $router = new Router();
            (require BASE_PATH . '/routes/web.php')($router);
            $response = $router->dispatch($request);
        } catch (Throwable $e) {
            $response = self::renderError($e, $request);
        }
        self::secure($response, $request)->send();
    }

    public static function renderError(Throwable $e, Request $request): Response
    {
        if ($e instanceof HttpException) {
            $status  = $e->status;
            $code    = $e->errorCode;
            $message = $e->getMessage();
        } else {
            Log::error(get_class($e) . ': ' . $e->getMessage(), ['file' => $e->getFile() . ':' . $e->getLine(), 'path' => $request->path]);
            $status  = 500;
            $code    = 'INTERNAL_ERROR';
            $message = 'Terjadi kesalahan pada server. Silakan coba lagi beberapa saat lagi.';
        }

        if ($request->wantsJson()) {
            return Response::json([
                'ok'         => false,
                'error'      => ['code' => $code, 'message' => $message, 'fields' => $e instanceof HttpException ? $e->fields : (object) []],
                'request_id' => Log::requestId(),
            ], $status);
        }

        $debug = (bool) Config::get('app.debug') && !($e instanceof HttpException) ? $e : null;
        try {
            $layout = Auth::user() !== null ? 'app' : 'public-min';
            return Response::view('errors/http', [
                'title'   => $status === 404 ? 'Tidak ditemukan' : 'Terjadi kesalahan',
                'status'  => $status,
                'code'    => $code,
                'message' => $message,
                'debug'   => $debug,
            ], $status, $layout);
        } catch (Throwable $inner) {
            Log::error('Gagal merender halaman error: ' . $inner->getMessage());
            return Response::html('<h1>' . $status . '</h1><p>' . e($message) . '</p>', $status);
        }
    }

    private static function secure(Response $r, Request $request): Response
    {
        $r->withHeader('X-Content-Type-Options', 'nosniff')
          ->withHeader('Referrer-Policy', 'same-origin')
          ->withHeader('X-Frame-Options', 'DENY')
          ->withHeader('X-Request-Id', Log::requestId());
        if (str_starts_with($r->headers['Content-Type'] ?? '', 'text/html')) {
            $r->withHeader('Content-Security-Policy', Csp::header());
            if (Auth::user() !== null) {
                $r->withHeader('Cache-Control', 'private, no-store');
            }
        }
        if ($request->isHttps()) {
            $r->withHeader('Strict-Transport-Security', 'max-age=31536000');
        }
        return $r;
    }
}
