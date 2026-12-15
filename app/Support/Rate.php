<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/**
 * The electricity rate (pesos per kWh) used for every cost estimate.
 * An administrator can change it; until then the value in config/electricity.php is used.
 */
class Rate
{
    private const KEY = 'electricity_rate';

    public static function perKwh(): float
    {
        $stored = DB::table('settings')->where('key', self::KEY)->value('value');

        return is_numeric($stored) ? (float) $stored : (float) config('electricity.rate');
    }

    public static function set(float $rate): void
    {
        DB::table('settings')->upsert(
            [['key' => self::KEY, 'value' => (string) $rate, 'created_at' => now(), 'updated_at' => now()]],
            ['key'],
            ['value', 'updated_at'],
        );
    }
}
