<?php
declare(strict_types=1);

/**
 * Abort unless this process is a CLI invocation.
 * Seed and check scripts must never run over HTTP — they mutate the live
 * database and can install a privileged session cookie.
 */
if (PHP_SAPI !== 'cli') {
    if (!headers_sent()) {
        http_response_code(403);
        header('Content-Type: text/plain; charset=utf-8');
        header('X-Content-Type-Options: nosniff');
    }
    echo "This script must be run from the command line.\n";
    exit(1);
}
