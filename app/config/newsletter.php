<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Newsletter
    |--------------------------------------------------------------------------
    |
    | A digest is assembled from published content at send time; a freeform
    | newsletter uses the editor body instead. Sending is synchronous because
    | the deployment has no queue worker: production batches through Resend,
    | everything else falls back to the configured Laravel mailer.
    |
    */

    // The signup dialog and the signup route are off while the owner has the
    // newsletter paused. Set NEWSLETTER_PAUSED=false to resume.
    'paused' => filter_var(env('NEWSLETTER_PAUSED', true), FILTER_VALIDATE_BOOLEAN),

    'from' => env('NEWSLETTER_FROM', 'newsletter@plusthree.io'),

    'from_name' => env('NEWSLETTER_FROM_NAME', 'Plusthree'),

    'reply_to' => env('NEWSLETTER_REPLY_TO', env('SEO_CONTACT_EMAIL', 'info@plusthree.io')),

    // A public URL so preview emails behind a password still show the logo.
    'logo_url' => env('NEWSLETTER_LOGO_URL', 'https://plusthree.io/images/plusthree-logo.png'),

    /*
    | Sends to the list are disabled outside production unless explicitly
    | switched on. UAT uses the test-send action instead, which can only reach
    | the address that asks for it.
    */
    'allow_real_sends' => filter_var(
        env('NEWSLETTER_ALLOW_REAL_SENDS', env('APP_ENV') === 'production'),
        FILTER_VALIDATE_BOOLEAN,
    ),

    'test_address' => env('NEWSLETTER_TEST_ADDRESS'),

    'digest' => [
        'jobs' => 5,
        'articles' => 3,
        'events' => 2,
    ],

    'batch_size' => 100,

];
