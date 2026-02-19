<?php

namespace App\Jobs;

use App\Models\DailyInventory;
use App\Services\DataQuality\DataQualityRuleEngine;
use App\Services\Notifications\DataQualityNotificationService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class RemindStaleIssuesJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected array $thresholds = [3, 7];

    /**
     * Execute the job.
     */
    public function handle(
        DataQualityRuleEngine $ruleEngine,
        DataQualityNotificationService $notificationService
    ): void {
        Log::info('Starting stale issues reminder scan...');

        try {
            $reminderCount = 0;

            // Check pending_review and flagged inventory entries
            $staleInventories = DailyInventory::whereIn('variance_status', ['pending_review', 'flagged'])
                ->where('created_at', '<', now()->subDays(3))
                ->with('item')
                ->get();

            foreach ($staleInventories as $inventory) {
                $daysOpen = (int) $inventory->created_at->diffInDays(now());

                foreach ($this->thresholds as $threshold) {
                    if ($daysOpen >= $threshold) {
                        $issue = [
                            'type' => $inventory->variance_status === 'pending_review' 
                                ? 'PENDING_REVIEW' 
                                : 'FLAGGED_INVENTORY',
                            'entity_type' => 'daily_inventory',
                            'entity_id' => $inventory->id,
                            'entity_name' => $inventory->item->name ?? $inventory->atc_code,
                        ];

                        try {
                            $notificationService->notifyReminderOnStaleIssue($issue, $threshold);
                            $reminderCount++;
                        } catch (\Exception $e) {
                            Log::warning("Failed to send reminder for inventory #{$inventory->id}", [
                                'error' => $e->getMessage(),
                            ]);
                        }
                    }
                }
            }

            // Also check data quality issues from the rule engine
            $issues = $ruleEngine->runAllChecks();
            
            foreach ($issues as $issue) {
                if (!isset($issue['created_at'])) {
                    continue;
                }

                $daysOpen = (int) now()->diffInDays($issue['created_at']);

                foreach ($this->thresholds as $threshold) {
                    if ($daysOpen >= $threshold) {
                        try {
                            $notificationService->notifyReminderOnStaleIssue($issue, $threshold);
                            $reminderCount++;
                        } catch (\Exception $e) {
                            Log::warning("Failed to send reminder for issue", [
                                'type' => $issue['type'],
                                'error' => $e->getMessage(),
                            ]);
                        }
                    }
                }
            }

            Log::info("Stale issues reminder scan completed. Sent {$reminderCount} reminders.");
        } catch (\Exception $e) {
            Log::error('Stale issues reminder scan failed: ' . $e->getMessage());
            throw $e;
        }
    }
}
