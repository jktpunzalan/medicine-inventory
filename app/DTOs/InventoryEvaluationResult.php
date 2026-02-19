<?php

namespace App\DTOs;

class InventoryEvaluationResult
{
    public function __construct(
        public float $computedClosingStock,
        public ?float $variance,
        public ?float $variancePercent,
        public array $flags,
        public string $severity, // 'normal', 'flagged', 'blocked', 'pending_review'
        public ?string $blockReason = null,
    ) {}

    /**
     * Check if the entry should be blocked.
     */
    public function isBlocked(): bool
    {
        return $this->severity === 'blocked';
    }

    /**
     * Check if the entry requires supervisor review.
     */
    public function requiresReview(): bool
    {
        return $this->severity === 'pending_review';
    }

    /**
     * Check if the entry is flagged with warnings.
     */
    public function isFlagged(): bool
    {
        return $this->severity === 'flagged';
    }

    /**
     * Check if the entry is normal (no issues).
     */
    public function isNormal(): bool
    {
        return $this->severity === 'normal';
    }

    /**
     * Get a summary message for the evaluation.
     */
    public function getSummaryMessage(): string
    {
        if ($this->isBlocked()) {
            return $this->blockReason ?? 'Entry blocked due to validation errors.';
        }

        if ($this->requiresReview()) {
            return 'Entry submitted for supervisor review due to large discrepancy.';
        }

        if ($this->isFlagged()) {
            return 'Entry saved with warnings. Please verify the data is correct.';
        }

        return 'Entry saved successfully.';
    }

    /**
     * Convert to array for JSON responses.
     */
    public function toArray(): array
    {
        return [
            'computed_closing_stock' => round($this->computedClosingStock, 2),
            'variance' => $this->variance !== null ? round($this->variance, 2) : null,
            'variance_percent' => $this->variancePercent !== null ? round($this->variancePercent, 2) : null,
            'flags' => $this->flags,
            'severity' => $this->severity,
            'block_reason' => $this->blockReason,
            'message' => $this->getSummaryMessage(),
        ];
    }
}
