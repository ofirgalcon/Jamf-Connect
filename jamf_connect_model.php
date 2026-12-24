<?php

use munkireport\models\MRModel as Eloquent;

class Jamf_connect_model extends Eloquent
{
    protected $table = 'jamf_connect';

    protected $hidden = ['id', 'serial_number'];

    protected $fillable = [
      'serial_number',
      'display_name',
      'jamf_connect_id',
      'password_last_changed',
      'first_name',
      'last_name',
      'locale',
      'login',
      'time_zone',
      'last_analytics_checkin',
      'last_sign_in',
      'last_license_check',
      'password_current',
      'version',
      'expiration_warning_last',
      'first_run_done',
      'last_certificate_expiration',
      'last_totp_notification',
      'offline_mfa_setup_success',
      'password_expiration_remaining_days',
      'unsent_offline_mfa_events',
      'user_login_name',
      'account_app',
      'ssplus_version',
      'login_plugin_version',
      'daemon_version',
      'login_window_enabled',
      'version_mismatch',
      'console_user',
      'state_present',
      'idp_provider',
      'auth_server',
      'require_sign_in',
      'deny_local',
      'enable_fde',
      'migrate',
      'network_check',
      'temp_user_promotion',
      'license_expiration',
      'license_edition',
      'license_major_version',
      'license_seats',
      'user_email',
      'user_upn',
      'user_short_name',
      'user_full_name',
      'user_groups',
      'user_password_set',
      'user_cn',
      'user_principal',
      'user_home_directory',
      'custom_short_name',
      'computed_password_expire_date',
      'ad_expiration',
      'password_length',
    ];
}
