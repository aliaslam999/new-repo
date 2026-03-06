<?php

namespace Botble\FebestIntegration\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Botble\FebestIntegration\Notifications\SyncCompletedNotification;

class NotifySyncCompletionJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected string $syncType;
    protected array $results;
    protected ?int $userId;

    public function __construct(string $syncType, array $results, ?int $userId = null)
    {
        $this->syncType = $syncType;
        $this->results = $results;
        $this->userId = $userId;
    }

    public function handle(): void
    {
        try {
            $message = $this->buildMessage();
            
            // Log the completion
            Log::info("[vPIC Sync] {$this->syncType} sync completed", $this->results);
            
            // If user ID is provided, send notification to that user
            if ($this->userId) {
                try {
                    $user = \Botble\ACL\Models\User::find($this->userId);
                    if ($user) {
                        $user->notify(new SyncCompletedNotification($this->syncType, $this->results));
                        Log::info("[vPIC Sync] Notification sent to user {$this->userId}");
                    }
                } catch (\Exception $e) {
                    Log::error("[vPIC Sync] Failed to send notification to user {$this->userId}: " . $e->getMessage());
                }
            }
        } catch (\Exception $e) {
            Log::error("[vPIC Sync] Failed to send completion notification: " . $e->getMessage());
        }
    }

    protected function buildMessage(): string
    {
        $message = "vPIC {$this->syncType} sync completed successfully!\n\n";
        
        if ($this->syncType === 'makes') {
            $message .= "Total Brands Found: " . ($this->results['total'] ?? 0) . "\n";
            $message .= "New Brands Added: " . (($this->results['created_vehicles'] ?? 0) + ($this->results['created_ec_makes'] ?? 0)) . "\n";
            $message .= "Already Existed: " . ($this->results['updated'] ?? 0) . "\n";
        } elseif ($this->syncType === 'models') {
            $message .= "Total Models Found: " . ($this->results['total'] ?? 0) . "\n";
            $message .= "New Models Added: " . (($this->results['created_vehicles'] ?? 0) + ($this->results['created_ec_models'] ?? 0)) . "\n";
            $message .= "Already Existed: " . ($this->results['updated'] ?? 0) . "\n";
        } elseif ($this->syncType === 'years') {
            $message .= "Total Vehicles Processed: " . ($this->results['total'] ?? 0) . "\n";
            $message .= "Years Updated: " . ($this->results['updated_vehicles'] ?? 0) . "\n";
            $message .= "New Year Records Added: " . ($this->results['created_ec_years'] ?? 0) . "\n";
        }
        
        if (!empty($this->results['errors'])) {
            $message .= "\nErrors: " . count($this->results['errors']) . " errors occurred during sync.";
        }
        
        return $message;
    }
}

