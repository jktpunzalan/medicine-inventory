<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Blocking Rules (Hard Stops)
    |--------------------------------------------------------------------------
    */

    // Block entries that would result in negative closing stock
    'block_negative_closing_stock' => env('INTEGRITY_BLOCK_NEGATIVE_CLOSING', true),

    // Block if items.on_hand would become negative
    'block_negative_on_hand' => env('INTEGRITY_BLOCK_NEGATIVE_ON_HAND', true),

    // Require physical count on every submission
    'require_physical_count' => env('INTEGRITY_REQUIRE_PHYSICAL_COUNT', false),

    /*
    |--------------------------------------------------------------------------
    | Quantity Bounds
    |--------------------------------------------------------------------------
    */

    // Maximum quantity allowed per field (blocks absurd values)
    'max_quantity_per_field' => env('INTEGRITY_MAX_QUANTITY', 100000),

    // Allow decimal quantities (false = round to int)
    'allow_decimal_quantities' => env('INTEGRITY_ALLOW_DECIMALS', false),

    /*
    |--------------------------------------------------------------------------
    | Variance Thresholds (Warn vs Block)
    |--------------------------------------------------------------------------
    */

    // Warn if variance exceeds this percentage
    'variance_warn_percent' => env('INTEGRITY_VARIANCE_WARN_PERCENT', 5),

    // Block if variance exceeds this percentage
    'variance_block_percent' => env('INTEGRITY_VARIANCE_BLOCK_PERCENT', 20),

    // Warn if absolute variance exceeds this value
    'variance_warn_absolute' => env('INTEGRITY_VARIANCE_WARN_ABSOLUTE', 10),

    // Block if absolute variance exceeds this value
    'variance_block_absolute' => env('INTEGRITY_VARIANCE_BLOCK_ABSOLUTE', 50),

    /*
    |--------------------------------------------------------------------------
    | Opening Stock Mismatch Detection
    |--------------------------------------------------------------------------
    */

    // Warn if opening stock doesn't match previous closing
    'opening_mismatch_warn' => env('INTEGRITY_OPENING_MISMATCH_WARN', true),

    // Block if opening stock doesn't match previous closing
    'opening_mismatch_block' => env('INTEGRITY_OPENING_MISMATCH_BLOCK', false),

    // Tolerance for mismatch detection
    'opening_mismatch_tolerance' => env('INTEGRITY_OPENING_MISMATCH_TOLERANCE', 0),

    /*
    |--------------------------------------------------------------------------
    | Delivery Validations
    |--------------------------------------------------------------------------
    */

    // Warn on duplicate delivery reference number for same item/date
    'delivery_duplicate_ref_warn' => env('INTEGRITY_DELIVERY_DUPLICATE_WARN', true),

    // Block on duplicate delivery reference number
    'delivery_duplicate_ref_block' => env('INTEGRITY_DELIVERY_DUPLICATE_BLOCK', false),

    // Multiplier for flagging unusually large deliveries (vs monthly avg)
    'delivery_large_quantity_multiplier' => env('INTEGRITY_DELIVERY_LARGE_MULTIPLIER', 5),

    /*
    |--------------------------------------------------------------------------
    | Supervisor Review
    |--------------------------------------------------------------------------
    */

    // Enable supervisor review workflow for flagged entries
    'enable_supervisor_review' => env('INTEGRITY_ENABLE_REVIEW', true),

    /*
    |--------------------------------------------------------------------------
    | Audit Settings
    |--------------------------------------------------------------------------
    */

    // Enable detailed audit logging
    'enable_audit_logging' => env('INTEGRITY_ENABLE_AUDIT', true),

    // Retain audit logs for this many days (0 = forever)
    'audit_log_retention_days' => env('INTEGRITY_AUDIT_RETENTION_DAYS', 0),
];
