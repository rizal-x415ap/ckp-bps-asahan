<?php

namespace App\Http\Controllers;

use App\Models\Pegawai;
use App\Models\TimKerja;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TimKerjaController extends Controller
{
    /**
     * Tampilkan daftar Master Tim Kerja
     */
    public function index(Request $request)
    {
        $search = trim($request->input('search', ''));
        $statusFilter = $request->input('status', '');

        $query = TimKerja::with(['ketua'])
            ->withCount('anggota');

        if (!empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('nama_tim', 'like', "%{$search}%")
                  ->orWhere('singkatan', 'like', "%{$search}%")
                  ->orWhere('keterangan', 'like', "%{$search}%")
                  ->orWhereHas('ketua', function ($qk) use ($search) {
                      $qk->where('name', 'like', "%{$search}%");
                  });
            });
        }

        if ($statusFilter !== '') {
            $query->where('is_active', $statusFilter === '1');
        }

        $timKerjas = $query->orderBy('urutan', 'asc')
            ->orderBy('nama_tim', 'asc')
            ->paginate(15)
            ->withQueryString();

        // Pegawai untuk dropdown pilihan Ketua Tim
        $users = User::whereHas('pegawai')->orderBy('name', 'asc')->get();

        // Statistik ringkas
        $totalTim = TimKerja::count();
        $timAktif = TimKerja::where('is_active', true)->count();
        $totalPegawaiBertim = Pegawai::whereNotNull('tim_kerja')
            ->whereNotIn('tim_kerja', ['', '-'])
            ->count();

        return view('master.tim_kerja', compact(
            'timKerjas',
            'users',
            'search',
            'statusFilter',
            'totalTim',
            'timAktif',
            'totalPegawaiBertim'
        ));
    }

    /**
     * Simpan data Tim Kerja baru
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'nama_tim' => ['required', 'string', 'max:100', 'unique:tim_kerjas,nama_tim'],
            'singkatan' => ['nullable', 'string', 'max:30'],
            'keterangan' => ['nullable', 'string', 'max:500'],
            'ketua_id' => ['nullable', 'exists:users,id'],
            'urutan' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $tim = TimKerja::create([
            'nama_tim' => trim($validated['nama_tim']),
            'singkatan' => !empty($validated['singkatan']) ? trim($validated['singkatan']) : null,
            'keterangan' => !empty($validated['keterangan']) ? trim($validated['keterangan']) : null,
            'ketua_id' => !empty($validated['ketua_id']) ? $validated['ketua_id'] : null,
            'urutan' => $validated['urutan'] ?? 0,
            'is_active' => $request->has('is_active') ? (bool) $request->input('is_active') : true,
        ]);

        $successMsg = "Master Tim Kerja '{$tim->nama_tim}' berhasil ditambahkan.";
        if ($tim->ketua_id && $tim->ketua) {
            $successMsg .= " {$tim->ketua->nama_lengkap} otomatis ditetapkan sebagai role Kasi (Ketua Tim).";
        }

        return redirect()->route('master.tim-kerja.index')
            ->with('success', $successMsg);
    }

    /**
     * Perbarui data Tim Kerja
     */
    public function update(Request $request, TimKerja $timKerja)
    {
        $validated = $request->validate([
            'nama_tim' => ['required', 'string', 'max:100', Rule::unique('tim_kerjas', 'nama_tim')->ignore($timKerja->id)],
            'singkatan' => ['nullable', 'string', 'max:30'],
            'keterangan' => ['nullable', 'string', 'max:500'],
            'ketua_id' => ['nullable', 'exists:users,id'],
            'urutan' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $oldNama = $timKerja->nama_tim;
        $newNama = trim($validated['nama_tim']);

        $timKerja->update([
            'nama_tim' => $newNama,
            'singkatan' => !empty($validated['singkatan']) ? trim($validated['singkatan']) : null,
            'keterangan' => !empty($validated['keterangan']) ? trim($validated['keterangan']) : null,
            'ketua_id' => !empty($validated['ketua_id']) ? $validated['ketua_id'] : null,
            'urutan' => $validated['urutan'] ?? 0,
            'is_active' => $request->has('is_active') ? (bool) $request->input('is_active') : true,
        ]);

        // Jika nama tim berubah, sinkronkan data tim_kerja seluruh pegawai yang ada
        if ($oldNama !== $newNama) {
            Pegawai::where('tim_kerja', $oldNama)->update(['tim_kerja' => $newNama]);
        }

        $successMsg = "Data Tim Kerja '{$newNama}' berhasil diperbarui.";
        if ($timKerja->ketua_id && $timKerja->ketua) {
            $successMsg .= " Ketua Tim: {$timKerja->ketua->nama_lengkap} (Role: Kasi).";
        }

        return redirect()->route('master.tim-kerja.index')
            ->with('success', $successMsg);
    }

    /**
     * Hapus Tim Kerja
     */
    public function destroy(TimKerja $timKerja)
    {
        $namaTim = $timKerja->nama_tim;
        $anggotaCount = Pegawai::where('tim_kerja', $namaTim)->count();

        // Update pegawai agar tidak tertaut ke tim yang dihapus
        if ($anggotaCount > 0) {
            Pegawai::where('tim_kerja', $namaTim)->update(['tim_kerja' => '-']);
        }

        $timKerja->delete();

        $infoMsg = $anggotaCount > 0 
            ? "Tim Kerja '{$namaTim}' berhasil dihapus. {$anggotaCount} pegawai yang terhubung dialihkan ke status tanpa tim (-)."
            : "Tim Kerja '{$namaTim}' berhasil dihapus.";

        return redirect()->route('master.tim-kerja.index')->with('success', $infoMsg);
    }
}
