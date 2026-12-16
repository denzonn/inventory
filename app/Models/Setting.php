<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

/**
 * Pengaturan umum key/value (halaman Pengaturan Umum). Baca lewat helper setting('key'):
 * nilai tersimpan di-cache selamanya dan di-reset saat disimpan; tanpa baris = default di bawah.
 */
class Setting extends Model
{
    protected $primaryKey = 'key';

    protected $keyType = 'string';

    public $incrementing = false;

    protected $fillable = ['key', 'value'];

    private const CACHE_KEY = 'settings';

    /** Default; expiry_alert_days & tax_rate tetap jatuh ke config/inventory.php (env). */
    public static function defaults(): array
    {
        return [
            'company_name' => config('app.name'),
            'company_address' => null,
            'company_npwp' => null,
            'company_logo' => null, // path di disk public
            'document_reset' => 'monthly', // monthly | yearly
            'issue_method' => 'fefo', // fefo | fifo
            'expiry_alert_days' => (int) config('inventory.expiry_alert_days', 30),
            'default_allow_negative_stock' => false,
            'tax_rate' => (string) config('inventory.tax_rate', '11'),
            'notify_approval_email' => true,
        ];
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        $stored = Cache::rememberForever(self::CACHE_KEY, fn () => static::pluck('value', 'key')->all());

        return array_key_exists($key, $stored) ? $stored[$key] : ($default ?? static::defaults()[$key] ?? null);
    }

    public static function put(array $values): void
    {
        foreach ($values as $key => $value) {
            static::updateOrCreate(['key' => $key], ['value' => is_bool($value) ? (int) $value : $value]);
        }
        Cache::forget(self::CACHE_KEY);
    }
}
