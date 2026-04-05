<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;

class SettingController extends Controller
{
    public function index()
    {
        $settings = Setting::all()->groupBy('group');
        return view('settings.index', compact('settings'));
    }

    public function update(Request $request)
    {
        $data = $request->except(['_token', '_method']);

        foreach ($data as $key => $value) {
            $setting = Setting::where('key', $key)->first();
            if ($setting) {
                $setting->update(['value' => $value]);
            }
        }

        // Handle boolean unchecked checkboxes (if any, though we use hidden inputs usually or check existence)
        // In this implementation, we assume all settings are sent. 
        // For checkboxes, standard HTML behavior means unchecked = not sent.
        // We might need to handle boolean types specifically if they are missing from request.
        $booleanSettings = Setting::where('type', 'boolean')->get();
        foreach ($booleanSettings as $setting) {
            if (!array_key_exists($setting->key, $data)) {
                $setting->update(['value' => '0']);
            }
        }

        // Clear settings cache
        Cache::forget('app_settings');

        return back()->with('success', 'Settings updated successfully.');
    }

    public function clearCache()
    {
        Artisan::call('optimize:clear');
        return back()->with('success', 'Application cache cleared!');
    }
}
