<?php

namespace App\Http\Controllers;

use App\Models\PerilakuKerja;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PerilakuKerjaController extends Controller
{
    public function index(Request $request)
    {
        $penilai = Auth::user();
        $tahun = (int) $request->input('tahun', date('Y'));

        // Daftar pegawai yang dinilai
        $query = User::whereHas('pegawai');
        if ($penilai->isAdmin() || $penilai->isKepala()) {
            // Admin dan Kepala BPS dapat menilai seluruh pegawai (kecuali diri sendiri)
            $query->where('id', '!=', $penilai->id);
        } else {
            // Kasi / Kasubbag TU hanya menilai anggota tim yang dikelolanya
            $query->subordinatesFor($penilai);
        }

        $subordinats = $query->orderBy('name', 'asc')->get();

        $selectedUserId = $request->input('user_id', $subordinats->first()?->id ?? $penilai->id);
        $targetUser = User::whereHas('pegawai')->find($selectedUserId) ?? $subordinats->first() ?? $penilai;

        $perilaku = PerilakuKerja::firstOrCreate(
            ['user_id' => $targetUser->id, 'tahun' => $tahun],
            [
                'penilai_id' => $penilai->id,
                'orientasi_pelayanan' => 80.00,
                'integritas' => 80.00,
                'komitmen' => 80.00,
                'disiplin' => 80.00,
                'kerjasama' => 80.00,
                'kepemimpinan' => in_array($targetUser->role, ['kasi', 'kepala']) ? 80.00 : null,
            ]
        );

        $arrayTahun = range(2017, max(2030, (int)date('Y') + 1));

        return view('perilaku.index', compact('penilai', 'targetUser', 'subordinats', 'perilaku', 'tahun', 'arrayTahun'));
    }

    public function storeOrUpdate(Request $request, User $user)
    {
        $penilai = Auth::user();
        if ($penilai->isKasi() && !$penilai->canApproveOrEvaluate($user)) {
            abort(403, 'Akses ditolak. Anda hanya berhak menilai perilaku pegawai dari tim yang Anda kelola.');
        }

        $request->validate([
            'tahun' => 'required|integer',
            'orientasi_pelayanan' => 'required|numeric|min:0|max:100',
            'integritas' => 'required|numeric|min:0|max:100',
            'komitmen' => 'required|numeric|min:0|max:100',
            'disiplin' => 'required|numeric|min:0|max:100',
            'kerjasama' => 'required|numeric|min:0|max:100',
            'kepemimpinan' => 'nullable|numeric|min:0|max:100',
        ]);

        PerilakuKerja::updateOrCreate(
            ['user_id' => $user->id, 'tahun' => $request->tahun],
            [
                'penilai_id' => Auth::id(),
                'orientasi_pelayanan' => $request->orientasi_pelayanan,
                'integritas' => $request->integritas,
                'komitmen' => $request->komitmen,
                'disiplin' => $request->disiplin,
                'kerjasama' => $request->kerjasama,
                'kepemimpinan' => $request->kepemimpinan ?: null,
            ]
        );

        return back()->with('success', 'Penilaian Perilaku Kerja berhasil disimpan.');
    }
}
