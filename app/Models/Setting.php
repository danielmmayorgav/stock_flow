<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Setting extends Model
{
    protected $fillable = ['key', 'value'];

    public const DEFAULTS = [
        'business_name'    => 'Mi Emprendimiento',
        'whatsapp_number'  => '573000000000',
        'business_address' => 'Calle 1 # 2-3',
        'business_hours'   => 'Lunes a sábado 9:00 a.m. - 6:00 p.m.',
        'currency'         => 'COP',
        'delivery_note'    => 'El valor del domicilio se confirma por WhatsApp.',
    ];

    public static function allValues(): array
    {
        return Cache::rememberForever('settings', function () {
            $stored = static::query()->pluck('value', 'key')->toArray();
            return array_merge(self::DEFAULTS, $stored);
        });
    }

    public static function value(string $key, $default = null)
    {
        return static::allValues()[$key] ?? $default;
    }

    public static function setMany(array $values): void
    {
        foreach ($values as $key => $value) {
            if (array_key_exists($key, self::DEFAULTS)) {
                static::updateOrCreate(['key' => $key], ['value' => $value]);
            }
        }
        Cache::forget('settings');
    }
}
