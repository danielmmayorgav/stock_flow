<?php

namespace App\Providers;

use App\Contracts\ImageStorage;
use App\Contracts\OrderChannel;
use App\Services\Orders\WhatsAppOrderChannel;
use App\Services\Storage\PublicDiskImageStorage;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /** Interfaces → implementación concreta. Cambiar de proveedor es cambiar una línea aquí. */
    public function register()
    {
        $this->app->singleton(ImageStorage::class, fn () => new PublicDiskImageStorage(Storage::disk('public')));
        $this->app->bind(OrderChannel::class, WhatsAppOrderChannel::class);
    }

    public function boot()
    {
        //
    }
}
