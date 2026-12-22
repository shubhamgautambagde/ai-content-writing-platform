<?php
/**
 * Configuration template. Copy to config.local.php and fill real values.
 * config.local.php is git-ignored and never committed; live secrets never belong in this file.
 */
return [
    'app' => [
        'name'          => 'Content For Teams',
        'tagline'       => 'Brief, draft, review and publish marketing content in one workspace.',
        'env'           => 'production', // production | development
        'debug'         => false,        // production MUST be false (no stack traces)
        'timezone'      => 'UTC',
        'locale'        => 'en',
        'currency'      => 'INR',
        'support_email' => 'support@example.com',
        'brand_color'   => '#2457d6',
    ],
    'db' => [
        'host'     => '127.0.0.1',
        'port'     => 3306,
        'name'     => 'cw_platform',
        'user'     => 'cw_app',
        'pass'     => '',
        'charset'  => 'utf8mb4',
    ],
    'security' => [
        'session_name'        => 'CWSESSID',
        'session_idle_min'    => 720,    // 12 hours
        'session_absolute_hr' => 14,
        'password_min_len'    => 12,
        'login_max_attempts'  => 5,
        'login_window_min'    => 10,
        'reset_token_ttl_min' => 60,
        // 32 random bytes, base64. Generate with: php -r "echo base64_encode(random_bytes(32));"
        'secret_key'          => '',
    ],
    'mail' => [
        'transport'  => 'log', // mail | log (log writes storage/logs/mail.log when mail() is unavailable)
        'from_email' => 'no-reply@example.com',
        'from_name'  => 'Content For Teams',
    ],
    'provider' => [
        'enabled'   => false, // flipped true only from the admin/workspace settings UI after a verified connection
        'base_url'  => 'https://api.openai.com/v1',
        'model'     => 'gpt-4o-mini',
        'timeout'   => 8,
    ],
    'limits' => [
        'free_monthly_credits' => 10,
        'daily_job_cap'        => 50,
    ],
];
