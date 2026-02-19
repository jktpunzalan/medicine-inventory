<?php

namespace App\View\Components;

use Illuminate\View\Component;

class MosDisplay extends Component
{
    public ?float $mos;
    public ?float $onHand;
    public ?float $forecastMonthly;
    public bool $showLink;
    public ?string $atcCode;

    /**
     * Create a new component instance.
     */
    public function __construct(
        ?float $mos = null,
        ?float $onHand = null,
        ?float $forecastMonthly = null,
        bool $showLink = true,
        ?string $atcCode = null
    ) {
        $this->mos = $mos;
        $this->onHand = $onHand;
        $this->forecastMonthly = $forecastMonthly;
        $this->showLink = $showLink;
        $this->atcCode = $atcCode;
    }

    /**
     * Get the display value for MOS.
     */
    public function getDisplayValue(): string
    {
        // If on_hand is negative, show invalid state
        if ($this->onHand !== null && $this->onHand < 0) {
            return 'Invalid';
        }

        // If forecast is zero or negative, MOS cannot be computed
        if ($this->forecastMonthly === null || $this->forecastMonthly <= 0) {
            return 'N/A';
        }

        // If MOS is null, show N/A
        if ($this->mos === null) {
            return 'N/A';
        }

        // If MOS is negative (shouldn't happen with proper on_hand checks), show invalid
        if ($this->mos < 0) {
            return 'Invalid';
        }

        // Normal display
        return number_format($this->mos, 1);
    }

    /**
     * Get the CSS class for the MOS value.
     */
    public function getCssClass(): string
    {
        if ($this->onHand !== null && $this->onHand < 0) {
            return 'text-danger';
        }

        if ($this->forecastMonthly === null || $this->forecastMonthly <= 0) {
            return 'text-muted';
        }

        if ($this->mos === null || $this->mos < 0) {
            return 'text-muted';
        }

        if ($this->mos <= 1) {
            return 'text-danger';
        }

        if ($this->mos <= 3) {
            return 'text-warning';
        }

        return 'text-success';
    }

    /**
     * Check if we should show a link to data quality.
     */
    public function shouldShowDataQualityLink(): bool
    {
        if (!$this->showLink || !$this->atcCode) {
            return false;
        }

        return ($this->onHand !== null && $this->onHand < 0) || 
               ($this->mos !== null && $this->mos < 0);
    }

    /**
     * Get the view / contents that represent the component.
     */
    public function render()
    {
        return view('components.mos-display');
    }
}
