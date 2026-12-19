<?php

namespace App\Http\Controllers\Auth;

use App\Actions\RegisterUser;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Rules\ValidRecaptcha;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    /**
     * Display the registration view.
     */
    public function create(): View
    {
        return view('auth.register');
    }

    /**
     * Handle an incoming registration request.
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    public function store(Request $request, RegisterUser $registerUser): RedirectResponse
    {
        $request->validate([
            'name'                => ['required', 'string', 'max:255'],
            'email'               => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class],
            'phone'               => ['required', 'string', 'max:20'],
            'tax_id'              => ['required', 'string', 'max:18'],
            'password'            => ['required', 'confirmed', Rules\Password::defaults()],
            'g-recaptcha-response' => [config('services.recaptcha.site_key') ? 'required' : 'nullable', new ValidRecaptcha],
        ], [
            'g-recaptcha-response.required' => 'Verificação de segurança não concluída. Recarregue a página e tente novamente.',
        ]);

        $user = $registerUser->handle($request->only('name', 'email', 'phone', 'tax_id', 'password'));

        Auth::login($user);

        return redirect(route('verification.notice'));
    }
}
