<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;

class QueueWorkerController extends Controller
{
    /**
     * Start queue worker via HTTP endpoint
     * This can be called via cron job or webhook
     */
    public function startWorker(Request $request)
    {
        // Security: Check if request has valid token
        $token = $request->input('token');
        $expectedToken = config('app.queue_worker_token', env('QUEUE_WORKER_TOKEN', 'your-secret-token-here'));
        
        if ($token !== $expectedToken) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid token',
            ], 401);
        }

        try {
            // Check if worker is already running
            $isRunning = $this->isWorkerRunning();
            
            if ($isRunning) {
                return response()->json([
                    'success' => true,
                    'message' => 'Queue worker is already running',
                    'status' => 'running',
                ]);
            }

            // Start worker in background
            $command = 'php ' . base_path('artisan') . ' queue:work --tries=3 --timeout=300 --max-jobs=1000 > /dev/null 2>&1 &';
            
            // For Windows compatibility
            if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
                $command = 'start /B php ' . base_path('artisan') . ' queue:work --tries=3 --timeout=300 --max-jobs=1000';
            }

            // Execute command
            if (function_exists('exec')) {
                exec($command);
            } elseif (function_exists('shell_exec')) {
                shell_exec($command);
            } else {
                // Last resort: use popen for background process
                if (strtoupper(substr(PHP_OS, 0, 3)) !== 'WIN') {
                    pclose(popen($command, 'r'));
                }
            }

            Log::info('Queue worker started via HTTP endpoint');

            return response()->json([
                'success' => true,
                'message' => 'Queue worker started successfully',
                'status' => 'started',
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to start queue worker: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Failed to start queue worker: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Check if queue worker is running
     */
    public function checkWorker(Request $request)
    {
        $isRunning = $this->isWorkerRunning();

        return response()->json([
            'success' => true,
            'running' => $isRunning,
            'status' => $isRunning ? 'running' : 'stopped',
        ]);
    }

    /**
     * Process queue jobs manually (for testing)
     */
    public function processJobs(Request $request)
    {
        $token = $request->input('token');
        $expectedToken = config('app.queue_worker_token', env('QUEUE_WORKER_TOKEN', 'your-secret-token-here'));
        
        if ($token !== $expectedToken) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid token',
            ], 401);
        }

        try {
            $jobsProcessed = Artisan::call('queue:work', [
                '--once' => true,
                '--tries' => 3,
                '--timeout' => 300,
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Jobs processed',
                'output' => Artisan::output(),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Check if queue worker process is running
     */
    private function isWorkerRunning(): bool
    {
        $command = 'ps aux | grep "queue:work" | grep -v grep';
        
        if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
            $command = 'tasklist | findstr "php"';
        }

        if (function_exists('exec')) {
            exec($command, $output, $returnVar);
            return $returnVar === 0 && !empty($output);
        }

        return false;
    }
}

