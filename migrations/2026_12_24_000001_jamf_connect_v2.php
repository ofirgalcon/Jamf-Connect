<?php

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Capsule\Manager as Capsule;

/**
 * Upgrade from published v1 schema to v2:
 * - Add modernize columns / indexes (idempotent)
 * - Store date fields as unix epoch BIGINT (MunkiReport convention)
 *
 * Safe for existing installs that still have VARCHAR/TIMESTAMP/DATETIME dates.
 * New date columns are created as BIGINT directly.
 */
class JamfConnectV2 extends Migration
{
    private $tableName = 'jamf_connect';

    /** @var array<string,string> column => type */
    private $newColumns = [
        'account_app' => 'string',
        'ssplus_version' => 'string',
        'login_plugin_version' => 'string',
        'daemon_version' => 'string',
        'login_window_enabled' => 'boolean',
        'version_mismatch' => 'boolean',
        'console_user' => 'string',
        'state_present' => 'boolean',
        'idp_provider' => 'string',
        'auth_server' => 'string',
        'require_sign_in' => 'boolean',
        'deny_local' => 'boolean',
        'enable_fde' => 'boolean',
        'migrate' => 'boolean',
        'network_check' => 'integer',
        'temp_user_promotion' => 'boolean',
        'license_expiration' => 'bigint',
        'license_edition' => 'string',
        'license_major_version' => 'integer',
        'license_seats' => 'integer',
        'user_email' => 'string',
        'user_upn' => 'string',
        'user_short_name' => 'string',
        'user_full_name' => 'string',
        'user_groups' => 'text',
        'user_password_set' => 'bigint',
        'user_cn' => 'string',
        'user_principal' => 'string',
        'user_home_directory' => 'string',
        'custom_short_name' => 'string',
        'computed_password_expire_date' => 'bigint',
        'ad_expiration' => 'bigint',
        'password_length' => 'integer',
    ];

    private $indexes = [
        'account_app',
        'login_plugin_version',
        'login_window_enabled',
        'version_mismatch',
        'idp_provider',
        'state_present',
        'user_email',
        'user_upn',
    ];

    /** Existing + new date columns that should end as unix BIGINT */
    private $unixColumns = [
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

    public function up()
    {
        $capsule = new Capsule();
        if (! $capsule::schema()->hasTable($this->tableName)) {
            return;
        }

        foreach ($this->newColumns as $name => $type) {
            if ($capsule::schema()->hasColumn($this->tableName, $name)) {
                continue;
            }
            $capsule::schema()->table($this->tableName, function (Blueprint $table) use ($name, $type) {
                if ($type === 'boolean') {
                    $table->boolean($name)->nullable();
                } elseif ($type === 'integer') {
                    $table->integer($name)->nullable();
                } elseif ($type === 'bigint') {
                    $table->bigInteger($name)->nullable();
                } elseif ($type === 'text') {
                    $table->text($name)->nullable();
                } else {
                    $table->string($name)->nullable();
                }
            });
        }

        foreach ($this->indexes as $index) {
            if (! $capsule::schema()->hasColumn($this->tableName, $index)) {
                continue;
            }
            try {
                $capsule::schema()->table($this->tableName, function (Blueprint $table) use ($index) {
                    $table->index($index);
                });
            } catch (\Throwable $e) {
                // Index already exists / unsupported
            }
        }

        foreach ($this->unixColumns as $column) {
            $this->convertColumnToUnix($capsule, $column);
        }
    }

    public function down()
    {
        $capsule = new Capsule();
        if (! $capsule::schema()->hasTable($this->tableName)) {
            return;
        }

        foreach ($this->indexes as $index) {
            try {
                $capsule::schema()->table($this->tableName, function (Blueprint $table) use ($index) {
                    $table->dropIndex([$index]);
                });
            } catch (\Throwable $e) {
                // SQLite / already-dropped index
            }
        }

        foreach (array_keys($this->newColumns) as $column) {
            if (! $capsule::schema()->hasColumn($this->tableName, $column)) {
                continue;
            }
            try {
                $capsule::schema()->table($this->tableName, function (Blueprint $table) use ($column) {
                    $table->dropColumn($column);
                });
            } catch (\Throwable $e) {
                // Already removed / unsupported
            }
        }

        // Best-effort: restore pre-v2 date columns to string (not TIMESTAMP)
        foreach ([
            'password_last_changed',
            'last_analytics_checkin',
            'last_sign_in',
            'last_license_check',
            'expiration_warning_last',
            'last_certificate_expiration',
            'last_totp_notification',
        ] as $column) {
            if (! $capsule::schema()->hasColumn($this->tableName, $column)) {
                continue;
            }
            try {
                $capsule::schema()->table($this->tableName, function (Blueprint $table) use ($column) {
                    $table->string($column)->nullable()->change();
                });
            } catch (\Throwable $e) {
                // Best-effort
            }
        }
    }

    /**
     * @param Capsule $capsule
     * @param string $column
     */
    private function convertColumnToUnix($capsule, $column)
    {
        if (! $capsule::schema()->hasColumn($this->tableName, $column)) {
            return;
        }

        $type = null;
        try {
            $type = $capsule::schema()->getColumnType($this->tableName, $column);
        } catch (\Throwable $e) {
            $type = null;
        }

        // Already unix-style integer storage
        if (in_array($type, ['bigint', 'integer', 'int'], true)) {
            return;
        }

        $rows = $capsule::table($this->tableName)
            ->select('id', $column)
            ->whereNotNull($column)
            ->get();

        $parsed = [];
        foreach ($rows as $row) {
            if ($row->{$column} === '') {
                $parsed[(int) $row->id] = null;
                continue;
            }
            $parsed[(int) $row->id] = $this->toUnix($row->{$column});
        }

        // Clear values so the type change cannot reject string/datetime leftovers
        try {
            $capsule::table($this->tableName)->update([$column => null]);
        } catch (\Throwable $e) {
            // Ignore
        }

        try {
            $capsule::schema()->table($this->tableName, function (Blueprint $table) use ($column) {
                $table->bigInteger($column)->nullable()->change();
            });
        } catch (\Throwable $e) {
            // SQLite / driver without doctrine change support
        }

        foreach ($parsed as $id => $unix) {
            if ($unix === null) {
                continue;
            }
            $capsule::table($this->tableName)
                ->where('id', $id)
                ->update([$column => $unix]);
        }
    }

    /**
     * @param mixed $value
     * @return int|null
     */
    private function toUnix($value)
    {
        if ($value === null || $value === '') {
            return null;
        }
        if (is_numeric($value)) {
            $n = (int) $value;
            // Already unix (not a datetime year)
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
