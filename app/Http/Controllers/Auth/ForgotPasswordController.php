<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\FrontendController;
use Digbly\Core\Auth\Http\Requests\ForgotPasswordRequest;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Password;

class ForgotPasswordController extends FrontendController
{
    /**
     * Show the storefront password reset request screen in the active locale.
     */
    public function show(): View
    {
        return $this->render('frontend.auth.forgot-password', [
            'title' => __('admin_auth.forgotPassword.title'),
        ]);
    }

    /**
     * Email a reset link to the given address.
     */
    public function store(ForgotPasswordRequest $request): RedirectResponse
    {
        $status = Password::sendResetLink($request->only('email'));

        if ($status !== Password::RESET_LINK_SENT) {
            return back()->withInput()->withErrors(['email' => __($status)]);
        }

        return back()->with('success', __($status));
    }
}
