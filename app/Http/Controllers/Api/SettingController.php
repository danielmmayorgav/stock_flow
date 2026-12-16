<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\SettingsRequest;
use App\Models\Setting;

class SettingController extends Controller
{
    public function show()
    {
        return Setting::allValues();
    }

    public function update(SettingsRequest $request)
    {
        Setting::setMany($request->validated());

        return Setting::allValues();
    }
}
