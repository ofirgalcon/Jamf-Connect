<?php 

/**
 * jamf_connect class
 *
 * @package munkireport
 * @author 
 **/
class Jamf_connect_controller extends Module_controller
{
    function __construct()
    {
        $this->module_path = dirname(__FILE__);
    }
	
    /**
     * Get jamf_connect information for serial_number
     *
     * @param string $serial serial number
     **/
    public function get_data($serial_number = '')
    {
        if (empty($serial_number) || !is_string($serial_number) || strlen($serial_number) > 50
            || !preg_match('/^[a-zA-Z0-9\-_]+$/', $serial_number)) {
            jsonView(['error' => 'Invalid serial number format'], 400);
            return;
        }

        if (!authorized_for_serial($serial_number)) {
            jsonView(['error' => 'Unauthorized'], 403);
            return;
        }

        $result = Jamf_connect_model::select('jamf_connect.*')
            ->whereSerialNumber($serial_number)
            ->filter()
            ->limit(1)
            ->first();
        if ($result) {
            jsonView($result->toArray());
        } else {
            jsonView([]);
        }
    }

    public function get_list($column = '')
    {
        $column = preg_replace("/[^A-Za-z0-9_\-]+/", '', $column);
        
        $allowed_columns = [
            'display_name', 'jamf_connect_id', 'password_last_changed', 'first_name',
            'last_name', 'locale', 'login', 'time_zone', 'last_analytics_checkin',
            'last_sign_in', 'last_license_check', 'password_current', 'version',
            'expiration_warning_last', 'first_run_done', 'last_certificate_expiration',
            'last_totp_notification', 'offline_mfa_setup_success', 'password_expiration_remaining_days',
            'unsent_offline_mfa_events', 'user_login_name',
            'account_app', 'ssplus_version', 'login_plugin_version', 'daemon_version',
            'login_window_enabled', 'version_mismatch', 'console_user', 'state_present',
            'idp_provider', 'auth_server', 'require_sign_in', 'deny_local', 'enable_fde',
            'migrate', 'network_check', 'temp_user_promotion',
            'license_expiration', 'license_edition', 'license_major_version', 'license_seats',
            'user_email', 'user_upn', 'user_short_name', 'user_full_name',
        ];
        
        if (!in_array($column, $allowed_columns, true)) {
            jsonView([]);
            return;
        }
        
        // Qualify table — reportdata also has console_user (same pattern as superman)
        jsonView(
            Jamf_connect_model::selectRaw("jamf_connect.$column AS label, count(*) AS count")
                ->filter()
                ->groupBy("jamf_connect.$column")
                ->orderBy('count', 'desc')
                ->get()
                ->toArray()
        );
    }
}
