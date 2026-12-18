<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ProfileRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class ProfileController extends Controller
{
    /**
     * Show the signed-in user's profile form.
     */
    public function edit(): View
    {
        return view('admin.profile.edit', [
            'user' => request()->user(),
        ]);
    }

    /**
     * Update the signed-in user's name, email, and optional password.
     */
    public function update(ProfileRequest $request): RedirectResponse
    {
        $user = $request->user();
        $user->fill($request->safe()->only(['name', 'email']));

        if ($request->filled('password')) {
            $user->password = $request->string('password')->toString();
        }

        $user->save();

        if ($request->filled('password')) {
            Auth::logoutOtherDevices($request->string('password')->toString());
        }

        return redirect()
            ->route('admin.profile.edit')
            ->with('status', 'Profile saved.');
    }
}
