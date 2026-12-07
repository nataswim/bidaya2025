<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\View\View;

class PasswordResetLinkController extends Controller
{
    /**
     * Display the password reset link request view.
     */
    public function create(): View
    {
        return view('auth.forgot-password');
    }

    /**
     * Handle an incoming password reset link request.
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'email' => ['required', 'email'],
        ]);

        // We will send the password reset link to this user. Once we have attempted
        // to send the link, we will examine the response then see the message we
        // need to show to the user. Finally, we'll send out a proper response.
        $status = Password::sendResetLink(
            $request->only('email')
        );

        // Messages en français (le site est en APP_LOCALE=en)
        return $status == Password::RESET_LINK_SENT
                    ? back()->with('status', 'Un lien de réinitialisation vient de vous être envoyé par e-mail.')
                    : back()->withInput($request->only('email'))
                        ->withErrors(['email' => match ($status) {
                            Password::INVALID_USER => 'Aucun compte ne correspond à cette adresse e-mail.',
                            Password::RESET_THROTTLED => 'Un lien vient déjà d\'être envoyé. Veuillez patienter avant de réessayer.',
                            default => 'Impossible d\'envoyer le lien pour le moment. Veuillez réessayer.',
                        }]);
    }
}
