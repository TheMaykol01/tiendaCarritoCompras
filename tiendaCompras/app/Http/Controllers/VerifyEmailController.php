<?php

namespace App\Http\Controllers;

use Illuminate\Auth\Events\Verified;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\RedirectResponse;

class VerifyEmailController extends Controller
{
    /**
     * Mark the authenticated user's email address as verified.
     */
    public function __invoke(EmailVerificationRequest $peticion): RedirectResponse
    {
        if ($peticion->user()->hasVerifiedEmail()) {
            return redirect()->intended(route('home').'?verified=1');
        }

        if ($peticion->user()->markEmailAsVerified()) {
            /** @var MustVerifyEmail $usuario */
            $usuario = $peticion->user();

            event(new Verified($usuario));
        }

        return redirect()->intended(route('home').'?verified=1');
    }
}
