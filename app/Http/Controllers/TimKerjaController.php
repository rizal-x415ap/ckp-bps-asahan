<?php

namespace App\Http\Controllers;

use App\Models\Pegawai;
use App\Models\TimKerja;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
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
        $totalPegawaiBertim = Pegawai::where(function ($q) {
            $q->whereHas('timKerjas')
              ->orWhere(function ($sq) {
                  $sq->whereNotNull('tim_kerja')->whereNotIn('tim_kerja', ['', '-']);
              });
        })->count();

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
     * Halaman Matriks Penentuan Anggota Tim Kerja (Role Kepala & Admin)
     */
    public function anggotaIndex(Request $request)
    {
        $timKerjas = TimKerja::active()
            ->with('ketua')
            ->withCount('anggota')
            ->orderBy('urutan', 'asc')
            ->orderBy('nama_tim', 'asc')
            ->get();

        $pegawais = Pegawai::with(['user', 'timKerjas', 'jabatanFungsional', 'unitKerja'])
            ->whereHas('user', function ($q) {
                $q->whereNotIn('role', ['admin', 'kepala']);
            })
            ->orderBy('nama', 'asc')
            ->get();

        $membershipMap = [];
        foreach ($pegawais as $p) {
            $membershipMap[$p->id] = $p->timKerjas->pluck('id')->map(fn($id) => (int) $id)->values()->all();
        }

        return view('master.tim_kerja_anggota', compact(
            'timKerjas',
            'pegawais',
            'membershipMap'
        ));
    }

    /**
     * Simpan / Toggle keanggotaan pegawai dalam tim kerja secara otomatis (AJAX)
     */
    public function toggleAnggota(Request $request)
    {
        $validated = $request->validate([
            'pegawai_id' => ['required', 'integer', 'exists:pegawais,id'],
            'tim_kerja_id' => ['required', 'integer', 'exists:tim_kerjas,id'],
            'checked' => ['required', 'boolean'],
        ]);

        $pegawai = Pegawai::with('user')->findOrFail($validated['pegawai_id']);
        $timKerja = TimKerja::findOrFail($validated['tim_kerja_id']);
        $checked = (bool) $validated['checked'];

        if ($checked) {
            $pegawai->timKerjas()->syncWithoutDetaching([$timKerja->id]);
            $actionLabel = 'dimasukkan ke';
        } else {
            $pegawai->timKerjas()->detach($timKerja->id);
            $actionLabel = 'dikeluarkan dari';
        }

        $pegawai->syncPrimaryTimKerja();

        $timLabel = $timKerja->singkatan ?: $timKerja->nama_tim;
        $pegawaiTeamCount = $pegawai->timKerjas()->count();
        $timMemberCount = $timKerja->anggota()->count();

        return response()->json([
            'success' => true,
            'message' => "{$pegawai->nama} berhasil {$actionLabel} tim {$timLabel}.",
            'pegawai_id' => $pegawai->id,
            'tim_kerja_id' => $timKerja->id,
            'checked' => $checked,
            'pegawai_team_count' => $pegawaiTeamCount,
            'tim_member_count' => $timMemberCount,
            'primary_tim_kerja' => $pegawai->tim_kerja,
        ]);
    }

    /**
     * Simpan / Toggle keanggotaan banyak pegawai sekaligus dalam satu Tim Kerja (AJAX)
     */
    public function toggleAnggotaBulk(Request $request)
    {
        $validated = $request->validate([
            'tim_kerja_id' => ['required', 'integer', 'exists:tim_kerjas,id'],
            'pegawai_ids' => ['required', 'array', 'min:1'],
            'pegawai_ids.*' => ['integer', 'exists:pegawais,id'],
            'checked' => ['required', 'boolean'],
        ]);

        $timKerja = TimKerja::findOrFail($validated['tim_kerja_id']);
        $checked = (bool) $validated['checked'];

        $requestedIds = collect($validated['pegawai_ids'])
            ->map(fn($id) => (int) $id)
            ->unique()
            ->values()
            ->all();

        $eligibleIds = Pegawai::whereIn('id', $requestedIds)
            ->whereHas('user', function ($q) {
                $q->whereNotIn('role', ['admin', 'kepala']);
            })
            ->pluck('id')
            ->map(fn($id) => (int) $id)
            ->values()
            ->all();

        if (empty($eligibleIds)) {
            return response()->json([
                'success' => false,
                'message' => 'Tidak ada pegawai valid yang dipilih.',
            ], 422);
        }

        DB::transaction(function () use ($timKerja, $eligibleIds, $checked) {
            if ($checked) {
                $timKerja->anggota()->syncWithoutDetaching($eligibleIds);
            } else {
                $timKerja->anggota()->detach($eligibleIds);
            }
        });

        $affectedPegawais = Pegawai::with('timKerjas')
            ->whereIn('id', $eligibleIds)
            ->get();

        $pegawaiTeamCounts = [];
        foreach ($affectedPegawais as $p) {
            $p->syncPrimaryTimKerja();
            $pegawaiTeamCounts[$p->id] = $p->timKerjas->count();
        }

        $timLabel = $timKerja->singkatan ?: $timKerja->nama_tim;
        $timMemberCount = $timKerja->anggota()->count();
        $actionLabel = $checked ? 'dimasukkan ke' : 'dikeluarkan dari';
        $totalAffected = count($eligibleIds);

        return response()->json([
            'success' => true,
            'message' => "{$totalAffected} pegawai berhasil {$actionLabel} tim {$timLabel}.",
            'tim_kerja_id' => (int) $timKerja->id,
            'checked' => $checked,
            'affected_pegawai_ids' => $eligibleIds,
            'pegawai_team_counts' => $pegawaiTeamCounts,
            'tim_member_count' => $timMemberCount,
        ]);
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
        $affectedPegawais = $timKerja->anggota()->get();
        $legacyPegawais = Pegawai::where('tim_kerja', $namaTim)->get();
        $allAffected = $affectedPegawais->merge($legacyPegawais)->unique('id');
        $anggotaCount = $allAffected->count();

        $timKerja->delete();

        // Sinkronkan kembali kolom primary tim_kerja milik pegawai yang terdampak
        foreach ($allAffected as $p) {
            $p->syncPrimaryTimKerja();
        }

        $infoMsg = $anggotaCount > 0 
            ? "Tim Kerja '{$namaTim}' berhasil dihapus. Data keanggotaan {$anggotaCount} pegawai yang terhubung telah diperbarui."
            : "Tim Kerja '{$namaTim}' berhasil dihapus.";

        return redirect()->route('master.tim-kerja.index')->with('success', $infoMsg);
    }
}
