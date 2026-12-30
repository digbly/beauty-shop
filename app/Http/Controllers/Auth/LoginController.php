<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\FrontendController;
use Digbly\Core\Auth\Enums\SocialProvider;
use Digbly\Core\Auth\Http\Requests\Web\LoginRequest;
use Digbly\Core\Auth\Traits\HasSafeRedirect;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LoginController extends FrontendController
{
    use HasSafeRedirect;

    /**
     * Show the storefront sign-in screen in the active locale.
     */
    public function show(Request $request): View
    {
        return $this->render('frontend.auth.login', [
            'title' => __('frontend.login'),
            'providers' => collect(SocialProvider::configured())
                ->map(fn (SocialProvider $provider): array => [
                    'value' => $provider->value,
                    'label' => $provider->label(),
                ])
                ->values()
                ->all(),
            'redirect' => $this->safeRedirect($request->query('redirect')),
        ]);
    }

    /**
     * Authenticate a customer and keep the redirect target internal.
     */
    public function store(LoginRequest $request): RedirectResponse
    {
        $credentials = $request->only('email', 'password');

        if (! Auth::guard('web')->attempt($credentials, $request->boolean('remember'))) {
            return back()
                ->withInput($request->only('email', 'redirect', 'remember'))
                ->withErrors(['email' => __('auth.failed')]);
        }

        $request->session()->regenerate();

        do_action('auth.login', Auth::guard('web')->user());

        return redirect()->intended($this->safeRedirect($request->input('redirect')) ?? admin_url());
    }
}
