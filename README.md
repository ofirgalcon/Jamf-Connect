Jamf Connect Module
===================

Collects Jamf Connect / Self Service+ account-management status for the console user, plus install and config inventory.

Supports Jamf Connect 2.x menu bar, JC 3.x login plugin, and Self Service+ with nested Connect.

After install or upgrade, run migrations. Client script changes need a new MunkiReport client install (or manual copy) to reach Macs.

Installation
---

Package `ofirgalcon/jamf_connect`. Install the tagged GitHub source into `local/modules/jamf_connect`, or configure Composer to use the GitHub VCS repository explicitly — public Packagist did not resolve this module when last checked, so a plain `composer require ofirgalcon/jamf_connect` may not find it. (Installing into `local/modules` also avoids stock MunkiReport 5's default module search paths, which do not include `vendor/ofirgalcon`.) Add `jamf_connect` to `MODULES` in `.env`, run `php please migrate`, then rebuild/reinstall the MunkiReport client package. Server deploy alone does not update existing Macs. Verify after a check-in with a user logged in on the Mac.

Client script
----

* `scripts/jamf_connect.sh` includes `script_version` in the local client report only when a Connect component is detected. The server does not store it, so it can verify a single Mac's local report but cannot confirm the expected collector version across the fleet from MunkiReport rows.

Reading the data
---

- Component detection (Connect app, login plugin, daemon, Self Service+) is separate from identity coverage. A plugin- or daemon-only install can report `account_app=none`; identity and password fields require the eligible console user's own Jamf Connect state plist.
- `state_present` checks that the state file exists (and is owned as expected); it does not prove its values were read.
- Self Service+ reports `version_mismatch=0` without a version comparison.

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

* account_app - VARCHAR - `self_service_plus` | `jamf_connect` | `none` (UI: Self Service+ / Jamf Connect / None); component detection only — `none` does not rule out a plugin/daemon-only install (see Reading the data)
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
