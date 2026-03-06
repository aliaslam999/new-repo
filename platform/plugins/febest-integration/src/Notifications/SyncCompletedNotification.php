<?php

namespace Botble\FebestIntegration\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Messages\DatabaseMessage;

class SyncCompletedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    protected string $syncType;
    protected array $results;

    public function __construct(string $syncType, array $results)
    {
        $this->syncType = $syncType;
        $this->results = $results;
    }

    public function via($notifiable): array
    {
        return ['database'];
    }

    public function toDatabase($notifiable): array
    {
        return [
            'sync_type' => $this->syncType,
            'message' => $this->buildMessage(),
            'results' => $this->results,
            'timestamp' => now()->toIso8601String(),
        ];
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









