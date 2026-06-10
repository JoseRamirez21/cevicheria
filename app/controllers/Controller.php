<?php
abstract class Controller {

    protected function view(string $vista, array $datos = [], string $layout = 'main'): void {
        extract($datos);
        $content_view = APP_PATH . '/views/' . $vista . '.php';
        $layout_file  = APP_PATH . '/views/shared/layouts/' . $layout . '.php';
        if (file_exists($layout_file)) {
            require $layout_file;
        } elseif (file_exists($content_view)) {
            require $content_view;
        } else {
            echo "<p style='color:red;padding:20px'>Vista no encontrada: <b>{$vista}</b></p>";
        }
    }

    protected function redirect(string $path): void {
        header('Location: ' . url($path));
        exit;
    }

    protected function modelo(string $nombre): object {
        $archivo = APP_PATH . '/models/' . $nombre . '.php';
        if (!class_exists($nombre) && file_exists($archivo)) {
            require_once $archivo;
        }
        return new $nombre();
    }

    protected function es_ajax(): bool {
        return isset($_SERVER['HTTP_X_REQUESTED_WITH']) &&
               strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
    }
}