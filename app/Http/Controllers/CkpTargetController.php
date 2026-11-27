<?php

namespace App\Http\Controllers;

use App\Models\CkpKepatuhan;
use App\Models\CkpPenilaian;
use App\Models\CkpRealisasi;
use App\Models\CkpTarget;
use App\Models\MasterKegiatan;
use App\Models\TimKerja;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CkpTargetController extends Controller
{
    /**
     * Tampilkan daftar Target CKP (CKP-T)
     */
    public function index(Request $request)
    {
        $user = Auth::user();

        // Staf dan KSK tidak menginput target CKP sendiri (target ditetapkan oleh Kasi / Ketua Tim / Kepala)
        if ($user->isStaf() || $user->isKsk()) {
            return redirect()->route('ckp.realisasi.index')->with('info', 'Target kegiatan bulanan ditetapkan oleh Atasan (Kasi / Kepala Tim / Kepala BPS). Anda dapat mengisi Realisasi Kegiatan pada menu Realisasi.');
        }

        $bulan = (int) $request->input('bulan', date('n'));
        $tahun = (int) $request->input('tahun', date('Y'));
        $filterPegawai = $request->input('filter_pegawai', $user->isKepala() ? 'kasi' : 'semua');

        // Daftar pilihan pegawai yang targetnya dapat dikelola oleh Kasi, Kepala, atau Admin
        if ($user->isKasi()) {
            $allUsers = User::subordinatesFor($user)->orderBy('name', 'asc')->get();
            if ($allUsers->isEmpty()) {
                $allUsers = collect([$user]);
            }
            $filterPegawai = null;
        } else {
            // Admin dan Kepala
            $query = User::whereHas('pegawai')
                ->where('role', '!=', 'admin')
                ->where('id', '!=', $user->id)
                ->orderBy('name', 'asc');

            if ($filterPegawai === 'kasi') {
                $ketuaIds = TimKerja::whereNotNull('ketua_id')->pluck('ketua_id')->filter()->all();
                $query->where(function ($q) use ($ketuaIds) {
                    $q->where('role', 'kasi');
                    if (!empty($ketuaIds)) {
                        $q->orWhereIn('id', $ketuaIds);
                    }
                });
            } elseif ($filterPegawai === 'staf') {
                $ketuaIds = TimKerja::whereNotNull('ketua_id')->pluck('ketua_id')->filter()->all();
                $query->where('role', '!=', 'kasi');
                if (!empty($ketuaIds)) {
                    $query->whereNotIn('id', $ketuaIds);
                }
            }

            $allUsers = $query->get();
            if ($allUsers->isEmpty()) {
                $allUsers = User::whereHas('pegawai')->where('role', '!=', 'admin')->where('id', '!=', $user->id)->orderBy('name', 'asc')->get();
            }
        }

        // Tentukan targetUser yang sedang dilihat/ditetapkan targetnya
        $selectedUserId = $request->input('user_id');
        if ($selectedUserId && $candidate = User::with(['pegawai.jabatanFungsional', 'pegawai.golongan'])->find($selectedUserId)) {
            if ($user->isAdmin() || $user->isKepala() || $user->canApproveOrEvaluate($candidate) || $candidate->id === $user->id) {
                $targetUser = $candidate;
            } else {
                $targetUser = $allUsers->first() ?? $user;
            }
        } else {
            $targetUser = $allUsers->first() ?? $user;
        }

        $targets = CkpTarget::where('user_id', $targetUser->id)
            ->where('bulan', $bulan)
            ->where('tahun', $tahun)
            ->orderBy('id', 'asc')
            ->get();

        $penilaian = CkpPenilaian::firstOrCreate(
            ['user_id' => $targetUser->id, 'bulan' => $bulan, 'tahun' => $tahun],
            ['status_target' => 'draft', 'status_realisasi' => 'draft']
        );

        $jenjangKode = $targetUser->jabatanFungsional?->kode;

        // Ambil SKP tahunan targetUser untuk tahun berjalan (seperti get_keg_skp di ckp1207)
        $skpKegiatans = \App\Models\SkpTahunan::where('user_id', $targetUser->id)
            ->where('tahun', $tahun)
            ->get();

        $skpByMaster = $skpKegiatans->whereNotNull('master_kegiatan_id')->keyBy('master_kegiatan_id');
        $skpByNama = $skpKegiatans->keyBy(fn($s) => trim(mb_strtolower($s->kegiatan_tugas_jabatan)));

        $masterKegiatans = MasterKegiatan::orderBy('nama_kegiatan', 'asc')->get()->map(function ($keg) use ($jenjangKode, $skpByMaster, $skpByNama) {
            $keg->angka_kredit = $keg->getAngkaKreditForJenjang($jenjangKode);
            
            $skpItem = $skpByMaster->get($keg->id)
                ?? $skpByNama->get(trim(mb_strtolower($keg->nama_kegiatan)));

            $keg->is_skp = !is_null($skpItem);
            $keg->skp_target_kuantitas = $skpItem ? (float) $skpItem->target_kuantitas : null;
            return $keg;
        });

        // Sertakan juga butir SKP yang diinput manual jika belum ada di master kegiatan
        $existingNames = $masterKegiatans->pluck('nama_kegiatan')->map(fn($n) => trim(mb_strtolower($n)))->toArray();
        foreach ($skpKegiatans as $skp) {
            $nameLower = trim(mb_strtolower($skp->kegiatan_tugas_jabatan));
            if (!$skp->master_kegiatan_id && !in_array($nameLower, $existingNames)) {
                $customKeg = (object) [
                    'id' => null,
                    'nama_kegiatan' => $skp->kegiatan_tugas_jabatan,
                    'satuan' => $skp->satuan_kuantitas ?: 'Dokumen',
                    'angka_kredit' => (float) $skp->angka_kredit,
                    'kode_kegiatan' => $skp->kode_kegiatan ?: '',
                    'bukti_fisik' => '',
                    'is_skp' => true,
                    'skp_target_kuantitas' => (float) $skp->target_kuantitas,
                ];
                $masterKegiatans->push($customKeg);
            }
        }

        // Urutkan: Kegiatan yang ada di SKP ditempatkan di paling atas!
        $masterKegiatans = $masterKegiatans->sortByDesc('is_skp')->values();

        $bulanNames = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
        ];

        $totalAk = $targets->sum('angka_kredit');

        return view('ckp.target', compact(
            'allUsers',
            'targetUser',
            'targets',
            'penilaian',
            'bulan',
            'tahun',
            'masterKegiatans',
            'skpKegiatans',
            'bulanNames',
            'totalAk',
            'filterPegawai'
        ));
    }

    /**
     * Simpan Target Baru oleh Kasi / Admin
     */
    public function store(Request $request)
    {
        $user = Auth::user();

        if ($user->isStaf() || $user->isKsk()) {
            abort(403, 'Hanya Kasi / Ketua Tim, Kepala BPS, dan Administrator yang berhak menetapkan Target Kegiatan.');
        }

        $validated = $request->validate([
            'user_id' => ['required', 'exists:users,id'],
            'bulan' => ['required', 'integer', 'between:1,12'],
            'tahun' => ['required', 'integer', 'between:2020,2035'],
            'uraian_kegiatan' => ['required', 'string'],
            'satuan' => ['required', 'string', 'max:50'],
            'target_kuantitas' => ['required', 'numeric', 'min:0.01'],
            'angka_kredit' => ['nullable', 'numeric', 'min:0'],
            'kode_butir' => ['nullable', 'string', 'max:30'],
            'jenis' => ['required', 'in:utama,tambahan'],
            'keterangan' => ['nullable', 'string'],
            'master_kegiatan_id' => ['nullable', 'exists:master_kegiatan,id'],
        ]);

        $targetStaff = User::findOrFail($validated['user_id']);

        if (!$user->isAdmin() && !$user->isKepala() && !$user->canApproveOrEvaluate($targetStaff) && $targetStaff->id !== $user->id) {
            abort(403, 'Anda tidak memiliki hak akses untuk menetapkan target kegiatan bagi pegawai ini.');
        }

        // Jika master_kegiatan_id dipilih, selalu ambil nilai resmi dari MasterKegiatan
        if (!empty($validated['master_kegiatan_id'])) {
            $master = MasterKegiatan::find($validated['master_kegiatan_id']);
            if ($master) {
                $validated['satuan'] = $master->satuan;
                $jenjangKode = $targetStaff->jabatanFungsional?->kode;
                $validated['angka_kredit'] = $master->getAngkaKreditForJenjang($jenjangKode);
                $validated['kode_butir'] = $master->kode_kegiatan;
            }
        }

        CkpTarget::create([
            'user_id' => $targetStaff->id,
            'niplama' => $targetStaff->niplama ?: $targetStaff->username,
            'bulan' => $validated['bulan'],
            'tahun' => $validated['tahun'],
            'master_kegiatan_id' => $validated['master_kegiatan_id'] ?? null,
            'uraian_kegiatan' => $validated['uraian_kegiatan'],
            'satuan' => $validated['satuan'],
            'target_kuantitas' => $validated['target_kuantitas'],
            'angka_kredit' => $validated['angka_kredit'] ?? 0.0000,
            'kode_butir' => $validated['kode_butir'] ?? null,
            'jenis' => $validated['jenis'],
            'status' => 'disetujui',
            'keterangan' => $validated['keterangan'] ?? null,
        ]);

        // Karena Kasi / Atasan yang langsung menetapkan target kegiatan, status target langsung berstatus disetujui
        CkpPenilaian::updateOrCreate(
            ['user_id' => $targetStaff->id, 'bulan' => $validated['bulan'], 'tahun' => $validated['tahun']],
            [
                'penilai_id' => $user->id,
                'status_target' => 'disetujui',
                'tgl_disetujui_target' => now(),
            ]
        );

        return redirect()->route('ckp.target.index', [
            'user_id' => $targetStaff->id,
            'bulan' => $validated['bulan'],
            'tahun' => $validated['tahun']
        ])->with('success', 'Target kegiatan untuk ' . $targetStaff->name . ' berhasil ditambahkan.');
    }

    /**
     * Update Target
     */
    public function update(Request $request, CkpTarget $target)
    {
        $user = auth()->user();

        if ($user->isStaf() || $user->isKsk()) {
            abort(403, 'Akses ditolak.');
        }

        $targetOwner = User::find($target->user_id);
        if (!$targetOwner) {
            abort(404);
        }

        if (!$user->isAdmin() && !$user->isKepala() && !$user->canApproveOrEvaluate($targetOwner) && $target->user_id !== $user->id) {
            abort(403, 'Anda tidak memiliki hak akses untuk mengubah target kegiatan pegawai ini.');
        }

        $validated = $request->validate([
            'uraian_kegiatan' => ['required', 'string'],
            'target_kuantitas' => ['required', 'numeric', 'min:0.01'],
            'jenis' => ['required', 'in:utama,tambahan'],
            'keterangan' => ['nullable', 'string'],
            'satuan' => ['nullable', 'string', 'max:50'],
            'angka_kredit' => ['nullable', 'numeric', 'min:0'],
            'kode_butir' => ['nullable', 'string', 'max:30'],
        ]);

        // Satuan, Angka Kredit, dan Kode Butir tidak dapat diubah (tetap pertahankan nilai awal/master)
        $target->update([
            'uraian_kegiatan' => $validated['uraian_kegiatan'],
            'satuan' => $target->satuan ?: ($validated['satuan'] ?? 'Dokumen'),
            'target_kuantitas' => $validated['target_kuantitas'],
            'angka_kredit' => $target->angka_kredit ?? 0.0000,
            'kode_butir' => $target->kode_butir ?? null,
            'jenis' => $validated['jenis'],
            'keterangan' => $validated['keterangan'] ?? null,
        ]);

        return redirect()->route('ckp.target.index', [
            'user_id' => $target->user_id,
            'bulan' => $target->bulan,
            'tahun' => $target->tahun
        ])->with('success', 'Target kegiatan berhasil diperbarui.');
    }

    /**
     * Hapus Target
     */
    public function destroy(CkpTarget $target)
    {
        $user = auth()->user();

        if ($user->isStaf() || $user->isKsk()) {
            abort(403, 'Akses ditolak.');
        }

        $targetOwner = User::find($target->user_id);
        if (!$targetOwner) {
            abort(404);
        }

        if (!$user->isAdmin() && !$user->isKepala() && !$user->canApproveOrEvaluate($targetOwner) && $target->user_id !== $user->id) {
            abort(403, 'Anda tidak memiliki hak akses untuk menghapus target kegiatan pegawai ini.');
        }

        $targetUserId = $target->user_id;
        $bulan = $target->bulan;
        $tahun = $target->tahun;

        // 1. Hapus data realisasi yang terkait langsung dengan target ini
        CkpRealisasi::where('ckp_target_id', $target->id)->delete();

        // 2. Hapus target kegiatan
        $target->delete();

        // 3. Periksa apakah masih ada target lain yang tersisa untuk pegawai ini di bulan & tahun tersebut
        $remainingTargets = CkpTarget::where('user_id', $targetUserId)
            ->where('bulan', $bulan)
            ->where('tahun', $tahun)
            ->get();

        if ($remainingTargets->isEmpty()) {
            // Jika seluruh target telah terhapus, hapus pula penilaian, nilai, persetujuan, kepatuhan, dan notifikasi
            CkpPenilaian::where('user_id', $targetUserId)
                ->where('bulan', $bulan)
                ->where('tahun', $tahun)
                ->delete();

            CkpRealisasi::where('user_id', $targetUserId)
                ->where('bulan', $bulan)
                ->where('tahun', $tahun)
                ->delete();

            CkpKepatuhan::where('user_id', $targetUserId)
                ->where('bulan', $bulan)
                ->where('tahun', $tahun)
                ->delete();

            $msg = 'Target kegiatan berhasil dihapus. Seluruh nilai, persetujuan, dan notifikasi bulan ini telah dibersihkan.';
        } else {
            // Jika masih ada target tersisa, sesuaikan total AK dan reset persetujuan nilai lama agar tidak usang
            $penilaian = CkpPenilaian::where('user_id', $targetUserId)
                ->where('bulan', $bulan)
                ->where('tahun', $tahun)
                ->first();

            if ($penilaian) {
                $penilaian->total_angka_kredit = $remainingTargets->sum('angka_kredit');
                if ($penilaian->status_realisasi !== 'draft') {
                    $penilaian->status_realisasi = 'draft';
                    $penilaian->capaian_kinerja = 0.00;
                    $penilaian->rata_kualitas = 0.00;
                    $penilaian->tgl_disetujui_realisasi = null;
                    CkpRealisasi::where('user_id', $targetUserId)
                        ->where('bulan', $bulan)
                        ->where('tahun', $tahun)
                        ->update(['status' => 'draft']);
                }
                $penilaian->save();
            }

            $msg = 'Target kegiatan berhasil dihapus. Nilai dan persetujuan bulan ini telah disesuaikan kembali.';
        }

        return redirect()->route('ckp.target.index', [
            'user_id' => $targetUserId,
            'bulan' => $bulan,
            'tahun' => $tahun
        ])->with('success', $msg);
    }

    /**
     * Hapus Seluruh CKP Bulan Ini (Target, Realisasi, Nilai, Persetujuan, Notifikasi)
     */
    public function resetBulan(Request $request, User $user, $bulan, $tahun)
    {
        $currentUser = auth()->user();

        if ($currentUser->isStaf() || $currentUser->isKsk()) {
            abort(403, 'Akses ditolak.');
        }

        if (!$currentUser->isAdmin() && !$currentUser->isKepala() && !$currentUser->canApproveOrEvaluate($user) && $user->id !== $currentUser->id) {
            abort(403, 'Akses ditolak.');
        }

        $bulan = (int) $bulan;
        $tahun = (int) $tahun;

        // Hapus seluruh data target, realisasi, kepatuhan, dan penilaian (nilai & persetujuan)
        CkpTarget::where('user_id', $user->id)->where('bulan', $bulan)->where('tahun', $tahun)->delete();
        CkpRealisasi::where('user_id', $user->id)->where('bulan', $bulan)->where('tahun', $tahun)->delete();
        CkpPenilaian::where('user_id', $user->id)->where('bulan', $bulan)->where('tahun', $tahun)->delete();
        CkpKepatuhan::where('user_id', $user->id)->where('bulan', $bulan)->where('tahun', $tahun)->delete();

        return redirect()->route('ckp.target.index', [
            'user_id' => $user->id,
            'bulan' => $bulan,
            'tahun' => $tahun
        ])->with('success', 'Seluruh data CKP, nilai, persetujuan, dan notifikasi bulan ini untuk ' . $user->name . ' berhasil dihapus.');
    }

    /**
     * Tetapkan / Setujui Target CKP Pegawai
     */
    public function ajukan(Request $request)
    {
        $user = Auth::user();

        if ($user->isStaf() || $user->isKsk()) {
            abort(403);
        }

        $targetUserId = (int) $request->input('user_id', $user->id);
        $targetStaff = User::findOrFail($targetUserId);

        if (!$user->isAdmin() && !$user->isKepala() && !$user->canApproveOrEvaluate($targetStaff) && $targetStaff->id !== $user->id) {
            abort(403, 'Akses ditolak.');
        }

        $bulan = (int) $request->input('bulan');
        $tahun = (int) $request->input('tahun');

        $targets = CkpTarget::where('user_id', $targetStaff->id)
            ->where('bulan', $bulan)
            ->where('tahun', $tahun)
            ->get();

        if ($targets->isEmpty()) {
            return back()->with('warning', 'Tidak ada target kegiatan pada bulan ini.');
        }

        // Update status targets menjadi disetujui
        CkpTarget::where('user_id', $targetStaff->id)
            ->where('bulan', $bulan)
            ->where('tahun', $tahun)
            ->update(['status' => 'disetujui']);

        // Update penilaian
        CkpPenilaian::updateOrCreate(
            ['user_id' => $targetStaff->id, 'bulan' => $bulan, 'tahun' => $tahun],
            [
                'penilai_id' => $user->id,
                'status_target' => 'disetujui',
                'tgl_disetujui_target' => now(),
            ]
        );

        return redirect()->route('ckp.target.index', [
            'user_id' => $targetStaff->id,
            'bulan' => $bulan,
            'tahun' => $tahun
        ])->with('success', 'Target CKP-T untuk ' . $targetStaff->name . ' berhasil disetujui / ditetapkan.');
    }
}
