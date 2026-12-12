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
        // Store module path
        $this->module_path = dirname(__FILE__);
    }
	
    /**
     * Get jamf_connect information for serial_number
     *
     * @param string $serial serial number
     **/
    public function get_data($serial_number = '')
    {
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
        // Sanitize input
        $column = preg_replace("/[^A-Za-z0-9_\-]+/", '', $column);
        
        // Whitelist allowed columns to prevent column injection
        $allowed_columns = [
            'display_name', 'jamf_connect_id', 'password_last_changed', 'first_name',
            'last_name', 'locale', 'login', 'time_zone', 'last_analytics_checkin',
            'last_sign_in', 'last_license_check', 'password_current', 'version',
            'expiration_warning_last', 'first_run_done', 'last_certificate_expiration',
            'last_totp_notification', 'offline_mfa_setup_success', 'password_expiration_remaining_days',
            'unsent_offline_mfa_events', 'user_login_name'
        ];
        
        if (!in_array($column, $allowed_columns)) {
            jsonView([]);
            return;
        }
        
        jsonView(
            Jamf_connect_model::selectRaw("$column AS label, count(*) AS count")
                ->filter()
                ->groupBy($column)
                ->orderBy('count', 'desc')
                ->get()
                ->toArray()
        );
    }
} 