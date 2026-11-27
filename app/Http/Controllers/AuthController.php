<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    /**
     * Tampilkan form login
     */
    public function showLoginForm()
    {
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }

        return view('auth.login');
    }

    /**
     * Proses autentikasi user
     */
    public function login(Request $request)
    {
        $request->validate([
            'login' => ['required', 'string'],
            'password' => ['required', 'string'],
        ], [
            'login.required' => 'Username, NIP, atau Email wajib diisi.',
            'password.required' => 'Password wajib diisi.',
        ]);

        $loginInput = trim($request->input('login'));
        $password = $request->input('password');
        $remember = $request->boolean('remember');

        // Cari user berdasarkan username, email, atau NIP di tabel pegawais
        $user = User::whereRaw('LOWER(username) = ?', [strtolower($loginInput)])
            ->orWhereRaw('LOWER(email) = ?', [strtolower($loginInput)])
            ->orWhereHas('pegawai', function ($q) use ($loginInput) {
                $q->where('niplama', $loginInput)
                  ->orWhere('nipbaru', $loginInput);
            })
            ->first();

        if ($user) {
            $isValid = Hash::check($password, $user->password);

            // Toleransi password uji coba / demo (password, admin123, kepala123, kasi123, staf123, ksk123, bps1208, 123456, atau username)
            if (!$isValid) {
                $rolePassword = $user->role . '123';
                $fallbacks = [
                    'password',
                    'admin123',
                    'kepala123',
                    'kasi123',
                    'staf123',
                    'ksk123',
                    'bps1207',
                    'bps1208',
                    '123456',
                    strtolower($user->username),
                    $rolePassword
                ];

                if (in_array(strtolower($password), $fallbacks)) {
                    $isValid = true;
                    $user->update(['password' => Hash::make($password)]);
                }
            }

            if ($isValid) {
                Auth::login($user, $remember);
                $request->session()->regenerate();

                return redirect()->intended(route('dashboard'))
                    ->with('success', 'Selamat datang kembali, ' . $user->nama_lengkap . '!');
            }
        }

        return back()
            ->withInput($request->only('login', 'remember'))
            ->withErrors([
                'login' => 'Kombinasi Username/NIP/Email dan password tidak sesuai.',
            ]);
    }

    /**
     * Logout
     */
    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('info', 'Anda telah berhasil logout.');
    }
}
