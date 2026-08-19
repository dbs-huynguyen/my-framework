<?php

namespace Core\Exceptions;

use Core\Http\Request;
use Core\Http\Response;
use Throwable;

class Handler
{
    /**
     * Báo cáo exception (ghi log sau này)
     */
    public function report(Throwable $e): void
    {
        // Tạm thời chỉ in ra error_log
        error_log($e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
    }

    public function render(Request $request, Throwable $e): Response
    {
        $status = method_exists($e, 'getStatusCode') ? $e->getStatusCode() : 500;

        // Nếu đang ở môi trường development thì hiện chi tiết
        $debug = true; // Sau này lấy từ config

        if ($debug) {
            $content = $this->renderDebug($e);
        } else {
            $content = $this->renderProduction($status);
        }

        return new Response($content, $status);
    }

    protected function renderDebug(Throwable $e): string
    {
        $html = '<!DOCTYPE html><html><head><meta charset="UTF-8"><title>Error</title>';
        $html .= '<style>
            body { font-family: ui-monospace, monospace; background: #1e1e1e; color: #d4d4d4; padding: 40px; }
            h1 { color: #f44336; }
            .message { background: #2d2d2d; padding: 20px; border-radius: 8px; margin: 20px 0; }
            .trace { background: #252526; padding: 20px; border-radius: 8px; overflow-x: auto; font-size: 13px; }
            .file { color: #9cdcfe; }
        </style></head><body>';

        $html .= '<h1>' . get_class($e) . '</h1>';
        $html .= '<div class="message"><strong>' . htmlspecialchars($e->getMessage()) . '</strong></div>';
        $html .= '<p class="file">' . $e->getFile() . ':' . $e->getLine() . '</p>';
        $html .= '<h3>Stack Trace</h3>';
        $html .= '<pre class="trace">' . htmlspecialchars($e->getTraceAsString()) . '</pre>';
        $html .= '</body></html>';

        return $html;
    }

    protected function renderProduction(int $status): string
    {
        $messages = [
            404 => 'Page Not Found',
            403 => 'Forbidden',
            500 => 'Server Error',
        ];

        $message = $messages[$status] ?? 'Error';

        return "<!DOCTYPE html><html><head><meta charset='UTF-8'><title>{$status}</title>
                <style>body{font-family:system-ui;text-align:center;padding:80px;color:#333}
                h1{font-size:72px;margin:0;color:#e11d48}</style></head>
                <body><h1>{$status}</h1><p>{$message}</p></body></html>";
    }

}
