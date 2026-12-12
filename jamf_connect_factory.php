<?php

/** @var \Illuminate\Database\Eloquent\Factory $factory */
$factory->define(Jamf_connect_model::class, function (Faker\Generator $faker) {

    return [
        'display_name' => 'Demo User',
        'jamf_connect_id' => '',
        'password_last_changed' => '',
        'first_name' => 'Demo',
        'last_name' => 'User',
        'locale' => 'en_GB',
        'login' => 'demo',
        'time_zone' => 'Europe/London',
        'last_analytics_checkin' => '',
        'last_sign_in' => '',
        'last_license_check' => '',
        'password_current' => true,
        'version' => $faker->numerify('#.#.#'),
        'expiration_warning_last' => $faker->optional(0.3)->unixTime(),
        'first_run_done' => $faker->boolean(90),
        'last_certificate_expiration' => $faker->optional(0.4)->unixTime(),
        'last_totp_notification' => $faker->optional(0.2)->unixTime(),
        'offline_mfa_setup_success' => $faker->boolean(70),
        'password_expiration_remaining_days' => $faker->optional(0.5)->numberBetween(0, 90),
        'unsent_offline_mfa_events' => $faker->numberBetween(0, 3),
        'user_login_name' => 'demo',
    ];
});
