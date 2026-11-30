<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\HttpException;
use App\Core\View;

abstract class Controller
{
    protected function view(string $view, array $data = [], ?string $layout = 'layouts/app'): void
    {
        View::render($view, $data, $layout);
    }

    protected function adminView(string $view, array $data = []): void
    {
        View::render('admin/' . $view, $data, 'layouts/admin');
    }

    protected function notFound(string $message = ''): never
    {
        throw new HttpException(404, $message);
    }
}
