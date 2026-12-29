<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Mail\Message;
use Illuminate\Support\Facades\Mail;
use Throwable;

class ContactController extends FrontendController
{
    /**
     * Email a footer contact message to the store address set in the customizer.
     */
    public function store(Request $request): RedirectResponse
    {
        abort_if((string) theme_setting('contact_form') === '0', 404);

        $data = $request->validateWithBag('contact', [
            'contact_name' => ['required', 'string', 'max:100'],
            'contact_email' => ['required', 'email', 'max:180'],
            'contact_message' => ['required', 'string', 'max:2000'],
            'website' => ['nullable', 'max:0'],
        ], [], [
            'contact_name' => __('frontend.name'),
            'contact_email' => __('frontend.email'),
            'contact_message' => __('frontend.message'),
        ]);

        try {
            Mail::raw(
                $data['contact_message']."\n\n".$data['contact_name'].' <'.$data['contact_email'].'>',
                fn (Message $message) => $message
                    ->to((string) theme_setting('email'))
                    ->replyTo($data['contact_email'], $data['contact_name'])
                    ->subject(__('frontend.contact_subject', ['name' => $data['contact_name']])),
            );
        } catch (Throwable $exception) {
            report($exception);

            return back()->withInput()->with('error', __('frontend.contact_failed'));
        }

        return back()->with('success', __('frontend.contact_sent'));
    }
}
