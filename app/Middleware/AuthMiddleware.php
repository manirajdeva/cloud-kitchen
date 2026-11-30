<?php
declare(strict_types=1);

namespace App\Middleware;

use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Services\Auth;

/** Requires a logged-in, active customer. */
final class AuthMiddleware
{
    public function handle(Request $request, ?string $arg = null): void
    {
        Response::noCache();
        if (!Auth::check()) {
            if ($request->method === 'GET') {
                Session::put('intended_url', $request->path);
            }
            if ($request->wantsJson()) {
                Response::json(['ok' => false, 'message' => 'Please log in.'], 401);
            }
            Session::flash('warning', 'Please log in to continue.');
            Response::redirect('/login');
        }
    }
}
