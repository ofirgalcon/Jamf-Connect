<div id="jamf_connect-tab"></div>

<div id="lister" style="font-size: large; float: right;">
    <a href="/show/listing/jamf_connect/jamf_connect" title="List">
        <i class="btn btn-default tab-btn fa fa-list-alt"></i>
    </a>
</div>
<div id="report_btn" style="font-size: large; float: right;">
    <a href="/show/report/jamf_connect/jamf_connect" title="Report">
    <i class="btn btn-default tab-btn fa fa-bar-chart-o"></i>
    </a>
</div>
<h2><i class="fa fa-link"></i> <span data-i18n="jamf_connect.title"></span></h2>

<table id="jamf_connect-tab-table" style="max-width:520px;"><tbody></tbody></table>


<script>
$(document).on('appReady', function(){
    $.getJSON(appUrl + '/module/jamf_connect/get_data/' + serialNumber, function(data){
        var table = $('#jamf_connect-tab-table');
        // 1 = green Yes / 0 = red No (positive / status attributes)
        var boolKeys = {
            password_current: 1,
            first_run_done: 1,
            offline_mfa_setup_success: 1,
            login_window_enabled: 1,
            state_present: 1,
            require_sign_in: 1,
            enable_fde: 1,
            migrate: 1,
            temp_user_promotion: 1
        };
        // 1 = warning Yes / 0 = green No (negative attributes)
        var boolKeysBad = {
            version_mismatch: 1
        };
        // Deny Local on/off is not inherently good/bad — grey Yes/No
        var boolKeysNeutral = {
            deny_local: 1
        };
        // Unix epoch seconds — tip-style display (fromNow + absolute title)
        var unixKeys = {
            password_last_changed: 1,
            last_analytics_checkin: 1,
            last_sign_in: 1,
            last_license_check: 1,
            expiration_warning_last: 1,
            last_certificate_expiration: 1,
            last_totp_notification: 1,
            license_expiration: 1,
            user_password_set: 1,
            computed_password_expire_date: 1,
            ad_expiration: 1
        };
        var accountAppLabels = {
            self_service_plus: 'jamf_connect.account_app.self_service_plus',
            jamf_connect: 'jamf_connect.account_app.jamf_connect',
            none: 'jamf_connect.account_app.none'
        };
        // Prefer a readable order; unknown keys appended after
        var preferred = [
            'account_app', 'version', 'ssplus_version', 'login_plugin_version', 'daemon_version',
            'login_window_enabled', 'version_mismatch', 'console_user', 'state_present',
            'display_name', 'login', 'user_login_name', 'user_email', 'user_upn',
            'first_name', 'last_name', 'user_full_name', 'password_current', 'password_last_changed',
            'last_sign_in', 'first_run_done', 'idp_provider', 'auth_server',
            'require_sign_in', 'deny_local', 'enable_fde', 'migrate', 'network_check',
            'temp_user_promotion', 'license_edition', 'license_expiration', 'license_seats',
            'license_major_version', 'jamf_connect_id'
        ];
        var seen = {};
        var keys = [];
        preferred.forEach(function(k){
            if (Object.prototype.hasOwnProperty.call(data, k)) {
                keys.push(k);
                seen[k] = 1;
            }
        });
        $.each(data, function(key){
            if (!seen[key] && key !== 'id' && key !== 'serial_number') {
                keys.push(key);
            }
        });
        keys.forEach(function(key){
            var val = data[key];
            if (val === null || val === undefined || val === '') {
                return;
            }
            var th = $('<th>').text(i18n.t('jamf_connect.column.' + key));
            var td;
            if (boolKeys[key] || boolKeysBad[key] || boolKeysNeutral[key]) {
                if (val == 1 || val == 0) {
                    var cls = 'default';
                    if (boolKeysBad[key]) {
                        cls = (val == 1) ? 'warning' : 'success';
                    } else if (boolKeys[key]) {
                        cls = (val == 1) ? 'success' : 'danger';
                    }
                    td = $('<td>').html('<span class="label label-'+cls+'">'+i18n.t(val == 1 ? 'yes' : 'no')+'</span>');
                } else {
                    td = $('<td>').html('<span class="label label-default">'+i18n.t('jamf_connect.widget.unknown')+'</span>');
                }
            } else if (key === 'account_app' && accountAppLabels[val]) {
                td = $('<td>').text(i18n.t(accountAppLabels[val]));
            } else if (unixKeys[key] && parseInt(val, 10) > 0) {
                var d = new Date(parseInt(val, 10) * 1000);
                td = $('<td>').html($('<span>').attr('title', d.toISOString()).text(moment(d).fromNow()));
            } else {
                td = $('<td>').text(val);
            }
            table.append($('<tr>').append(th, td));
        });
    });
});
</script>
