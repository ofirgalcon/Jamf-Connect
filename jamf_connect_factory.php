<?php

/** @var \Illuminate\Database\Eloquent\Factory $factory */
$factory->define(Jamf_connect_model::class, function (Faker\Generator $faker) {

    // Recent unix epochs only — bare unixTime() spans back to 1970.
    $recentUnix = function ($weight = 0.5, $from = '-1 year', $to = 'now') use ($faker) {
        $dt = $faker->optional($weight)->dateTimeBetween($from, $to);
        return $dt ? (int) $dt->format('U') : null;
    };

    return [
        'display_name' => 'Demo User',
        'jamf_connect_id' => '',
        'password_last_changed' => $recentUnix(0.7, '-2 years'),
        'first_name' => 'Demo',
        'last_name' => 'User',
        'locale' => 'en_GB',
        'login' => 'demo',
        'time_zone' => 'Europe/London',
        'last_analytics_checkin' => $recentUnix(0.4, '-2 years'),
        'last_sign_in' => $recentUnix(0.8, '-6 months'),
        'last_license_check' => $recentUnix(0.4, '-6 months'),
        'password_current' => true,
        'version' => $faker->numerify('#.#.#'),
        'expiration_warning_last' => $recentUnix(0.3, '-1 year'),
        'first_run_done' => $faker->boolean(90),
        'last_certificate_expiration' => $recentUnix(0.4, 'now', '+2 years'),
        'last_totp_notification' => $recentUnix(0.2, '-1 year'),
        'offline_mfa_setup_success' => $faker->boolean(70),
        'password_expiration_remaining_days' => $faker->optional(0.5)->numberBetween(0, 90),
        'unsent_offline_mfa_events' => $faker->numberBetween(0, 3),
        'user_login_name' => 'demo',
        'account_app' => 'self_service_plus',
        'ssplus_version' => '2.35.0',
        'login_plugin_version' => '3.15.0',
        'daemon_version' => '3.15.0',
        'login_window_enabled' => 1,
        'version_mismatch' => 0,
        'console_user' => 'demo',
        'state_present' => 1,
        'idp_provider' => 'Okta',
        'auth_server' => 'example.okta.com',
        'require_sign_in' => 1,
        'deny_local' => 0,
        'enable_fde' => 1,
        'migrate' => 1,
        'network_check' => 60,
        'temp_user_promotion' => 0,
        'license_expiration' => $recentUnix(0.3, 'now', '+2 years'),
        'license_edition' => 'Standard',
        'license_major_version' => 2,
        'license_seats' => 100,
        'user_email' => 'demo@example.com',
        'user_upn' => 'demo@example.com',
        'user_short_name' => 'demo',
        'user_full_name' => 'Demo User',
        'user_groups' => '',
        'user_password_set' => $recentUnix(0.2, '-3 years'),
        'user_cn' => '',
        'user_principal' => '',
        'user_home_directory' => '',
        'custom_short_name' => '',
        'computed_password_expire_date' => $recentUnix(0.2, 'now', '+1 year'),
        'ad_expiration' => $recentUnix(0.1, 'now', '+1 year'),
        'password_length' => $faker->optional(0.3)->numberBetween(8, 16),
    ];
});
