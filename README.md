Jamf Connect Module
===================

Collects Jamf Connect / Self Service+ account-management status for the console user, plus install and config inventory.

Supports Jamf Connect 2.x menu bar, JC 3.x login plugin, and Self Service+ with nested Connect.

After install or upgrade, run migrations. Client script changes need a new MunkiReport client install (or manual copy) to reach Macs.

Client script
----

* `scripts/jamf_connect.sh` reports `script_version` with each upload (useful to confirm Macs are running the expected collector)

Table Schema
----

### Identity / state

* display_name - VARCHAR - Display name
* jamf_connect_id - VARCHAR - IdP user id (IdToken / oid / sub)
* password_last_changed - BIGINT nullable - Unix epoch (UTC); parsed from Apple / ISO client strings
* first_name / last_name / locale / login / time_zone - VARCHAR
* last_analytics_checkin / last_sign_in / last_license_check - BIGINT nullable - Unix epoch (UTC)
* password_current - BOOLEAN nullable - Network and local passwords in sync
* version - VARCHAR - Connect.app version (nested under SS+ or standalone)
* expiration_warning_last / last_certificate_expiration / last_totp_notification - BIGINT nullable - Unix epoch (UTC)
* first_run_done / offline_mfa_setup_success - BOOLEAN nullable
* password_expiration_remaining_days / unsent_offline_mfa_events - INTEGER nullable
* user_login_name - VARCHAR

### Inventory

* account_app - VARCHAR - `self_service_plus` | `jamf_connect` | `none` (UI: Self Service+ / Jamf Connect / None)
* ssplus_version / login_plugin_version / daemon_version - VARCHAR
* login_window_enabled / version_mismatch / state_present - BOOLEAN nullable
* console_user - VARCHAR

### Config (no secrets)

* idp_provider / auth_server - VARCHAR
* require_sign_in / deny_local / enable_fde / migrate / temp_user_promotion - BOOLEAN nullable
* network_check - INTEGER nullable (minutes)
* license_expiration - BIGINT nullable - Unix epoch (UTC)
* license_edition - VARCHAR
* license_major_version / license_seats - INTEGER nullable

### Official state extras

* user_email / user_upn / user_short_name / user_full_name - VARCHAR
* user_groups - TEXT
* user_password_set - BIGINT nullable - Unix epoch (UTC)
* user_cn / user_principal / user_home_directory / custom_short_name - VARCHAR
* computed_password_expire_date / ad_expiration - BIGINT nullable - Unix epoch (UTC)
* password_length - INTEGER nullable
