<?php

declare(strict_types=1);

namespace App\Core;

abstract class Controller
{
    protected Request $request;
    protected Response $response;

    public function __construct()
    {
        $this->request = new Request();
        $this->response = new Response();
    }

    public function view(string $view, array $model = []): void
    {
        View::render($view, $model);
    }

    public function redirect(string $url): never
    {
        Helper::redirect($url);
    }

    public function renderDashboard(string $page, array $data = []): void
    {
        $this->view('layouts/header');
        $this->view('layouts/sidebar', $data);
        $this->view('layouts/navbar', $data);
        $this->view($page, $data);
        $this->view('layouts/footer');
    }

    public function renderPage(string $page, array $data = []): void
    {
        $this->view('layouts/header');
        $this->view($page, $data);
        $this->view('layouts/footer');
    }
}
