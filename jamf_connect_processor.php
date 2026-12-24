<?php

use munkireport\processors\Processor;

class Jamf_connect_processor extends Processor
{
    private $booleanFields = [
        'password_current',
        'first_run_done',
        'offline_mfa_setup_success',
        'login_window_enabled',
        'version_mismatch',
        'state_present',
        'require_sign_in',
        'deny_local',
        'enable_fde',
        'migrate',
        'temp_user_promotion',
    ];

    private $integerFields = [
        'password_expiration_remaining_days',
        'unsent_offline_mfa_events',
        'network_check',
        'license_major_version',
        'license_seats',
        'password_length',
    ];

    /** Unix epoch seconds (UTC); unparseable → null. Tip-style date storage. */
    private $unixFields = [
        'password_last_changed',
        'last_analytics_checkin',
        'last_sign_in',
        'last_license_check',
        'expiration_warning_last',
        'last_certificate_expiration',
        'last_totp_notification',
        'license_expiration',
        'user_password_set',
        'computed_password_expire_date',
        'ad_expiration',
    ];

    public function run($data)
    {
        // Same shape as superman_processor
        $modelData = ['serial_number' => $this->serial_number];
        $installed = null;
        $sep = ' = ';

        foreach (explode(PHP_EOL, (string) $data) as $line) {
            if ($line === '' || $line === false) {
                continue;
            }
            $parts = explode($sep, $line, 2);
            if (count($parts) < 2) {
                continue;
            }
            $key = $parts[0];
            $val = $parts[1];

            if ($key === 'installed') {
                $installed = (string) $val;
                continue;
            }
            if ($key === 'script_version' || $key === 'serial_number') {
                continue;
            }

            if ($val === '' || $val === null) {
                $modelData[$key] = null;
                continue;
            }

            if (in_array($key, $this->booleanFields, true)) {
                $lower = strtolower((string) $val);
                if ($lower === 'true' || $val === '1') {
                    $modelData[$key] = 1;
                } elseif ($lower === 'false' || $val === '0') {
                    $modelData[$key] = 0;
                } else {
                    $modelData[$key] = null;
                }
                continue;
            }

            if (in_array($key, $this->integerFields, true)) {
                $modelData[$key] = is_numeric($val) ? (int) $val : null;
                continue;
            }

            if (in_array($key, $this->unixFields, true)) {
                $modelData[$key] = $this->toUnix($val);
                continue;
            }

            $max = ($key === 'user_groups') ? 2000 : 255;
            $s = (string) $val;
            $modelData[$key] = strlen($s) > $max ? substr($s, 0, $max) : $s;
        }

        if ($installed === '0') {
            Jamf_connect_model::where('serial_number', $this->serial_number)->delete();
            return $this;
        }

        // Empty upload — keep prior row
        if (count($modelData) === 1) {
            return $this;
        }

        // Null any fillable column not in this submission (superman pattern)
        foreach ((new Jamf_connect_model)->getFillable() as $col) {
            if ($col === 'serial_number') {
                continue;
            }
            if (! array_key_exists($col, $modelData)) {
                $modelData[$col] = null;
            }
        }

        Jamf_connect_model::updateOrCreate(
            ['serial_number' => $this->serial_number],
            $modelData
        );

        return $this;
    }

    /**
     * @param mixed $value
     * @return int|null Unix epoch seconds
     */
    private function toUnix($value)
    {
        if ($value === null || $value === '') {
            return null;
        }
        if (is_numeric($value)) {
            $n = (int) $value;
            if ($n > 1000000000 && $n < 4102444800) {
                return $n;
            }
        }
        try {
            $dt = new \DateTimeImmutable(trim((string) $value));
            return (int) $dt->setTimezone(new \DateTimeZone('UTC'))->format('U');
        } catch (\Throwable $e) {
            return null;
        }
    }
}

