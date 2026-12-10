<?php
/**
 * Base Controller
 * Arsitektur: MVC - Core Layer
 * Menyediakan utilitas bersama (session & view renderer) untuk seluruh Controller.
 */

abstract class Controller {
    /**
     * Memastikan sesi PHP aktif dengan aman sebelum membaca/menulis $_SESSION.
     */
    protected function startSession(): void {
        if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
            session_start();
        }
    }

    /**
     * Merender file view dari direktori app/views/ dengan data terikat.
     */
    protected function renderView(string $viewName, array $data = []): void {
        extract($data);
        $fullPath = dirname(__DIR__) . '/views/' . $viewName . '.php';

        if (!file_exists($fullPath)) {
            die("File view tidak ditemukan: " . htmlspecialchars($fullPath));
        }

        require $fullPath;
    }
}
