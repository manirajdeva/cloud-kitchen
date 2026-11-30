<?php
declare(strict_types=1);

namespace App\Middleware;

use App\Core\Request;
use App\Core\Response;
use App\Services\Auth;

/** Only for visitors who are NOT logged in (login/register pages). */
final class GuestMiddleware
{
    public function handle(Request $request, ?string $arg = null): void
    {
        Response::noCache();
        if (Auth::check()) {
            Response::redirect('/account');
        }
    }
}
