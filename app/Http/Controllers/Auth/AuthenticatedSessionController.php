<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\LoginHistoryRecorder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    public function create(): View
    {
        return view('auth.login');
    }

    public function store(Request $request, LoginHistoryRecorder $loginHistoryRecorder): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt([...$credentials, 'is_active' => true], $request->boolean('remember'))) {
            $user = User::query()->where('email', $credentials['email'])->first();
            $loginHistoryRecorder->record($request, 'failed_login', $credentials['email'], $user);

            return back()
                ->withErrors(['email' => 'Those credentials do not match our records.'])
                ->onlyInput('email');
        }

        $request->session()->regenerate();
        $user = $request->user();
        $loginHistoryRecorder->record($request, 'login', $user->email, $user);

        return redirect()->intended(route('dashboard'));
    }

    public function destroy(Request $request, LoginHistoryRecorder $loginHistoryRecorder): RedirectResponse
    {
        $user = $request->user();
        $loginHistoryRecorder->record($request, 'logout', $user->email, $user);

        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }
}
