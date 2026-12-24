#!/bin/bash
#
# Collect Jamf Connect / Self Service+ account-management inventory for MunkiReport.
# Version: 11
#

SCRIPT_VERSION='11'

CWD=$(dirname "$0")
CACHEDIR="${CWD}/cache/"
OUTPUT_FILE="${CACHEDIR}jamf_connect.txt"
SEPARATOR=' = '

NESTED_CONNECT="/Applications/Self Service+.app/Contents/MacOS/Jamf Connect.app"
STANDALONE_CONNECT="/Applications/Jamf Connect.app"
SSPLUS_APP="/Applications/Self Service+.app"
LOGIN_BUNDLE="/Library/Security/SecurityAgentPlugins/JamfConnectLogin.bundle"
DAEMON_LIBRARY="/Library/Application Support/JamfConnect/JCDaemon.app"
DAEMON_NESTED="/Applications/Self Service+.app/Contents/MacOS/JCDaemon.app"
AUTHCHANGER="/usr/local/bin/authchanger"

mkdir -p "${CACHEDIR}"

plist_short_version() {
    local app="$1"
    if [ -f "${app}/Contents/Info.plist" ]; then
        defaults read "${app}/Contents/Info.plist" CFBundleShortVersionString 2>/dev/null || true
    fi
}

major_of() {
    local v="$1"
    echo "${v%%.*}"
}

# Prefer managed prefs, then /Library/Preferences
pref_read() {
    local domain="$1"
    local key="$2"
    local val=""
    val=$(defaults read "/Library/Managed Preferences/${domain}" "${key}" 2>/dev/null) || true
    if [ -z "${val}" ]; then
        val=$(defaults read "/Library/Preferences/${domain}.plist" "${key}" 2>/dev/null) || true
    fi
    if [ -z "${val}" ]; then
        val=$(defaults read "${domain}" "${key}" 2>/dev/null) || true
    fi
    echo "${val}"
}

# Nested key via PlistBuddy on managed/library plist files
pref_buddy() {
    local domain="$1"
    local path="$2"
    local file=""
    for file in \
        "/Library/Managed Preferences/${domain}.plist" \
        "/Library/Preferences/${domain}.plist"
    do
        if [ -f "${file}" ]; then
            /usr/libexec/PlistBuddy -c "Print ${path}" "${file}" 2>/dev/null && return 0
        fi
    done
    return 1
}

bool_norm() {
    local v
    v=$(echo "$1" | tr '[:upper:]' '[:lower:]')
    case "${v}" in
        1|true|yes) echo 1 ;;
        0|false|no) echo 0 ;;
        *) echo "" ;;
    esac
}

emit() {
    local key="$1"
    local val="$2"
    # Strip newlines from multi-line values for the text report format
    val=$(printf '%s' "${val}" | tr '\n' ' ' | sed 's/[[:space:]]*$//')
    echo "${key}${SEPARATOR}${val}" >> "${OUTPUT_FILE}"
}

# --- Detect components ---
CONNECT_APP=""
ACCOUNT_APP="none"
if [ -d "${NESTED_CONNECT}" ]; then
    CONNECT_APP="${NESTED_CONNECT}"
    ACCOUNT_APP="self_service_plus"
elif [ -d "${STANDALONE_CONNECT}" ]; then
    CONNECT_APP="${STANDALONE_CONNECT}"
    ACCOUNT_APP="jamf_connect"
fi

HAS_LOGIN=0
[ -d "${LOGIN_BUNDLE}" ] && HAS_LOGIN=1

DAEMON_APP=""
if [ -d "${DAEMON_LIBRARY}" ]; then
    DAEMON_APP="${DAEMON_LIBRARY}"
elif [ -d "${DAEMON_NESTED}" ]; then
    DAEMON_APP="${DAEMON_NESTED}"
fi

HAS_SSPLUS=0
[ -d "${SSPLUS_APP}" ] && HAS_SSPLUS=1

# Installed if Connect (nested/standalone), login plugin, or library/nested daemon
INSTALLED=0
if [ -n "${CONNECT_APP}" ] || [ "${HAS_LOGIN}" -eq 1 ] || [ -n "${DAEMON_APP}" ]; then
    INSTALLED=1
fi

: > "${OUTPUT_FILE}"

if [ "${INSTALLED}" -eq 0 ]; then
    emit "installed" "0"
    exit 0
fi

emit "installed" "1"
emit "script_version" "${SCRIPT_VERSION}"
emit "account_app" "${ACCOUNT_APP}"

VERSION=""
SSPLUS_VERSION=""
LOGIN_PLUGIN_VERSION=""
DAEMON_VERSION=""

if [ -n "${CONNECT_APP}" ]; then
    VERSION=$(plist_short_version "${CONNECT_APP}")
fi
if [ "${HAS_SSPLUS}" -eq 1 ]; then
    SSPLUS_VERSION=$(plist_short_version "${SSPLUS_APP}")
fi
if [ "${HAS_LOGIN}" -eq 1 ]; then
    LOGIN_PLUGIN_VERSION=$(plist_short_version "${LOGIN_BUNDLE}")
fi
if [ -n "${DAEMON_APP}" ]; then
    DAEMON_VERSION=$(plist_short_version "${DAEMON_APP}")
fi

emit "version" "${VERSION}"
emit "ssplus_version" "${SSPLUS_VERSION}"
emit "login_plugin_version" "${LOGIN_PLUGIN_VERSION}"
emit "daemon_version" "${DAEMON_VERSION}"

# version_mismatch: only when both standalone Connect and login majors are known
VERSION_MISMATCH=""
if [ "${ACCOUNT_APP}" = "jamf_connect" ] && [ -n "${VERSION}" ] && [ -n "${LOGIN_PLUGIN_VERSION}" ]; then
    if [ "$(major_of "${VERSION}")" != "$(major_of "${LOGIN_PLUGIN_VERSION}")" ]; then
        VERSION_MISMATCH="1"
    else
        VERSION_MISMATCH="0"
    fi
elif [ "${ACCOUNT_APP}" = "self_service_plus" ]; then
    # SS+ + login major skew is expected; not a mismatch
    VERSION_MISMATCH="0"
fi
emit "version_mismatch" "${VERSION_MISMATCH}"

# login_window_enabled
LOGIN_WINDOW_ENABLED=""
if [ -x "${AUTHCHANGER}" ]; then
    if "${AUTHCHANGER}" -print 2>/dev/null | grep -q 'JamfConnectLogin'; then
        LOGIN_WINDOW_ENABLED="1"
    else
        LOGIN_WINDOW_ENABLED="0"
    fi
fi
emit "login_window_enabled" "${LOGIN_WINDOW_ENABLED}"

# Console user
currentUser=$(ls -l /dev/console 2>/dev/null | awk '{ print $3 }')
uid=""
if [ -n "${currentUser}" ] && [ "${currentUser}" != "root" ]; then
    uid=$(id -u "${currentUser}" 2>/dev/null) || uid=""
fi
CONSOLE_USER=""
STATE_PRESENT="0"
STATE_FILE=""

if [ -n "${uid}" ] && [ "${uid}" -ge 501 ] 2>/dev/null; then
    CONSOLE_USER="${currentUser}"
    STATE_FILE="/Users/${currentUser}/Library/Preferences/com.jamf.connect.state.plist"
    if [ -f "${STATE_FILE}" ] && [ ! -L "${STATE_FILE}" ]; then
        owner_uid=$(stat -f %u "${STATE_FILE}" 2>/dev/null) || owner_uid=""
        if [ "${owner_uid}" = "${uid}" ]; then
            STATE_PRESENT="1"
        else
            STATE_FILE=""
        fi
    else
        STATE_FILE=""
    fi
fi
emit "console_user" "${CONSOLE_USER}"
emit "state_present" "${STATE_PRESENT}"

# Helpers for state
state_defaults() {
    local key="$1"
    [ -n "${STATE_FILE}" ] || return 0
    defaults read "${STATE_FILE}" "${key}" 2>/dev/null || true
}

state_buddy() {
    local path="$1"
    [ -n "${STATE_FILE}" ] || return 0
    /usr/libexec/PlistBuddy -c "Print ${path}" "${STATE_FILE}" 2>/dev/null || true
}

# --- State keys ---
DISPLAY_NAME=""
FIRST_NAME=""
LAST_NAME=""
LOGIN=""
LOCALE=""
TIME_ZONE=""
JAMF_CONNECT_ID=""
PASSWORD_LAST_CHANGED=""
USER_EMAIL=""
USER_UPN=""
USER_LOGIN_NAME=""
USER_SHORT_NAME=""
USER_FULL_NAME=""
USER_GROUPS=""
USER_PASSWORD_SET=""
USER_CN=""
USER_PRINCIPAL=""
USER_HOME_DIRECTORY=""
CUSTOM_SHORT_NAME=""
PASSWORD_CURRENT=""
FIRST_RUN_DONE=""
LAST_SIGN_IN=""
LAST_LICENSE_CHECK=""
LAST_ANALYTICS_CHECKIN=""
EXPIRATION_WARNING_LAST=""
LAST_CERTIFICATE_EXPIRATION=""
LAST_TOTP_NOTIFICATION=""
OFFLINE_MFA_SETUP_SUCCESS=""
PASSWORD_EXPIRATION_REMAINING_DAYS=""
UNSENT_OFFLINE_MFA_EVENTS=""
COMPUTED_PASSWORD_EXPIRE_DATE=""
AD_EXPIRATION=""
PASSWORD_LENGTH=""

if [ "${STATE_PRESENT}" = "1" ]; then
    DISPLAY_NAME=$(state_defaults DisplayName)
    PASSWORD_CURRENT=$(bool_norm "$(state_defaults PasswordCurrent)")
    FIRST_RUN_DONE=$(bool_norm "$(state_defaults FirstRunDone)")
    LAST_SIGN_IN=$(state_defaults LastSignIn)
    LAST_LICENSE_CHECK=$(state_defaults LicenseCheckLastRequestDate)
    LAST_ANALYTICS_CHECKIN=$(state_defaults LastPreferenceAnalyticsCheckIn)
    EXPIRATION_WARNING_LAST=$(state_defaults ExpirationWarningLast)
    LAST_CERTIFICATE_EXPIRATION=$(state_defaults LastCertificateExpiration)
    LAST_TOTP_NOTIFICATION=$(state_defaults LastTOTPNotification)
    OFFLINE_MFA_SETUP_SUCCESS=$(bool_norm "$(state_defaults OfflineMFASetupSuccess)")
    PASSWORD_EXPIRATION_REMAINING_DAYS=$(state_defaults PasswordExpirationRemainingDays)
    UNSENT_OFFLINE_MFA_EVENTS=$(state_defaults UnsentOfflineMFAEvents)
    USER_LOGIN_NAME=$(state_defaults UserLoginName)
    USER_EMAIL=$(state_defaults UserEmail)
    USER_UPN=$(state_defaults UserUPN)
    USER_SHORT_NAME=$(state_defaults UserShortName)
    USER_FULL_NAME=$(state_defaults UserFullName)
    USER_PASSWORD_SET=$(state_defaults UserPasswordSet)
    USER_CN=$(state_defaults UserCN)
    USER_PRINCIPAL=$(state_defaults UserPrincipal)
    USER_HOME_DIRECTORY=$(state_defaults UserHomeDirectory)
    CUSTOM_SHORT_NAME=$(state_defaults CustomShortName)
    FIRST_NAME=$(state_defaults UserFirstName)
    LAST_NAME=$(state_defaults UserLastName)
    COMPUTED_PASSWORD_EXPIRE_DATE=$(state_defaults ComputedPasswordExpireDate)
    AD_EXPIRATION=$(state_defaults ADExpiration)
    PASSWORD_LENGTH=$(state_defaults PasswordLength)

    # UserGroups may be an array
    USER_GROUPS=$(state_buddy ":UserGroups" \
        | sed -e '/^Array {/d' -e '/^}/d' -e 's/^[[:space:]]*//' -e '/^$/d' \
        | paste -sd ',' -)

    # IdToken dual-read (Okta + common OIDC)
    if [ -z "${JAMF_CONNECT_ID}" ]; then
        JAMF_CONNECT_ID=$(state_buddy ":IdToken:user:id")
    fi
    if [ -z "${JAMF_CONNECT_ID}" ]; then
        JAMF_CONNECT_ID=$(state_buddy ":IdToken:oid")
    fi
    if [ -z "${JAMF_CONNECT_ID}" ]; then
        JAMF_CONNECT_ID=$(state_buddy ":IdToken:sub")
    fi
    if [ -z "${PASSWORD_LAST_CHANGED}" ]; then
        PASSWORD_LAST_CHANGED=$(state_buddy ":IdToken:user:passwordChanged")
    fi
    if [ -z "${FIRST_NAME}" ]; then
        FIRST_NAME=$(state_buddy ":IdToken:user:profile:firstName")
    fi
    if [ -z "${FIRST_NAME}" ]; then
        FIRST_NAME=$(state_buddy ":IdToken:given_name")
    fi
    if [ -z "${LAST_NAME}" ]; then
        LAST_NAME=$(state_buddy ":IdToken:user:profile:lastName")
    fi
    if [ -z "${LAST_NAME}" ]; then
        LAST_NAME=$(state_buddy ":IdToken:family_name")
    fi
    if [ -z "${LOGIN}" ]; then
        LOGIN=$(state_buddy ":IdToken:user:profile:login")
    fi
    if [ -z "${LOGIN}" ]; then
        LOGIN=$(state_buddy ":IdToken:preferred_username")
    fi
    if [ -z "${LOCALE}" ]; then
        LOCALE=$(state_buddy ":IdToken:user:profile:locale")
    fi
    if [ -z "${TIME_ZONE}" ]; then
        TIME_ZONE=$(state_buddy ":IdToken:user:profile:timeZone")
    fi
    if [ -z "${USER_UPN}" ]; then
        USER_UPN=$(state_buddy ":IdToken:upn")
    fi
    if [ -z "${USER_EMAIL}" ]; then
        USER_EMAIL=$(state_buddy ":IdToken:email")
    fi
    if [ -z "${DISPLAY_NAME}" ] && [ -n "${USER_FULL_NAME}" ]; then
        DISPLAY_NAME="${USER_FULL_NAME}"
    fi
    if [ -z "${LOGIN}" ] && [ -n "${USER_LOGIN_NAME}" ]; then
        LOGIN="${USER_LOGIN_NAME}"
    fi
    if [ -z "${LOGIN}" ] && [ -n "${USER_UPN}" ]; then
        LOGIN="${USER_UPN}"
    fi
    if [ -z "${LOGIN}" ] && [ -n "${DISPLAY_NAME}" ]; then
        LOGIN="${DISPLAY_NAME}"
    fi
fi

emit "display_name" "${DISPLAY_NAME}"
emit "jamf_connect_id" "${JAMF_CONNECT_ID}"
emit "password_last_changed" "${PASSWORD_LAST_CHANGED}"
emit "first_name" "${FIRST_NAME}"
emit "last_name" "${LAST_NAME}"
emit "locale" "${LOCALE}"
emit "login" "${LOGIN}"
emit "time_zone" "${TIME_ZONE}"
emit "last_analytics_checkin" "${LAST_ANALYTICS_CHECKIN}"
emit "last_sign_in" "${LAST_SIGN_IN}"
emit "last_license_check" "${LAST_LICENSE_CHECK}"
emit "password_current" "${PASSWORD_CURRENT}"
emit "expiration_warning_last" "${EXPIRATION_WARNING_LAST}"
emit "first_run_done" "${FIRST_RUN_DONE}"
emit "last_certificate_expiration" "${LAST_CERTIFICATE_EXPIRATION}"
emit "last_totp_notification" "${LAST_TOTP_NOTIFICATION}"
emit "offline_mfa_setup_success" "${OFFLINE_MFA_SETUP_SUCCESS}"
emit "password_expiration_remaining_days" "${PASSWORD_EXPIRATION_REMAINING_DAYS}"
emit "unsent_offline_mfa_events" "${UNSENT_OFFLINE_MFA_EVENTS}"
emit "user_login_name" "${USER_LOGIN_NAME}"
emit "user_email" "${USER_EMAIL}"
emit "user_upn" "${USER_UPN}"
emit "user_short_name" "${USER_SHORT_NAME}"
emit "user_full_name" "${USER_FULL_NAME}"
emit "user_groups" "${USER_GROUPS}"
emit "user_password_set" "${USER_PASSWORD_SET}"
emit "user_cn" "${USER_CN}"
emit "user_principal" "${USER_PRINCIPAL}"
emit "user_home_directory" "${USER_HOME_DIRECTORY}"
emit "custom_short_name" "${CUSTOM_SHORT_NAME}"
emit "computed_password_expire_date" "${COMPUTED_PASSWORD_EXPIRE_DATE}"
emit "ad_expiration" "${AD_EXPIRATION}"
emit "password_length" "${PASSWORD_LENGTH}"

# --- Managed prefs / config ---
IDP_PROVIDER=""
AUTH_SERVER=""
REQUIRE_SIGN_IN=""
DENY_LOCAL=""
ENABLE_FDE=""
MIGRATE=""
NETWORK_CHECK=""
TEMP_USER_PROMOTION=""
LICENSE_EXPIRATION=""
LICENSE_EDITION=""
LICENSE_MAJOR_VERSION=""
LICENSE_SEATS=""

IDP_PROVIDER=$(pref_buddy "com.jamf.connect" ":IdPSettings:Provider" || true)
if [ -z "${IDP_PROVIDER}" ]; then
    IDP_PROVIDER=$(pref_read "com.jamf.connect" "Provider")
fi
if [ -z "${IDP_PROVIDER}" ]; then
    IDP_PROVIDER=$(pref_read "com.jamf.connect.login" "OIDCProvider")
fi

AUTH_SERVER=$(pref_buddy "com.jamf.connect" ":IdPSettings:OktaAuthServer" || true)
if [ -z "${AUTH_SERVER}" ]; then
    AUTH_SERVER=$(pref_read "com.jamf.connect" "OktaAuthServer")
fi
if [ -z "${AUTH_SERVER}" ]; then
    AUTH_SERVER=$(pref_read "com.jamf.connect.login" "AuthServer")
fi

REQUIRE_SIGN_IN=$(bool_norm "$(pref_buddy "com.jamf.connect" ":SignIn:RequireSignIn" || true)")
if [ -z "${REQUIRE_SIGN_IN}" ]; then
    REQUIRE_SIGN_IN=$(bool_norm "$(pref_read "com.jamf.connect" "RequireSignIn")")
fi

NETWORK_CHECK=$(pref_buddy "com.jamf.connect" ":PasswordPolicies:NetworkCheck" || true)
if [ -z "${NETWORK_CHECK}" ]; then
    NETWORK_CHECK=$(pref_read "com.jamf.connect" "NetworkCheck")
fi

TEMP_USER_PROMOTION=$(bool_norm "$(pref_buddy "com.jamf.connect" ":TemporaryUserPermissions:TemporaryUserPromotion" || true)")
if [ -z "${TEMP_USER_PROMOTION}" ]; then
    TEMP_USER_PROMOTION=$(bool_norm "$(pref_read "com.jamf.connect" "TemporaryUserPromotion")")
fi

DENY_LOCAL=$(bool_norm "$(pref_read "com.jamf.connect.login" "DenyLocal")")
ENABLE_FDE=$(bool_norm "$(pref_read "com.jamf.connect.login" "EnableFDE")")
MIGRATE=$(bool_norm "$(pref_read "com.jamf.connect.login" "Migrate")")

# License summary (no secrets)
LICENSE_B64=""
LICENSE_B64=$(pref_read "com.jamf.connect" "LicenseFile")
if [ -z "${LICENSE_B64}" ]; then
    LICENSE_B64=$(pref_read "com.jamf.connect.login" "LicenseFile")
fi
if [ -n "${LICENSE_B64}" ]; then
    LICENSE_XML=$(printf '%s' "${LICENSE_B64}" | base64 -D 2>/dev/null || printf '%s' "${LICENSE_B64}" | base64 -d 2>/dev/null || true)
    if [ -n "${LICENSE_XML}" ]; then
        TMP_LIC=$(mktemp /tmp/jc_lic.XXXXXX 2>/dev/null || mktemp)
        printf '%s' "${LICENSE_XML}" > "${TMP_LIC}"
        LICENSE_EXPIRATION=$(/usr/libexec/PlistBuddy -c "Print :ExpirationDate" "${TMP_LIC}" 2>/dev/null || true)
        LICENSE_EDITION=$(/usr/libexec/PlistBuddy -c "Print :Edition" "${TMP_LIC}" 2>/dev/null || true)
        LICENSE_MAJOR_VERSION=$(/usr/libexec/PlistBuddy -c "Print :MajorVersion" "${TMP_LIC}" 2>/dev/null || true)
        LICENSE_SEATS=$(/usr/libexec/PlistBuddy -c "Print :NumberOfClients" "${TMP_LIC}" 2>/dev/null || true)
        rm -f "${TMP_LIC}"
    fi
fi

emit "idp_provider" "${IDP_PROVIDER}"
emit "auth_server" "${AUTH_SERVER}"
emit "require_sign_in" "${REQUIRE_SIGN_IN}"
emit "deny_local" "${DENY_LOCAL}"
emit "enable_fde" "${ENABLE_FDE}"
emit "migrate" "${MIGRATE}"
emit "network_check" "${NETWORK_CHECK}"
emit "temp_user_promotion" "${TEMP_USER_PROMOTION}"
emit "license_expiration" "${LICENSE_EXPIRATION}"
emit "license_edition" "${LICENSE_EDITION}"
emit "license_major_version" "${LICENSE_MAJOR_VERSION}"
emit "license_seats" "${LICENSE_SEATS}"

exit 0
