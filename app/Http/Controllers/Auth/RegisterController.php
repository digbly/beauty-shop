<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\FrontendController;
use Digbly\Core\Auth\Http\Requests\RegisterRequest;
use Digbly\Core\Auth\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class RegisterController extends FrontendController
{
    /**
     * Show the storefront registration screen in the active locale.
     */
    public function show(): View
    {
        return $this->render('frontend.auth.register', [
            'title' => __('frontend.register'),
        ]);
    }

    /**
     * Register a customer and send them back to the localized storefront.
     */
    public function store(RegisterRequest $request): RedirectResponse
    {
        $data = apply_filters('auth.register.data', $request->safe()->all());

        /** @var User $user */
        $user = DB::transaction(function () use ($data): User {
            $user = new User;
            // Public sign-up must never grant super admin, whatever the rules add.
            $user->fill(Arr::except($data, 'is_super_admin'));
            $user->save();

            do_action('auth.registered', $user, $data);

            return $user;
        });

        event(new Registered($user));

        Auth::guard('web')->login($user);
        $request->session()->regenerate();

        return redirect()->intended(home_url());
    }
}
