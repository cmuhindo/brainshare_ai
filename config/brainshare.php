<?php

return [
    'api_key' => env('ANTHROPIC_API_KEY'),
    'model' => env('ANTHROPIC_MODEL', 'claude-sonnet-5-6'),

    // Money. Every price here is an example: set your own.
    'currency' => env('CURRENCY', 'UGX'),
    'fee_percent' => (int) env('FEE_PERCENT', 20),
    'ai_free_daily' => (int) env('AI_FREE_DAILY', 20), // one free course, or 20 questions, a day
    'costs' => ['ask' => 1, 'course' => 20, 'paper' => 1, 'lesson' => 3],
    'credits' => [['credits' => 100, 'price' => 5000], ['credits' => 500, 'price' => 20000]],
    'school_credits' => [['credits' => 5000, 'price' => 180000], ['credits' => 20000, 'price' => 600000]],
    'pass' => ['days' => 30, 'price' => 10000],

    // 'manual' = payer sends mobile money and an admin confirms it. 'pesapal' = online checkout.
    'payments' => env('PAYMENTS', 'manual'),
    'manual_instructions' => env('PAY_INSTRUCTIONS', 'Send the amount by mobile money to the BrainShare number, then enter the transaction ID.'),
    'pesapal' => [
        'url' => env('PESAPAL_URL', 'https://cybqa.pesapal.com/pesapalv3'), // live: https://pay.pesapal.com/v3
        'key' => env('PESAPAL_KEY'),
        'secret' => env('PESAPAL_SECRET'),
        'ipn_id' => env('PESAPAL_IPN_ID'),
    ],

    'pdftoppm' => env('PDFTOPPM', 'pdftoppm'),

    // Exam centre
    'exam_timezone' => env('EXAM_TIMEZONE', 'Africa/Kampala'),
    'exam_opens' => env('EXAM_OPENS', '00:00'),
    'exam_closes' => env('EXAM_CLOSES', '23:59'),
    'exam_minutes' => (int) env('EXAM_MINUTES', 60),
    'exam_questions' => (int) env('EXAM_QUESTIONS', 50),
    'exam_typed' => (int) env('EXAM_TYPED', 10),
    'term_start' => env('TERM_START'), // e.g. 2027-02-01; "this term" counts from here
];
