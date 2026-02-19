<?php

namespace App\Jobs;

use App\Services\DataQuality\DataQualityRuleEngine;
use App\Services\Notifications\DataQualityNotificationService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class ScanDataQualityIssuesJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Execute the job.
     */
    public function handle(
        DataQualityRuleEngine $ruleEngine,
        DataQualityNotificationService $notificationService
    ): void {
        Log::info('Starting daily data quality scan...');

        try {
            $issues = $ruleEngine->runAllChecks();
            $notifiedCount = 0;

            // Only notify for critical and warning issues
            $notifiableIssues = $issues->filter(function ($issue) {
                return in_array($issue['severity'], ['critical', 'warning']);
            });

            foreach ($notifiableIssues as $issue) {
                try {
                    $notificationService->notifyOnNewDataQualityIssue($issue);
                    $notifiedCount++;
                } catch (\Exception $e) {
                    Log::warning("Failed to notify for issue: {$issue['type']}", [
                        'entity_id' => $issue['entity_id'],
                        'error' => $e->getMessage(),
                    ]);
                }
            }

            Log::info("Data quality scan completed. Found {$issues->count()} issues, notified {$notifiedCount}.");
        } catch (\Exception $e) {
            Log::error('Data quality scan failed: ' . $e->getMessage());
            throw $e;
        }
    }
}
