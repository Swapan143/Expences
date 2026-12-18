<?php

namespace App\Http\Controllers\Admin\Auth;

use App\Enums\UserStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Auth\ForgotPasswordRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Password;
use Illuminate\View\View;

class ForgotPasswordController extends Controller
{
    /**
     * Show the form to request a password reset link.
     */
    public function create(): View
    {
        return view('admin.auth.forgot-password');
    }

    /**
     * Email a reset link when the account is active.
     */
    public function store(ForgotPasswordRequest $request): RedirectResponse
    {
        $email = $request->string('email')->toString();
        $user = User::query()
            ->where('email', $email)
            ->where('status', UserStatus::Active)
            ->first();

        if ($user instanceof User) {
            Password::sendResetLink(['email' => $email]);
        }

        return back()->with(
            'status',
            'If that email is on an active account, we sent a reset link.',
        );
    }
}
