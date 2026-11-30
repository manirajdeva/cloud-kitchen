<?php
declare(strict_types=1);

namespace App\Middleware;

use App\Core\Request;
use App\Core\Response;

/** For cart, checkout, payment and other private responses. */
final class NoCacheMiddleware
{
    public function handle(Request $request, ?string $arg = null): void
    {
        Response::noCache();
    }
}
