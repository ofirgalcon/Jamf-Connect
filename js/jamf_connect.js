var formatJCYesNoNice = function(col, row){
    var cell = $('td:eq('+col+')', row),
        value = cell.text()
    value = String(value).trim()
    if (value === '' || value === 'null' || value === 'undefined') {
        cell.html(mr.label(i18n.t('jamf_connect.widget.unknown'), 'default'))
        return
    }
    var numValue = parseInt(value, 10)
    if (isNaN(numValue)) {
        cell.html(mr.label(i18n.t('jamf_connect.widget.unknown'), 'default'))
        return
    }
    // 1 = good (green), 0 = bad (red)
    value = numValue === 1 ? mr.label(i18n.t('yes'), 'success') : mr.label(i18n.t('no'), 'danger')
    cell.html(value)
}

// Inverted: 1 = bad (warning), 0 = good (green) — e.g. version_mismatch
var formatJCYesNoBadNice = function(col, row){
    var cell = $('td:eq('+col+')', row),
        value = cell.text()
    value = String(value).trim()
    if (value === '' || value === 'null' || value === 'undefined') {
        cell.html(mr.label(i18n.t('jamf_connect.widget.unknown'), 'default'))
        return
    }
    var numValue = parseInt(value, 10)
    if (isNaN(numValue)) {
        cell.html(mr.label(i18n.t('jamf_connect.widget.unknown'), 'default'))
        return
    }
    value = numValue === 1 ? mr.label(i18n.t('yes'), 'warning') : mr.label(i18n.t('no'), 'success')
    cell.html(value)
}

var formatJCAccountAppNice = function(col, row){
    var cell = $('td:eq('+col+')', row),
        value = String(cell.text()).trim()
    var keyMap = {
        self_service_plus: 'jamf_connect.account_app.self_service_plus',
        jamf_connect: 'jamf_connect.account_app.jamf_connect',
        none: 'jamf_connect.account_app.none'
    }
    if (keyMap[value]) {
        cell.text(i18n.t(keyMap[value]))
    }
}

var password_current = function(colNumber, d){
    if(d.search.value.match(/^password_not_current$/))
    {
        d.columns[colNumber].search.value = '= 0';
        d.search.value = '';
    }
    if(d.search.value.match(/^password_current$/))
    {
        d.columns[colNumber].search.value = '= 1';
        d.search.value = '';
    }
    if(d.search.value.match(/^password_unknown$/))
    {
        d.columns[colNumber].search.value = 'IS NULL';
        d.search.value = '';
    }
}

var login_window_enabled = function(colNumber, d){
    if(d.search.value.match(/^login_window_disabled$/))
    {
        d.columns[colNumber].search.value = '= 0';
        d.search.value = '';
    }
    if(d.search.value.match(/^login_window_enabled$/))
    {
        d.columns[colNumber].search.value = '= 1';
        d.search.value = '';
    }
    if(d.search.value.match(/^login_window_unknown$/))
    {
        d.columns[colNumber].search.value = 'IS NULL';
        d.search.value = '';
    }
}

var version_mismatch = function(colNumber, d){
    if(d.search.value.match(/^version_mismatch$/))
    {
        d.columns[colNumber].search.value = '= 1';
        d.search.value = '';
    }
    if(d.search.value.match(/^version_match$/))
    {
        d.columns[colNumber].search.value = '= 0';
        d.search.value = '';
    }
    if(d.search.value.match(/^version_mismatch_unknown$/))
    {
        d.columns[colNumber].search.value = 'IS NULL';
        d.search.value = '';
    }
}
