<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminSettingController extends Controller
{
    public function edit(): View
    {
        return view('admin.configuraciones', [
            'setting' => Setting::current(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'whatsapp_number' => ['nullable', 'string', 'max:20'],
            'facebook_url' => ['nullable', 'url', 'max:255'],
            'instagram_url' => ['nullable', 'url', 'max:255'],
            'return_resale_validity_hours' => ['required', 'integer', 'min:1', 'max:720'],
            'scheduled_send_enabled' => ['sometimes', 'boolean'],
            'scheduled_send_time' => ['sometimes', 'required', 'date_format:H:i'],
        ]);

        Setting::current()->update($validated);

        return redirect()->route('admin.configuraciones')->with('success', 'Configuración guardada.');
    }
}
