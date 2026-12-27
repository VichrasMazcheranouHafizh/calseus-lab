<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Demo data
    |--------------------------------------------------------------------------
    | Data demonstrasi selalu diberi label "DEMO" dan tidak boleh dianggap
    | sebagai transaksi nyata. Aktifkan hanya untuk lingkungan lokal/demo.
    */
    'seed_demo' => (bool) env('SEED_DEMO_DATA', false),

    'low_stock_cache_key' => 'calseus.low_stock_count',
];
