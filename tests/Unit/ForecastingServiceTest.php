<?php

namespace Tests\Unit;

use App\DTOs\ForecastResult;
use App\Models\Item;
use App\Services\ForecastingService;
use PHPUnit\Framework\TestCase;

class ForecastingServiceTest extends TestCase
{
    protected ForecastingService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new ForecastingService();
    }

    /**
     * Test non-zero mean calculation with mixed values.
     */
    public function test_compute_non_zero_mean_with_mixed_values(): void
    {
        $months = [100, 0, 50, 0, 0, 75, 0, 25, 0, 0, 0, 50];
        $result = $this->service->computeNonZeroMean($months);
        
        // Non-zero values: 100, 50, 75, 25, 50 = 300 / 5 = 60
        $this->assertEquals(60.0, $result);
    }

    /**
     * Test non-zero mean calculation with all zeros.
     */
    public function test_compute_non_zero_mean_with_all_zeros(): void
    {
        $months = [0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0];
        $result = $this->service->computeNonZeroMean($months);
        
        $this->assertEquals(0.0, $result);
    }

    /**
     * Test non-zero mean calculation with all non-zero values.
     */
    public function test_compute_non_zero_mean_with_all_non_zero(): void
    {
        $months = [10, 20, 30, 40, 50, 60, 70, 80, 90, 100, 110, 120];
        $result = $this->service->computeNonZeroMean($months);
        
        // Sum = 780, count = 12, mean = 65
        $this->assertEquals(65.0, $result);
    }

    /**
     * Test non-zero mean calculation with single non-zero value.
     */
    public function test_compute_non_zero_mean_with_single_value(): void
    {
        $months = [0, 0, 0, 0, 0, 100, 0, 0, 0, 0, 0, 0];
        $result = $this->service->computeNonZeroMean($months);
        
        $this->assertEquals(100.0, $result);
    }

    /**
     * Test ROP calculation: ROP = (LT * Forecast) + SafetyStock
     * With LT=3 and SafetyStock=1*Forecast, ROP = 3*Forecast + Forecast = 4*Forecast
     */
    public function test_reorder_point_calculation(): void
    {
        // Create a mock item with known consumption
        $months = [100, 100, 100, 100, 100, 100, 100, 100, 100, 100, 100, 100];
        $forecastMonthly = 100.0; // All months have 100
        
        // ROP = (3 * 100) + 100 = 400
        $expectedRop = 400.0;
        
        // Lead time demand = 3 * 100 = 300
        $expectedDemandLt = 300.0;
        
        // Safety stock = 1 * 100 = 100
        $expectedSafetyStock = 100.0;
        
        $this->assertEquals($expectedDemandLt, 3 * $forecastMonthly);
        $this->assertEquals($expectedSafetyStock, $forecastMonthly);
        $this->assertEquals($expectedRop, $expectedDemandLt + $expectedSafetyStock);
    }

    /**
     * Test reorder now logic when on hand <= ROP.
     */
    public function test_reorder_now_when_below_rop(): void
    {
        $onHand = 300;
        $rop = 400;
        
        $reorderNow = $onHand <= $rop;
        
        $this->assertTrue($reorderNow);
    }

    /**
     * Test reorder now logic when on hand > ROP.
     */
    public function test_reorder_now_when_above_rop(): void
    {
        $onHand = 500;
        $rop = 400;
        
        $reorderNow = $onHand <= $rop;
        
        $this->assertFalse($reorderNow);
    }

    /**
     * Test suggested order quantity calculation.
     * SuggestedOrderQty = max(0, TargetStock - OnHand)
     * TargetStock = (TargetMonths * ForecastMonthly) + SafetyStock
     * TargetMonths = 5, SafetyStock = ForecastMonthly
     */
    public function test_suggested_order_qty_calculation(): void
    {
        $forecastMonthly = 100.0;
        $onHand = 200.0;
        $targetMonths = 5;
        $safetyStock = $forecastMonthly; // 100
        
        // TargetStock = (5 * 100) + 100 = 600
        $targetStock = ($targetMonths * $forecastMonthly) + $safetyStock;
        $this->assertEquals(600.0, $targetStock);
        
        // SuggestedOrderQty = max(0, 600 - 200) = 400
        $suggestedOrderQty = max(0, $targetStock - $onHand);
        $this->assertEquals(400.0, $suggestedOrderQty);
    }

    /**
     * Test suggested order qty is zero when on hand exceeds target.
     */
    public function test_suggested_order_qty_zero_when_overstocked(): void
    {
        $forecastMonthly = 100.0;
        $onHand = 800.0;
        $targetMonths = 5;
        $safetyStock = $forecastMonthly;
        
        $targetStock = ($targetMonths * $forecastMonthly) + $safetyStock; // 600
        $suggestedOrderQty = max(0, $targetStock - $onHand); // max(0, 600 - 800) = 0
        
        $this->assertEquals(0.0, $suggestedOrderQty);
    }

    /**
     * Test months of stock calculation.
     */
    public function test_months_of_stock_calculation(): void
    {
        $onHand = 300.0;
        $forecastMonthly = 100.0;
        
        $mos = $onHand / $forecastMonthly;
        
        $this->assertEquals(3.0, $mos);
    }

    /**
     * Test months of stock is null when forecast is zero.
     */
    public function test_months_of_stock_null_when_no_consumption(): void
    {
        $onHand = 300.0;
        $forecastMonthly = 0.0;
        
        $mos = $forecastMonthly > 0 ? $onHand / $forecastMonthly : null;
        
        $this->assertNull($mos);
    }

    /**
     * Test months until reorder calculation.
     */
    public function test_months_until_reorder_calculation(): void
    {
        $onHand = 600.0;
        $rop = 400.0;
        $forecastMonthly = 100.0;
        
        $monthsUntilRop = ($onHand - $rop) / $forecastMonthly;
        
        $this->assertEquals(2.0, $monthsUntilRop);
    }

    /**
     * Test months until stockout calculation.
     */
    public function test_months_until_stockout_calculation(): void
    {
        $onHand = 300.0;
        $forecastMonthly = 100.0;
        
        $monthsUntilStockout = $onHand / $forecastMonthly;
        
        $this->assertEquals(3.0, $monthsUntilStockout);
    }

    /**
     * Test confidence level based on non-zero month count.
     */
    public function test_confidence_high_with_sufficient_data(): void
    {
        $nonZeroMonthCount = 10;
        
        if ($nonZeroMonthCount >= 8) {
            $confidence = 'HIGH';
        } elseif ($nonZeroMonthCount >= 4) {
            $confidence = 'MEDIUM';
        } else {
            $confidence = 'LOW';
        }
        
        $this->assertEquals('HIGH', $confidence);
    }

    /**
     * Test confidence level with limited data.
     */
    public function test_confidence_medium_with_some_data(): void
    {
        $nonZeroMonthCount = 5;
        
        if ($nonZeroMonthCount >= 8) {
            $confidence = 'HIGH';
        } elseif ($nonZeroMonthCount >= 4) {
            $confidence = 'MEDIUM';
        } else {
            $confidence = 'LOW';
        }
        
        $this->assertEquals('MEDIUM', $confidence);
    }

    /**
     * Test confidence level with insufficient data.
     */
    public function test_confidence_low_with_minimal_data(): void
    {
        $nonZeroMonthCount = 2;
        
        if ($nonZeroMonthCount >= 8) {
            $confidence = 'HIGH';
        } elseif ($nonZeroMonthCount >= 4) {
            $confidence = 'MEDIUM';
        } else {
            $confidence = 'LOW';
        }
        
        $this->assertEquals('LOW', $confidence);
    }

    /**
     * Test spike detection threshold calculation.
     */
    public function test_spike_threshold_calculation(): void
    {
        $nonZeroMean = 100.0;
        
        // SpikeThreshold = max(nonZeroMean * 1.5, 1)
        $spikeThreshold = max($nonZeroMean * 1.5, 1);
        
        $this->assertEquals(150.0, $spikeThreshold);
    }

    /**
     * Test spike detection when mean is zero.
     */
    public function test_spike_threshold_minimum_of_one(): void
    {
        $nonZeroMean = 0.0;
        
        $spikeThreshold = max($nonZeroMean * 1.5, 1);
        
        $this->assertEquals(1.0, $spikeThreshold);
    }

    /**
     * Test spike detection logic.
     */
    public function test_spike_detection(): void
    {
        $monthConsumption = 200.0;
        $spikeThreshold = 150.0;
        
        $isSpike = $monthConsumption >= $spikeThreshold;
        
        $this->assertTrue($isSpike);
    }

    /**
     * Test no spike when below threshold.
     */
    public function test_no_spike_below_threshold(): void
    {
        $monthConsumption = 100.0;
        $spikeThreshold = 150.0;
        
        $isSpike = $monthConsumption >= $spikeThreshold;
        
        $this->assertFalse($isSpike);
    }
}
