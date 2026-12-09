<?php

// Stripe keys are provided via environment variables so secrets never live
// in the repository. Set STRIPE_PUBLISHABLE_KEY / STRIPE_SECRET_KEY (and
// optionally STRIPE_MODE) in the hosting environment or your local shell.
return [
    // Test Mode Keys (for development)
    'test' => [
        'publishable_key' => getenv('STRIPE_PUBLISHABLE_KEY') ?: '',
        'secret_key' => getenv('STRIPE_SECRET_KEY') ?: '',
    ],


    // Current mode: 'test' or 'live'
    'mode' => getenv('STRIPE_MODE') ?: 'test',

    // Currency settings
    'currency' => 'myr',  // Malaysian Ringgit 

    // Minimum top-up amount (in cents/sen)
    'min_amount' => 100,  // RM 10.00 minimum

    // Maximum top-up amount (in cents/sen)
    'max_amount' => 100000,  // RM 1000.00 maximum
];
