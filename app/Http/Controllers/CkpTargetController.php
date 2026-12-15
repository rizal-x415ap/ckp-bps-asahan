<?php

namespace App\Http\Controllers;

use App\Models\CkpKepatuhan;
use App\Models\CkpPenilaian;
use App\Models\CkpRealisasi;
use App\Models\CkpTarget;
use App\Models\MasterKegiatan;
use App\Models\SkpTahunan;
use App\Models\TimKerja;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class CkpTargetController extends Controller
{
    /**
     * Tampilkan daftar Target CKP (CKP-T)
     */
    public function index(Request $request)
    {
        $user = Auth::user();

        $bulan = (int) $request->input('bulan', date('n'));
        $tahun = (int) $request->input('tahun', date('Y'));
        $filterPegawai = $request->input('filter_pegawai', $user->isKepala() ? 'kasi' : 'semua');

        // Daftar pilihan pegawai yang targetnya dapat dikelola oleh Staf (diri sendiri), Kasi, Kepala, atau Admin
        $hasKasiSubordinates = false;
        if ($user->isStaf()) {
            $allUsers = collect([$user]);
            $filterPegawai = null;
        } elseif ($user->isKasi()) {
            $subordinates = User::subordinatesFor($user)->orderBy('name', 'asc')->get();
            $hasKasiSubordinates = $subordinates->isNotEmpty();
            $allUsers = collect([$user])->merge($subordinates)->unique('id')->values();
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
        $defaultTargetUser = $user->isKasi() ? $user : ($allUsers->first() ?? $user);
        if ($selectedUserId && $candidate = User::with(['pegawai.jabatanFungsional', 'pegawai.golongan'])->find($selectedUserId)) {
            if ($user->isAdmin() || $user->isKepala() || $user->canApproveOrEvaluate($candidate) || $candidate->id === $user->id) {
                $targetUser = $candidate;
            } else {
                $targetUser = $defaultTargetUser;
            }
        } else {
            $targetUser = $defaultTargetUser;
        }

        $targetsQuery = CkpTarget::where('user_id', $targetUser->id)
            ->where('bulan', $bulan)
            ->where('tahun', $tahun)
            ->with(['timKerja', 'teamLinkRules.timKerja', 'linkedMemberTargets.user', 'linkedMemberTargets.realisasi', 'realisasi'])
            ->orderBy('id', 'asc');

        // Ketua Tim hanya melihat target anggota yang berasal dari Tim Kerja yang dipimpinnya
        if ($user->isKasi() && $targetUser->id !== $user->id) {
            $targetsQuery->forLeaderTeams($user);
        }

        $targets = $targetsQuery->get();

        // Daftar Tim Kerja yang dapat dipilih saat menetapkan target
        if ($user->isKasi()) {
            $assignableTeams = ($targetUser->id === $user->id)
                ? CkpTarget::getLedTeamsForLeader($user)
                : CkpTarget::getSharedLedTeamsWithMember($user, $targetUser);
        } else {
            $assignableTeams = TimKerja::active()
                ->orderBy('urutan', 'asc')
                ->orderBy('nama_tim', 'asc')
                ->get();
        }

        // Daftar pilihan berdasarkan Tim & Nama Kegiatan (khusus Kepala Tim itu sendiri pada target miliknya)
        $teamActivityPicker = ($user->isKasi() && $targetUser->id === $user->id && $hasKasiSubordinates)
            ? CkpTarget::buildTeamActivityPickerData($user, $bulan, $tahun)
            : ['hasSubordinates' => $hasKasiSubordinates, 'teams' => [], 'groups' => []];

        $penilaian = CkpPenilaian::firstOrCreate(
            ['user_id' => $targetUser->id, 'bulan' => $bulan, 'tahun' => $tahun],
            ['status_target' => 'draft', 'status_realisasi' => 'draft']
        );

        // Ambil daftar SKP tahunan milik targetUser (seluruh role mengambil kegiatan Target CKP-T dari SKP)
        $skpOptions = SkpTahunan::with(['timKerja', 'masterKegiatan'])
            ->where('user_id', $targetUser->id)
            ->where('tahun', $tahun)
            ->orderBy('id', 'asc')
            ->get();

        $masterKegiatans = collect();
        $totalMasterKegiatan = 0;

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
            'totalMasterKegiatan',
            'bulanNames',
            'totalAk',
            'filterPegawai',
            'teamActivityPicker',
            'hasKasiSubordinates',
            'assignableTeams',
            'skpOptions'
        ));
    }

    /**
     * Simpan Target Baru oleh Kasi / Admin
     */
    public function store(Request $request)
    {
        $user = Auth::user();

        $guardUserId = $user->isStaf() ? $user->id : (int) $request->input('user_id', $user->id);
        $guardKey = 'ckp_target_store_guard_' . $user->id . '_' . md5(json_encode([
            'target_user_id' => $guardUserId,
            'bulan' => (int) $request->input('bulan'),
            'tahun' => (int) $request->input('tahun'),
            'skp_tahunan_id' => (int) $request->input('skp_tahunan_id'),
            'target_kuantitas' => (string) $request->input('target_kuantitas'),
            'jenis' => (string) $request->input('jenis'),
        ]));
        if (!\Illuminate\Support\Facades\Cache::add($guardKey, 1, now()->addSeconds(4))) {
            return redirect()->route('ckp.target.index', [
                'user_id' => $guardUserId,
                'bulan' => (int) $request->input('bulan', date('n')),
                'tahun' => (int) $request->input('tahun', date('Y')),
            ])->with('success', 'Target kegiatan berhasil ditambahkan.');
        }

        if ($user->isStaf()) {
            $validated = $request->validate([
                'bulan' => ['required', 'integer', 'between:1,12'],
                'tahun' => ['required', 'integer', 'between:' . CkpTarget::MIN_YEAR . ',' . max(CkpTarget::MAX_YEAR, (int) date('Y') + 1)],
                'skp_tahunan_id' => ['required', 'integer', 'exists:skp_tahunan,id'],
                'target_kuantitas' => ['required', 'numeric', 'min:0.01'],
                'jenis' => ['required', 'in:utama,tambahan'],
                'keterangan' => ['nullable', 'string'],
            ]);

            $skpItem = SkpTahunan::where('id', $validated['skp_tahunan_id'])
                ->where('user_id', $user->id)
                ->where('tahun', $validated['tahun'])
                ->first();

            if (!$skpItem) {
                abort(403, 'Kegiatan target harus berasal dari daftar SKP tahunan Anda.');
            }

            CkpTarget::create([
                'user_id' => $user->id,
                'niplama' => $user->niplama ?: $user->username,
                'bulan' => $validated['bulan'],
                'tahun' => $validated['tahun'],
                'tim_kerja_id' => $skpItem->tim_kerja_id,
                'created_by' => $user->id,
                'master_kegiatan_id' => $skpItem->master_kegiatan_id,
                'uraian_kegiatan' => $skpItem->kegiatan_tugas_jabatan,
                'satuan' => $skpItem->satuan_kuantitas ?: 'Dokumen',
                'target_kuantitas' => $validated['target_kuantitas'],
                'angka_kredit' => $skpItem->angka_kredit ?? 0.0000,
                'kode_butir' => $skpItem->kode_kegiatan,
                'jenis' => $validated['jenis'],
                'status' => 'draft',
                'keterangan' => $validated['keterangan'] ?? null,
            ]);

            CkpTarget::syncPenilaianTargetStatus((int) $user->id, (int) $validated['bulan'], (int) $validated['tahun']);
            CkpTarget::syncLeadersLinkedToUser((int) $user->id, (int) $validated['bulan'], (int) $validated['tahun']);

            return redirect()->route('ckp.target.index', [
                'user_id' => $user->id,
                'bulan' => $validated['bulan'],
                'tahun' => $validated['tahun'],
            ])->with('success', 'Target kegiatan bulanan berhasil ditambahkan dari daftar SKP Anda.');
        }

        $validated = $request->validate([
            'user_id' => ['required', 'exists:users,id'],
            'bulan' => ['required', 'integer', 'between:1,12'],
            'tahun' => ['required', 'integer', 'between:' . CkpTarget::MIN_YEAR . ',' . max(CkpTarget::MAX_YEAR, (int) date('Y') + 1)],
            'skp_tahunan_id' => ['required', 'integer', 'exists:skp_tahunan,id'],
            'target_kuantitas' => ['required', 'numeric', 'min:0.01'],
            'jenis' => ['required', 'in:utama,tambahan'],
            'keterangan' => ['nullable', 'string'],
        ]);

        $targetStaff = User::findOrFail($validated['user_id']);

        if (!$user->isAdmin() && !$user->isKepala() && !$user->canApproveOrEvaluate($targetStaff) && $targetStaff->id !== $user->id) {
            abort(403, 'Anda tidak memiliki hak akses untuk menetapkan target kegiatan bagi pegawai ini.');
        }

        $skpItem = SkpTahunan::where('id', $validated['skp_tahunan_id'])
            ->where('user_id', $targetStaff->id)
            ->where('tahun', $validated['tahun'])
            ->first();

        if (!$skpItem) {
            abort(403, 'Kegiatan target harus berasal dari daftar SKP tahunan pegawai yang bersangkutan.');
        }

        $timKerjaId = $skpItem->tim_kerja_id ? (int) $skpItem->tim_kerja_id : null;

        CkpTarget::create([
            'user_id' => $targetStaff->id,
            'niplama' => $targetStaff->niplama ?: $targetStaff->username,
            'bulan' => $validated['bulan'],
            'tahun' => $validated['tahun'],
            'tim_kerja_id' => $timKerjaId,
            'created_by' => $user->id,
            'master_kegiatan_id' => $skpItem->master_kegiatan_id,
            'uraian_kegiatan' => $skpItem->kegiatan_tugas_jabatan,
            'satuan' => $skpItem->satuan_kuantitas ?: 'Dokumen',
            'target_kuantitas' => $validated['target_kuantitas'],
            'angka_kredit' => $skpItem->angka_kredit ?? 0.0000,
            'kode_butir' => $skpItem->kode_kegiatan,
            'jenis' => $validated['jenis'],
            'status' => 'disetujui',
            'keterangan' => $validated['keterangan'] ?? null,
        ]);

        // Sinkronkan status CkpPenilaian secara menyeluruh
        CkpTarget::syncPenilaianTargetStatus((int) $targetStaff->id, (int) $validated['bulan'], (int) $validated['tahun'], $user->id);

        // Sinkronkan target Kepala Tim yang menautkan tim & nama kegiatan ini secara otomatis
        CkpTarget::syncLeadersLinkedToUser((int) $targetStaff->id, (int) $validated['bulan'], (int) $validated['tahun']);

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

        if ($user->isStaf()) {
            if ((int) $target->user_id !== (int) $user->id) {
                abort(403, 'Anda tidak memiliki hak akses untuk mengubah target pegawai lain.');
            }
            if ($target->status === 'disetujui') {
                return back()->with('error', 'Target yang sudah disetujui Ketua Tim tidak dapat diubah.');
            }

            $validated = $request->validate([
                'target_kuantitas' => ['required', 'numeric', 'min:0.01'],
                'jenis' => ['required', 'in:utama,tambahan'],
                'keterangan' => ['nullable', 'string'],
            ]);

            $target->update([
                'target_kuantitas' => $validated['target_kuantitas'],
                'jenis' => $validated['jenis'],
                'keterangan' => $validated['keterangan'] ?? null,
            ]);

            CkpTarget::syncLeadersLinkedToUser((int) $target->user_id, (int) $target->bulan, (int) $target->tahun);

            return redirect()->route('ckp.target.index', [
                'user_id' => $target->user_id,
                'bulan' => $target->bulan,
                'tahun' => $target->tahun,
            ])->with('success', 'Target kegiatan berhasil diperbarui.');
        }

        $targetOwner = User::find($target->user_id);
        if (!$targetOwner) {
            abort(404);
        }

        if (!$user->isAdmin() && !$user->isKepala() && !$user->canApproveOrEvaluate($targetOwner) && $target->user_id !== $user->id) {
            abort(403, 'Anda tidak memiliki hak akses untuk mengubah target kegiatan pegawai ini.');
        }

        if (!$target->isManagedByLeader($user)) {
            abort(403, 'Anda hanya berhak mengubah target kegiatan dari Tim Kerja yang Anda pimpin.');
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

        // Sinkronkan ulang jika target ini tertaut ke Kepala Tim atau menautkan anggota tim
        CkpTarget::syncLeadersLinkedToUser((int) $target->user_id, (int) $target->bulan, (int) $target->tahun);
        $target->syncRealisasiFromTeam();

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

        if ($user->isStaf()) {
            if ((int) $target->user_id !== (int) $user->id) {
                abort(403, 'Anda tidak memiliki hak akses untuk menghapus target pegawai lain.');
            }
            if ($target->status === 'disetujui') {
                return back()->with('error', 'Target yang sudah disetujui Ketua Tim tidak dapat dihapus.');
            }
        } else {
            $targetOwner = User::find($target->user_id);
            if (!$targetOwner) {
                abort(404);
            }

            if (!$user->isAdmin() && !$user->isKepala() && !$user->canApproveOrEvaluate($targetOwner) && $target->user_id !== $user->id) {
                abort(403, 'Anda tidak memiliki hak akses untuk menghapus target kegiatan pegawai ini.');
            }

            if (!$target->isManagedByLeader($user)) {
                abort(403, 'Anda hanya berhak menghapus target kegiatan dari Tim Kerja yang Anda pimpin.');
            }
        }

        $targetUserId = $target->user_id;
        $bulan = $target->bulan;
        $tahun = $target->tahun;

        // Simpan daftar target Kepala Tim yang menautkan target ini sebelum dihapus
        $affectedLeaderTargets = $target->linkedLeaderTargets()->get();

        // 1. Hapus data realisasi yang terkait langsung dengan target ini
        CkpRealisasi::where('ckp_target_id', $target->id)->delete();

        // 2. Hapus target kegiatan
        $target->delete();

        // Sinkronkan ulang target Kepala Tim yang sebelumnya tertaut ke target ini
        foreach ($affectedLeaderTargets as $lt) {
            $lt->syncRealisasiFromTeam();
        }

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

        if ($currentUser->isStaf()) {
            abort(403, 'Akses ditolak.');
        }

        if (!$currentUser->isAdmin() && !$currentUser->isKepala() && !$currentUser->canApproveOrEvaluate($user) && $user->id !== $currentUser->id) {
            abort(403, 'Akses ditolak.');
        }

        $bulan = (int) $bulan;
        $tahun = (int) $tahun;

        // Hapus target sesuai cakupan tim (Ketua Tim hanya menghapus target timnya sendiri)
        $deleteQuery = CkpTarget::where('user_id', $user->id)
            ->where('bulan', $bulan)
            ->where('tahun', $tahun);

        if ($currentUser->isKasi() && $user->id !== $currentUser->id) {
            $deleteQuery->forLeaderTeams($currentUser);
        }

        $targetIdsToDelete = $deleteQuery->pluck('id');
        if ($targetIdsToDelete->isNotEmpty()) {
            CkpRealisasi::whereIn('ckp_target_id', $targetIdsToDelete)->delete();
            CkpTarget::whereIn('id', $targetIdsToDelete)->delete();
        }

        $hasRemaining = CkpTarget::where('user_id', $user->id)
            ->where('bulan', $bulan)
            ->where('tahun', $tahun)
            ->exists();

        if (!$hasRemaining) {
            CkpRealisasi::where('user_id', $user->id)->where('bulan', $bulan)->where('tahun', $tahun)->delete();
            CkpPenilaian::where('user_id', $user->id)->where('bulan', $bulan)->where('tahun', $tahun)->delete();
            CkpKepatuhan::where('user_id', $user->id)->where('bulan', $bulan)->where('tahun', $tahun)->delete();
        } else {
            CkpTarget::syncPenilaianTargetStatus((int) $user->id, $bulan, $tahun);
            CkpTarget::syncPenilaianRealisasiSummary($user, $bulan, $tahun);
        }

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

        $targetUserId = $user->isStaf() ? $user->id : (int) $request->input('user_id', $user->id);
        $targetStaff = User::findOrFail($targetUserId);

        if (!$user->isStaf() && !$user->isAdmin() && !$user->isKepala() && !$user->canApproveOrEvaluate($targetStaff) && $targetStaff->id !== $user->id) {
            abort(403, 'Akses ditolak.');
        }

        $bulan = (int) $request->input('bulan');
        $tahun = (int) $request->input('tahun');

        $targetsQuery = CkpTarget::where('user_id', $targetStaff->id)
            ->where('bulan', $bulan)
            ->where('tahun', $tahun);

        if ($user->isKasi() && $targetStaff->id !== $user->id) {
            $targetsQuery->forLeaderTeams($user);
        } elseif ($user->isStaf()) {
            $targetsQuery->where('status', '!=', 'disetujui');
        }

        $targets = $targetsQuery->get();

        if ($targets->isEmpty()) {
            return back()->with('warning', 'Tidak ada target kegiatan yang dapat diproses pada bulan ini.');
        }

        $newStatus = $user->isStaf() ? 'diajukan' : 'disetujui';
        CkpTarget::whereIn('id', $targets->pluck('id'))->update(['status' => $newStatus]);

        CkpTarget::syncPenilaianTargetStatus((int) $targetStaff->id, $bulan, $tahun, $user->isStaf() ? null : $user->id);

        $msg = $user->isStaf()
            ? 'Target CKP-T bulan ini berhasil diajukan ke Ketua Tim untuk disetujui.'
            : 'Target CKP-T untuk ' . $targetStaff->name . ' berhasil disetujui / ditetapkan.';

        return redirect()->route('ckp.target.index', [
            'user_id' => $targetStaff->id,
            'bulan' => $bulan,
            'tahun' => $tahun
        ])->with('success', $msg);
    }

    /**
     * Tautkan target kegiatan Kepala Tim ke target kegiatan anggota timnya (khusus oleh Kepala Tim itu sendiri)
     */
    public function linkTim(Request $request, CkpTarget $target)
    {
        $user = Auth::user();

        if (!$user->isKasi() || (int) $target->user_id !== (int) $user->id) {
            abort(403, 'Hanya Kepala Tim pemilik target yang dapat memilih sumber target kegiatan anggota timnya.');
        }

        $penilaian = CkpPenilaian::where('user_id', $user->id)
            ->where('bulan', $target->bulan)
            ->where('tahun', $target->tahun)
            ->first();

        if ($penilaian && $penilaian->status_realisasi === 'disetujui') {
            return back()->with('error', 'Realisasi CKP-R bulan ini sudah disetujui atasan sehingga pilihan target tim tidak dapat diubah.');
        }

        $validated = $request->validate([
            'team_activity_keys' => ['nullable', 'array'],
            'team_activity_keys.*' => ['string'],
        ]);

        $requestedKeys = collect($validated['team_activity_keys'] ?? [])
            ->filter()
            ->unique()
            ->values()
            ->all();

        $picker = CkpTarget::buildTeamActivityPickerData($user, (int) $target->bulan, (int) $target->tahun);
        $validGroups = collect($picker['groups'])->keyBy('key');

        $selectedGroups = [];
        foreach ($requestedKeys as $key) {
            if ($validGroups->has($key)) {
                $selectedGroups[] = $validGroups->get($key);
            }
        }

        DB::transaction(function () use ($target, $selectedGroups) {
            $target->teamLinkRules()->delete();
            foreach ($selectedGroups as $g) {
                $target->teamLinkRules()->create([
                    'tim_kerja_id' => $g['tim_kerja_id'],
                    'uraian_kegiatan' => $g['uraian_kegiatan'],
                ]);
            }
            // Bersihkan tautan per-individu lama agar menggunakan aturan berbasis Tim & Nama Kegiatan
            $target->linkedMemberTargets()->sync([]);
        });

        $target->refresh();

        if (count($selectedGroups) > 0) {
            $target->syncRealisasiFromTeam();
            $totalAnggota = collect($selectedGroups)->sum('member_count');
            $msg = 'Target "' . \Illuminate\Support\Str::limit($target->uraian_kegiatan, 45) . '" berhasil ditautkan ke ' . count($selectedGroups) . ' kegiatan tim (mencakup ' . $totalAnggota . ' target anggota saat ini).';
        } else {
            $msg = 'Tautan target tim untuk "' . \Illuminate\Support\Str::limit($target->uraian_kegiatan, 45) . '" dikosongkan (kembali ke input manual).';
        }

        if ($request->input('redirect_to') === 'realisasi') {
            return redirect()->route('ckp.realisasi.index', [
                'bulan' => $target->bulan,
                'tahun' => $target->tahun,
            ])->with('success', $msg);
        }

        return redirect()->route('ckp.target.index', [
            'user_id' => $target->user_id,
            'bulan' => $target->bulan,
            'tahun' => $target->tahun,
        ])->with('success', $msg);
    }
}
