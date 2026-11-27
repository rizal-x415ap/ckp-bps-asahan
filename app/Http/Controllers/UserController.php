<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    /**
     * Tampilkan daftar seluruh akun user
     */
    public function index(Request $request)
    {
        $search = trim($request->input('search', ''));
        $roleFilter = $request->input('role', '');
        $tipeFilter = $request->input('tipe', ''); // 'pegawai' or 'admin_pure'

        $query = User::with('pegawai');

        if (!empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('username', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if (!empty($roleFilter)) {
            $query->where('role', $roleFilter);
        }

        if ($tipeFilter === 'pegawai') {
            $query->whereHas('pegawai');
        } elseif ($tipeFilter === 'admin_pure') {
            $query->whereDoesntHave('pegawai');
        }

        $users = $query->orderBy('role', 'asc')
            ->orderBy('name', 'asc')
            ->paginate(15)
            ->withQueryString();

        return view('master.user', compact('users', 'search', 'roleFilter', 'tipeFilter'));
    }

    /**
     * Simpan user akun baru (misal Admin atau sistem account tanpa pegawai)
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'username' => ['required', 'string', 'max:50', 'unique:users,username'],
            'email' => ['required', 'email', 'max:100', 'unique:users,email'],
            'password' => ['required', 'string', 'min:6'],
            'role' => ['required', 'in:admin,kepala,kasi,staf,ksk'],
        ]);

        User::create([
            'name' => $validated['name'],
            'username' => $validated['username'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'role' => $validated['role'],
        ]);

        return redirect()->route('users.index')->with('success', 'Akun pengguna berhasil ditambahkan.');
    }

    /**
     * Update data akun user
     */
    public function update(Request $request, User $user)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'username' => ['required', 'string', 'max:50', Rule::unique('users')->ignore($user->id)],
            'email' => ['required', 'email', 'max:100', Rule::unique('users')->ignore($user->id)],
            'role' => ['required', 'in:admin,kepala,kasi,staf,ksk'],
        ]);

        $user->update([
            'name' => $validated['name'],
            'username' => $validated['username'],
            'email' => $validated['email'],
            'role' => $validated['role'],
        ]);

        // Jika terhubung ke pegawai, update juga nama & email di pegawai
        if ($user->pegawai) {
            $user->pegawai->update([
                'nama' => $validated['name'],
                'email' => $validated['email'],
            ]);
        }

        return redirect()->route('users.index')->with('success', 'Akun ' . $user->username . ' berhasil diperbarui.');
    }

    /**
     * Update password user
     */
    public function updatePassword(Request $request, User $user)
    {
        $validated = $request->validate([
            'password' => ['required', 'string', 'min:6'],
        ]);

        $user->update([
            'password' => Hash::make($validated['password']),
        ]);

        return redirect()->route('users.index')->with('success', 'Password akun ' . $user->username . ' berhasil diubah.');
    }

    /**
     * Hapus user
     */
    public function destroy(User $user)
    {
        if (auth()->id() === $user->id) {
            return redirect()->route('users.index')->with('error', 'Anda tidak dapat menghapus akun Anda sendiri.');
        }

        $username = $user->username;
        $user->delete();

        return redirect()->route('users.index')->with('success', 'Akun ' . $username . ' berhasil dihapus.');
    }
}
