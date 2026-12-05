<?php
namespace App\Controllers;

abstract class Controller {
    protected string $page  = '';
    protected string $title = 'Smart City';

    protected function render(string $view, array $data = [], string $layout = 'layout'): void {
        extract($data);
        $currentPage = $this->page;
        $title       = $this->title;

        ob_start();
        require __DIR__ . "/../Views/pages/$view.php";
        $content = ob_get_clean();

        // Utilise la variable $layout au lieu de 'layout.php' en dur
        require __DIR__ . "/../Views/{$layout}.php";
    }
}