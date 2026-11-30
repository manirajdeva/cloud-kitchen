<?php
declare(strict_types=1);

namespace App\Middleware;

use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Services\AdminAuth;

/**
 * Guards every /admin route. Optional minimum role: 'admin:manager' or 'admin:super_admin'.
 * Role ladder: staff < manager < super_admin.
 */
final class AdminMiddleware
{
    public function handle(Request $request, ?string $minRole = null): void
    {
        Response::noCache();
        header('X-Robots-Tag: noindex, nofollow');

        $admin = AdminAuth::user();
        if ($admin === null) {
            if ($request->wantsJson()) {
                Response::json(['ok' => false, 'message' => 'Not authenticated'], 401);
            }
            Response::redirect('/admin/login');
        }
        if ($minRole !== null && !AdminAuth::hasRole($minRole)) {
            throw new HttpException(403, 'You do not have permission to access this area.');
        }
        $request->attributes['admin'] = $admin;
    }
}
