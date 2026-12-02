<?php

ini_set('display_errors', '1');
ini_set('display_startup_errors', '1');
error_reporting(E_ALL);

try {
    require __DIR__ . '/../public/index.php';
} catch (\Throwable $e) {
    http_response_code(500);
    echo '<pre style="background:#111;color:#ff6b6b;padding:20px;font-family:monospace;white-space:pre-wrap;">';
    echo "ERROR: " . $e->getMessage() . "\n";
    echo "FILE : " . $e->getFile() . " (Line " . $e->getLine() . ")\n\n";
    echo $e->getTraceAsString();
    echo '</pre>';
}