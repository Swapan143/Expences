<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SettingRequest;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class SettingController extends Controller
{
    /**
     * Show the application settings form.
     */
    public function edit(): View
    {
        Gate::authorize('viewAny', Setting::class);

        return view('admin.settings.edit', [
            'settings' => [
                'app_name' => Setting::getValue('app_name', (string) config('app.name')) ?? '',
                'currency_symbol' => Setting::getValue('currency_symbol', '₹') ?? '₹',
                'currency_code' => Setting::getValue('currency_code', 'INR') ?? 'INR',
            ],
        ]);
    }

    /**
     * Save the application name and currency.
     */
    public function update(SettingRequest $request): RedirectResponse
    {
        $userId = $request->user()?->id;

        foreach ($request->safe()->only(['app_name', 'currency_symbol', 'currency_code']) as $key => $value) {
            Setting::put($key, $value, $userId);
        }

        return redirect()
            ->route('admin.settings.index')
            ->with('status', 'Settings saved.');
    }
}
