<?php
// Simple PHP development server for VK Dashboard

$port = $argv[1] ?? 8000;
echo "Starting VK Dashboard server on http://localhost:$port\n";
echo "Press Ctrl+C to stop the server\n\n";

// Check if the port is already in use
$fp = @fsockopen('127.0.0.1', $port, $errno, $errstr, 1);
if ($fp) {
    fclose($fp);
    echo "Error: Port $port is already in use!\n";
    exit(1);
}

// Start the PHP built-in server
passthru("php -S localhost:$port -t " . escapeshellarg(getcwd()));
?>