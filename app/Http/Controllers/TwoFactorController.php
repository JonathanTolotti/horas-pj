<?php

namespace App\Http\Controllers;

use App\Services\TwoFactorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class TwoFactorController extends Controller
{
    public function __construct(
        protected TwoFactorService $twoFactor
    ) {}

    public function show(): View|RedirectResponse
    {
        if (!session('two_factor_pending')) {
            return redirect()->route('dashboard');
        }

        $lockedUntil = $this->twoFactor->lockedUntil(Auth::user());

        return view('auth.two-factor', compact('lockedUntil'));
    }

    public function verify(Request $request): RedirectResponse
    {
        $request->validate([
            'code' => ['required', 'string', 'size:6'],
        ], [
            'code.required' => 'Informe o código de verificação.',
            'code.size'     => 'O código deve ter 6 dígitos.',
        ]);

        $error = $this->twoFactor->verify(Auth::user(), $request->code);

        if ($error) {
            return back()->withErrors(['code' => $error]);
        }

        session()->forget('two_factor_pending');

        return redirect()->intended(route('dashboard'));
    }

    public function resend(): RedirectResponse
    {
        $error = $this->twoFactor->resend(Auth::user());

        if ($error) {
            return back()->withErrors(['code' => $error]);
        }

        return back()->with('status', 'Novo código enviado para o seu e-mail.');
    }
}
