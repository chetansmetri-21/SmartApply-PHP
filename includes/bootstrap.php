<?php
/**
 * SmartApply – Request Bootstrapper
 */

declare(strict_types=1);

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/csrf.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/db.php';

if (PHP_SAPI !== 'cli') {
    set_exception_handler(static function (Throwable $ex): never {
        error_log(sprintf('[SmartApply] Unhandled %s: %s in %s:%d', $ex::class, $ex->getMessage(), $ex->getFile(), $ex->getLine()));

        if (!headers_sent()) {
            if (function_exists('is_ajax_request') && is_ajax_request()) {
                send_json(['success' => false, 'message' => 'An internal server error occurred. Please try again later.'], 500);
            }
            http_response_code(500);
            header('Content-Type: text/html; charset=UTF-8');
        }

        echo '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><title>Service Error – SmartApply</title></head>'
            . '<body style="font-family:sans-serif;max-width:560px;margin:64px auto;padding:0 20px;color:#1e293b;">'
            . '<h1>Service Temporarily Unavailable</h1>'
            . '<p>We encountered an unexpected server or database error while processing your request. Please try again shortly.</p>'
            . '</body></html>';
        exit(1);
    });
}

ensure_session_started();
