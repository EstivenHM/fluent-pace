<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Feature;
use App\Core\Request;

final class PwaController
{
    public function serviceWorker(Request $request): void
    {
        if (!Feature::enabled('pwa_offline')) {
            $this->sendNotFound();
            return;
        }

        $filePath = $this->rootPath() . '/assets/js/sw.js';
        if (!is_file($filePath)) {
            $this->sendNotFound();
            return;
        }

        $contents = file_get_contents($filePath);
        if ($contents === false) {
            $this->sendNotFound();
            return;
        }

        http_response_code(200);
        header('Content-Type: application/javascript; charset=UTF-8');
        header('Service-Worker-Allowed: /');
        header('Cache-Control: no-cache');
        echo $contents;
    }

    public function manifest(Request $request): void
    {
        if (!Feature::enabled('pwa_offline')) {
            $this->sendNotFound();
            return;
        }

        $filePath = $this->rootPath() . '/assets/manifest.webmanifest';
        if (!is_file($filePath)) {
            $this->sendNotFound();
            return;
        }

        $contents = file_get_contents($filePath);
        if ($contents === false) {
            $this->sendNotFound();
            return;
        }

        http_response_code(200);
        header('Content-Type: application/manifest+json; charset=UTF-8');
        header('Cache-Control: public, max-age=3600');
        echo $contents;
    }

    private function rootPath(): string
    {
        return defined('ROOT_PATH') ? ROOT_PATH : dirname(__DIR__, 2);
    }

    private function sendNotFound(): void
    {
        http_response_code(404);
        header('Content-Type: text/plain; charset=UTF-8');
        echo 'Not Found';
    }
}
