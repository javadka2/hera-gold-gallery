<?php

return [
    // Opt-in UI profile. No feature flag may bypass backend permission checks.
    'retail_ui' => (bool) env('GOLD_RETAIL_UI', false),
];
