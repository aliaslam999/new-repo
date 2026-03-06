<?php

use App\Http\Controllers\QueueWorkerController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Queue Worker Routes (Universal - Works on Cloudways, Ubuntu, Windows)
|--------------------------------------------------------------------------
|
| These routes allow you to start/check queue worker via HTTP endpoint
| Perfect for Cloudways cron jobs or any managed hosting
|
| Usage:
| 1. Set QUEUE_WORKER_TOKEN in .env file
| 2. Add cron job: *\/1 * * * * curl "https://yourdomain.com/queue-worker/start?token=YOUR_TOKEN"
| 3. Or use Cloudways cron job manager
|
*/

Route::group(['prefix' => 'queue-worker', 'middleware' => ['web']], function () {
    // Start queue worker
    Route::get('start', [QueueWorkerController::class, 'startWorker'])->name('queue-worker.start');
    
    // Check if worker is running
    Route::get('check', [QueueWorkerController::class, 'checkWorker'])->name('queue-worker.check');
    
    // Process jobs manually (for testing)
    Route::get('process', [QueueWorkerController::class, 'processJobs'])->name('queue-worker.process');
});

