<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;

/**
 * Idempotente: se puede ejecutar en cada despliegue sin pisar datos existentes.
 */
class DatabaseSeeder extends Seeder
{
    public function run()
    {
        User::firstOrCreate(
            ['email' => config('app.admin.email')],
            ['name' => 'Administrador', 'password' => Hash::make(config('app.admin.password'))]
        );

        // Solo crea las claves que falten; no sobrescribe lo configurado por el usuario
        foreach (Setting::DEFAULTS as $key => $value) {
            Setting::firstOrCreate(['key' => $key], ['value' => $value]);
        }
        Cache::forget('settings');

        if (Category::count() === 0) {
            foreach (['General', 'Bebidas', 'Alimentos', 'Accesorios'] as $name) {
                Category::create(['name' => $name]);
            }
        }
    }
}
