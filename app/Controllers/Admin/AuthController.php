<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Services\AdminAuth;

final class AuthController extends Controller
{
    public function showLogin(Request $request): void
    {
        header('X-Robots-Tag: noindex, nofollow');
        if (AdminAuth::user()) {
            Response::redirect('/admin');
        }
        $this->view('admin/login', ['pageTitle' => 'Admin sign in'], null);
    }

    public function login(Request $request): void
    {
        $email = (string) $request->input('email', '');
        $password = (string) ($_POST['password'] ?? ''); // not trimmed

        if ($email === '' || $password === '') {
            back_with_errors(['email' => 'Email and password are required.'], ['email' => $email], '/admin/login');
        }
        $result = AdminAuth::attempt($email, $password, $request->ip());
        if (!$result['ok']) {
            back_with_errors(['email' => $result['message']], ['email' => $email], '/admin/login');
        }
        Session::flash('success', 'Welcome back.');
        Response::redirect('/admin');
    }

    public function logout(Request $request): void
    {
        AdminAuth::logout();
        Response::redirect('/admin/login');
    }
}
