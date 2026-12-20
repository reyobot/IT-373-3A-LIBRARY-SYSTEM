<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function register(Request $request)
    {

        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|min:8|confirmed',
        ]);

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'role' => 'member',
        ]);

        Auth::login($user);

        return redirect()->route('books.index');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        if (Auth::attempt($credentials + ['is_active' => true])) {
            $request->session()->regenerate();
            $user = Auth::user();
            $user->forceFill(['last_active_at' => now()])->save();

            if ($user->must_change_password) {
                return redirect()->route('password.change');
            }

            return redirect()->route($user->isAdmin() ? 'admin.dashboard' : ($user->isLibrarian() ? 'librarian.dashboard' : 'books.index'));
        }

        return back()
            ->withErrors(['email' => 'Those details do not match our records.'])
            ->onlyInput('email');
    }

    public function showLogin()
    {
        return view('auth.login');
    }

    public function showRegister()
    {
        return view('auth.register');
    }

    public function showChangePassword(Request $request): View|RedirectResponse
    {
        if (! $request->user()->must_change_password) {
            $user = $request->user();

            return redirect()->route($user->isAdmin() ? 'admin.dashboard' : ($user->isLibrarian() ? 'librarian.dashboard' : 'books.index'));
        }

        return view('auth.change-password');
    }

    public function changePassword(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'new_password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user = $request->user();
        $user->update([
            'password' => Hash::make($data['new_password']),
            'must_change_password' => false,
            'last_active_at' => now(),
        ]);

        return redirect()->route($user->isAdmin() ? 'admin.dashboard' : ($user->isLibrarian() ? 'librarian.dashboard' : 'books.index'))
            ->with('success', 'Your password has been updated.');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
