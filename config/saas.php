<?php

/**
 * SaaS-specific configuration.
 * Maps plan names to Stripe Price IDs.
 */
return [
    'plans' => [
        'basic' => [
            'monthly' => env('STRIPE_PRICE_BASIC_MONTHLY', 'price_basic_monthly'),
            'yearly' => env('STRIPE_PRICE_BASIC_YEARLY', 'price_basic_yearly'),
        ],
        'pro' => [
            'monthly' => env('STRIPE_PRICE_PRO_MONTHLY', 'price_pro_monthly'),
            'yearly' => env('STRIPE_PRICE_PRO_YEARLY', 'price_pro_yearly'),
        ],
        'enterprise' => [
            'monthly' => env('STRIPE_PRICE_ENTERPRISE_MONTHLY', 'price_enterprise_monthly'),
            'yearly' => env('STRIPE_PRICE_ENTERPRISE_YEARLY', 'price_enterprise_yearly'),
        ],
    ],

    // Limits per plan (enforce in middleware or service layer)
    'limits' => [
        'free' => [
            'projects' => 2,
            'members' => 1,
        ],
        'basic' => [
            'projects' => 5,
            'members' => 3,
        ],
        'pro' => [
            'projects' => -1, // unlimited
            'members' => 10,
        ],
        'enterprise' => [
            'projects' => -1,
            'members' => -1,
        ],
    ],
];
