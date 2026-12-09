<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class AccountController extends Controller
{
    public function loginForm()
    {
        return view('auth.form', ['register' => false]);
    }

    public function registerForm()
    {
        abort_unless(config('studio.registration'), 404);

        return view('auth.form', ['register' => true]);
    }

    public function login(Request $request)
    {
        $credentials = $request->validate(['email' => 'required|email|max:254', 'password' => 'required|string|max:128']);
        if (! Auth::attempt($credentials)) {
            throw ValidationException::withMessages(['email' => 'Check your email and password.']);
        }

        $request->session()->regenerate();

        return redirect()->intended(route('studio.index'));
    }

    public function register(Request $request)
    {
        abort_unless(config('studio.registration'), 404);
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'email' => 'required|email|max:254|unique:users',
            'password' => ['required', 'string', 'min:10', 'confirmed', function ($attribute, $value, $fail) {
                if (strlen($value) > 72 || str_contains($value, "\0")) {
                    $fail('Use a password of at most 72 bytes with no null characters.');
                }
            }],
        ]);
        Auth::login(User::create($data));
        $request->session()->regenerate();

        return to_route('studio.index');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return to_route('login');
    }
}
