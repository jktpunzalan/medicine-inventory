<?php

return [
    'volatility' => [
        'stable_cv_lt' => 0.5,
        'variable_cv_lt' => 1.0,
        'min_non_zero_months' => 3,
    ],

    'petty_cash_dependency' => [
        'low_lt' => 0.10,
        'moderate_lt' => 0.30,
    ],

    'donation_utilization' => [
        'low_utilization_ratio_lt' => 0.50,
        'low_utilization_after_days' => 90,
    ],

    'reconciliation' => [
        'monthly_mismatch_warning_ratio' => 0.25,
        'monthly_mismatch_critical_ratio' => 0.50,
    ],
];
