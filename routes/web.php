<?php

use Illuminate\Support\Facades\Route;

// La SPA de React maneja todas las rutas (tienda pública y /admin)
Route::view('/{any?}', 'app')->where('any', '^(?!api|storage).*$');
