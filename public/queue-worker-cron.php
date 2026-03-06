<?php
/**
 * Queue Worker Cron Script (Public Version)
 * 
 * File ini bisa dijalankan langsung via cron job
 * Diletakkan di folder public untuk akses mudah
 * 
 * Cara pakai di cron job:
 * php /path/to/public_html/queue-worker-cron.php
 * 
 * Atau:
 * /usr/bin/php /path/to/public_html/queue-worker-cron.php
 */

// Set execution time limit
set_time_limit(60);

// Disable output buffering
if (ob_get_level()) {
    ob_end_clean();
}

// Get project root (parent of public directory)
$publicPath = __DIR__;
$projectPath = dirname($publicPath);

// Cek apakah ada file artisan
$artisanPath = $projectPath . '/artisan';
if (!file_exists($artisanPath)) {
    die("Error: Cannot find artisan file at: $artisanPath\n");
}

// Change to project directory
chdir($projectPath);

// Get PHP executable path
$phpPath = 'php';
if (function_exists('exec')) {
    exec('which php 2>/dev/null', $output, $return);
    if ($return === 0 && !empty($output[0])) {
        $phpPath = trim($output[0]);
    }
}

// Check if worker is already running (prevent multiple instances)
$checkCommand = "ps aux | grep '[q]ueue:work'";
if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
    $checkCommand = 'tasklist | findstr "php.*queue:work"';
}

$isRunning = false;
if (function_exists('exec')) {
    exec($checkCommand, $output, $return);
    $isRunning = ($return === 0 && !empty($output));
}

// If worker is already running, exit silently
if ($isRunning) {
    exit(0);
}

// Process queue jobs (run once - process one job and exit)
$command = escapeshellarg($phpPath) . ' ' . escapeshellarg($artisanPath) . ' queue:work --once --tries=3 --timeout=300 --max-time=55';

// Execute command silently
if (function_exists('exec')) {
    exec($command . ' > /dev/null 2>&1', $output, $return);
    exit($return);
} else {
    die("Error: exec() function is not available.\n");
}







