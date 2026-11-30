<?php
declare(strict_types=1);

namespace App\Core;

/**
 * PHP-template renderer. Views live in resources/views and use e() for every dynamic value.
 *
 *   View::render('shop/index', ['products' => $p], 'layouts/app');
 *
 * Inside a view: $this->section('title', '...'), $this->start('scripts') ... $this->stop().
 */
final class View
{
    private array $sections = [];
    private array $sectionStack = [];

    public static function render(string $view, array $data = [], ?string $layout = 'layouts/app'): void
    {
        echo (new self())->make($view, $data, $layout);
    }

    public function make(string $view, array $data, ?string $layout): string
    {
        $content = $this->capture($view, $data);
        if ($layout === null) {
            return $content;
        }
        $this->sections['content'] = $content;
        return $this->capture($layout, $data);
    }

    public function partial(string $view, array $data = []): string
    {
        return $this->capture($view, $data);
    }

    public function section(string $name, string $value): void
    {
        $this->sections[$name] = $value;
    }

    public function start(string $name): void
    {
        $this->sectionStack[] = $name;
        ob_start();
    }

    public function stop(): void
    {
        $name = array_pop($this->sectionStack);
        $this->sections[$name] = ($this->sections[$name] ?? '') . ob_get_clean();
    }

    /** Raw section output — sections must already contain escaped HTML. */
    public function yield(string $name, string $default = ''): string
    {
        return $this->sections[$name] ?? $default;
    }

    private function capture(string $view, array $data): string
    {
        $file = BASE_PATH . '/resources/views/' . str_replace('.', '/', $view) . '.php';
        if (!preg_match('#^[a-z0-9_/\-.]+$#i', $view) || !is_file($file)) {
            throw new \RuntimeException("View not found: {$view}");
        }
        extract($data, EXTR_SKIP);
        ob_start();
        try {
            include $file;
        } catch (\Throwable $e) {
            ob_end_clean();
            throw $e;
        }
        return (string) ob_get_clean();
    }
}
