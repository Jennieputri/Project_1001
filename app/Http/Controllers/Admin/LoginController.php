<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Middleware\EnforceSessionIntegrity;
use App\Http\Requests\LoginRequest;
use App\Services\LoginThrottle;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function __construct(private LoginThrottle $throttle) {}

    public function create(): View
    {
        return view('admin.login');
    }

    public function store(LoginRequest $request): RedirectResponse
    {
        $username = $request->string('username')->trim()->toString();
        $lockedSeconds = $this->throttle->secondsUntilUnlocked($username, $request->ip());

        if ($lockedSeconds > 0)
        {
            $minutes = (int) ceil($lockedSeconds / 60);

            throw ValidationException::withMessages([
                'username' => "Terlalu banyak percobaan. Coba lagi dalam {$minutes} menit.",
            ]);
        }

        $credentials = [
            'username' => $username,
            'password' => $request->string('password')->toString(),
            'role' => 'admin',
        ];

        if (! Auth::attempt($credentials))
        {
            $this->throttle->recordFailure($username, $request->ip());

            throw ValidationException::withMessages([
                'username' => 'Username atau password tidak cocok.',
            ]);
        }

        $this->throttle->clear($username, $request->ip());
        $request->session()->regenerate();
        EnforceSessionIntegrity::stamp($request);

        return redirect()->intended(route('admin.dashboard'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login');
    }
}
