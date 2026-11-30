<?php
declare(strict_types=1);

namespace App\Middleware;

use App\Core\Csrf;
use App\Core\HttpException;
use App\Core\Logger;
use App\Core\Request;

final class CsrfMiddleware
{
    public function handle(Request $request, ?string $arg = null): void
    {
        $token = $request->input('_token') ?? $request->header('X-CSRF-Token');
        if (!Csrf::verify(is_string($token) ? $token : null)) {
            Logger::warning('CSRF token mismatch', ['path' => $request->path, 'ip' => $request->ip()]);
            throw new HttpException(419, 'Your session expired. Please refresh the page and try again.');
        }
    }
}
