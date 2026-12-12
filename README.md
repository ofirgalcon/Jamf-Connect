Jamf Connect Module
===================

Gets data about the current user's Jamf Connect status.

Table Schema
----

* display_name - VARCHAR(255) - Display name
* jamf_connect_id - VARCHAR(255) - Jamf Connect ID
* password_last_changed - VARCHAR(255) - Password last changed
* first_name - VARCHAR(255) - First name
* last_name - VARCHAR(255) - Last name
* locale - VARCHAR(255) - Locale
* login - VARCHAR(255) - Login
* time_zone - VARCHAR(255) - Time zone
* last_analytics_checkin - VARCHAR(255) - Last analytics checkin
* last_sign_in - VARCHAR(255) - Last sign in
* last_license_check - VARCHAR(255) - Last license check
* password_current - BOOLEAN - Password current
* version - VARCHAR(255) - Application version
* expiration_warning_last - TIMESTAMP - Last expiration warning
* first_run_done - BOOLEAN - First run complete
* last_certificate_expiration - TIMESTAMP - Last certificate expiration
* last_totp_notification - TIMESTAMP - Last TOTP notification
* offline_mfa_setup_success - BOOLEAN - Offline MFA setup success
* password_expiration_remaining_days - INTEGER - Password expiration remaining days
* unsent_offline_mfa_events - INTEGER - Unsent offline MFA events
* user_login_name - VARCHAR(255) - User login name
