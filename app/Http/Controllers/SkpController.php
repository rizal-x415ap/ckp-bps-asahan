<?php

namespace App\Http\Controllers;

use App\Models\CkpTarget;
use App\Models\MasterKegiatan;
use App\Models\SkpTahunan;
use App\Models\TimKerja;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class SkpController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();
        $tahun = (int) $request->input('tahun', date('Y'));
        $filterPegawai = $request->input('filter_pegawai', $user->isKepala() ? 'kasi' : 'semua');

        // Daftar pilihan pegawai untuk Kepala, Kasi, dan Admin
        if ($user->isKasi()) {
            $subordinates = User::subordinatesFor($user)->orderBy('name', 'asc')->get();
            // Kasi tetap dapat melihat dan membuat SKP untuk dirinya sendiri maupun anggotanya
            $allUsers = collect([$user])->merge($subordinates);
            $filterPegawai = null;
        } elseif ($user->isStaf()) {
            $allUsers = collect([$user]);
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

        // Ambil daftar user_id yang memiliki target SKP berstatus 'diajukan' pada tahun ini (memerlukan persetujuan)
        $pendingUserIds = SkpTahunan::where('tahun', $tahun)
            ->where('status', 'diajukan')
            ->whereIn('user_id', $allUsers->pluck('id'))
            ->distinct()
            ->pluck('user_id')
            ->toArray();

        // Tentukan targetUser
        if ($user->isKepala()) {
            if ($request->has('user_id') && $allUsers->contains('id', (int) $request->input('user_id'))) {
                $targetUser = $allUsers->firstWhere('id', (int) $request->input('user_id'));
            } else {
                $pendingFirst = $allUsers->whereIn('id', $pendingUserIds)->where('role', '!=', 'kepala')->first();
                $firstPegawai = $allUsers->where('role', '!=', 'kepala')->first() ?: $allUsers->first();
                $targetUser = $pendingFirst ?: ($firstPegawai ?: $user);
            }
        } elseif ($user->isKasi()) {
            if ($request->has('user_id') && $allUsers->contains('id', (int) $request->input('user_id'))) {
                $targetUser = $allUsers->firstWhere('id', (int) $request->input('user_id'));
            } else {
                // Default ke diri Kasi itu sendiri agar Kasi bisa langsung menyusun / melihat SKP sendiri
                $targetUser = $user;
            }
        } else {
            $selectedUserId = $request->input('user_id', $user->id);
            $targetUser = User::find($selectedUserId) ?? $user;
        }

        $targetUser->loadMissing(['pegawai.jabatanFungsional', 'pegawai.golongan']);

        $skpsQuery = SkpTahunan::with(['timKerja', 'masterKegiatan', 'approver'])
            ->where('user_id', $targetUser->id)
            ->where('tahun', $tahun);

        if ($user->isKasi() && $user->id !== $targetUser->id) {
            $ledIds = CkpTarget::getLedTeamIdsForLeader($user);
            if (empty($ledIds)) {
                $skpsQuery->whereRaw('1 = 0');
            } else {
                $skpsQuery->whereIn('tim_kerja_id', $ledIds);
            }
        }

        $skps = $skpsQuery->get();

        $sumAk = (float) $skps->sum(function ($s) {
            return $s->angka_kredit * $s->target_kuantitas;
        });

        // Tentukan status SKP tahunan targetUser
        $skpStatus = 'draft';
        if ($skps->isEmpty()) {
            $skpStatus = 'belum_ada';
        } else {
            $distinctStatuses = $skps->pluck('status')->filter()->unique();
            if ($distinctStatuses->count() === 1 && $distinctStatuses->first() === 'disetujui') {
                $skpStatus = 'disetujui';
            } elseif ($distinctStatuses->contains('diajukan')) {
                $skpStatus = 'diajukan';
            } elseif ($distinctStatuses->contains('ditolak')) {
                $skpStatus = 'ditolak';
            } else {
                $skpStatus = 'draft';
            }
        }

        $approver = $skps->whereNotNull('approved_by')->first()?->approver;
        $approvedAt = $skps->whereNotNull('approved_at')->first()?->approved_at;
        $catatanApproval = $skps->whereNotNull('catatan_approval')->first()?->catatan_approval;

        // Cek apakah Kepala sedang melihat SKP pegawai yang belum diajukan/disetujui
        $isViewingSubordinate = ($user->id !== $targetUser->id);
        $hideDataForSupervisor = false;

        if ($isViewingSubordinate && $user->isKepala()) {
            // Sebelum Ketua Tim mengajukan (status belum diajukan/disetujui), jangan munculkan datanya di halaman Kepala
            if (!in_array($skpStatus, ['diajukan', 'disetujui'])) {
                $hideDataForSupervisor = true;
                $skps = collect();
                $sumAk = 0.0;
            }
        }

        // Siapa yang boleh menyetujui (Approve SKP)?
        // Kepala BPS / Admin menyetujui SKP yang diajukan oleh Ketua Tim
        $canApprove = false;
        if (!$hideDataForSupervisor && $skps->isNotEmpty()) {
            if ($user->isAdmin() || $user->isKepala()) {
                $canApprove = ($user->id !== $targetUser->id);
            } elseif ($user->isKasi() && $user->id !== $targetUser->id) {
                $canApprove = $user->canApproveOrEvaluate($targetUser);
            }
        }

        // Siapa yang boleh menambah / mengubah SKP?
        // Anggota Tim (staf) hanya read-only; Ketua Tim mengisi SKP anggotanya & SKP dirinya sendiri
        $canAdd = false;
        if ($user->isStaf()) {
            $canAdd = false;
        } elseif ($user->isKasi()) {
            if ($user->id === $targetUser->id) {
                $canAdd = ($skpStatus !== 'disetujui' && $skpStatus !== 'diajukan');
            } elseif ($user->canApproveOrEvaluate($targetUser)) {
                $canAdd = true;
            }
        } elseif (($user->isAdmin() || $user->isKepala()) && $skpStatus !== 'disetujui') {
            $canAdd = true;
        }

        // Daftar Tim Kerja untuk dipilih saat Ketua Tim / Kepala membuat SKP
        if ($user->isKasi()) {
            $assignableTeams = ($user->id === $targetUser->id)
                ? CkpTarget::getLedTeamsForLeader($user)
                : CkpTarget::getSharedLedTeamsWithMember($user, $targetUser);
        } else {
            $assignableTeams = TimKerja::active()
                ->orderBy('urutan', 'asc')
                ->orderBy('nama_tim', 'asc')
                ->get();
        }

        // Ambil daftar awal ringkas Master Kegiatan (maks 25 kegiatan)
        // Pencarian penuh 4.500+ kegiatan dilakukan via AJAX agar halaman tetap ringan & cepat
        $masterKegiatans = MasterKegiatan::searchForPicker('', $targetUser, (int) $tahun, 'skp', 25);
        $totalMasterKegiatan = MasterKegiatan::count();

        $arrayTahun = CkpTarget::getAvailableYears();

        return view('skp.index', compact(
            'skps',
            'targetUser',
            'tahun',
            'allUsers',
            'arrayTahun',
            'masterKegiatans',
            'totalMasterKegiatan',
            'sumAk',
            'skpStatus',
            'canApprove',
            'canAdd',
            'approver',
            'approvedAt',
            'catatanApproval',
            'pendingUserIds',
            'hideDataForSupervisor',
            'filterPegawai',
            'assignableTeams'
        ));
    }

    public function store(Request $request)
    {
        $user = Auth::user();

        if ($user->isStaf()) {
            abort(403, 'Anggota Tim tidak dapat mengisi SKP sendiri. SKP ditetapkan oleh Ketua Tim.');
        }

        $userId = $request->input('user_id', $user->id);
        $targetUser = User::find($userId) ?? $user;

        // Kepala BPS tidak menginput SKP untuk dirinya sendiri di sistem ini
        if ($user->isKepala() && $user->id === $targetUser->id) {
            return back()->with('error', 'Kepala BPS tidak menginput SKP individu di sistem ini.');
        }

        $isKasiForMember = $user->isKasi() && $user->id !== $targetUser->id;
        if ($user->id !== $targetUser->id && !$user->isAdmin() && !$user->isKepala() && !($isKasiForMember && $user->canApproveOrEvaluate($targetUser))) {
            abort(403, 'Anda tidak memiliki hak akses untuk mengisi SKP pegawai ini.');
        }

        if (!$isKasiForMember) {
            $isApproved = SkpTahunan::where('user_id', $targetUser->id)->where('tahun', $request->tahun)->where('status', 'disetujui')->exists();
            if ($isApproved) {
                return back()->with('error', 'SKP tahun ' . $request->tahun . ' telah disetujui. Batalkan persetujuan terlebih dahulu sebelum menambah butir baru.');
            }
        }

        $request->validate([
            'tahun' => 'required|integer',
            'tim_kerja_id' => 'nullable|integer|exists:tim_kerjas,id',
            'target_kuantitas' => 'required|numeric|min:0.01',
            'target_kualitas' => 'required|numeric|min:0|max:100',
            'target_waktu' => 'required|integer|min:1|max:12',
            'satuan_waktu' => 'nullable|string|max:20',
            'target_biaya' => 'nullable|numeric|min:0',
            'master_kegiatan_id' => 'nullable|exists:master_kegiatan,id',
            'kegiatan_tugas_jabatan' => 'required_without:master_kegiatan_id|nullable|string',
            'satuan_kuantitas' => 'nullable|string|max:50',
            'angka_kredit' => 'nullable|numeric|min:0',
            'kode_kegiatan' => 'nullable|string|max:50',
            'tgl_skp' => 'nullable|date',
        ]);

        // Tentukan tim_kerja_id & validasi kepemilikan tim untuk Ketua Tim
        $timKerjaId = null;
        if ($user->isKasi()) {
            $ledIds = CkpTarget::getLedTeamIdsForLeader($user);
            if ($request->filled('tim_kerja_id')) {
                $reqTimId = (int) $request->input('tim_kerja_id');
                if (!in_array($reqTimId, $ledIds, true)) {
                    abort(403, 'Anda hanya berhak menetapkan SKP untuk Tim Kerja yang Anda pimpin.');
                }
                $timKerjaId = $reqTimId;
            } else {
                $sharedTeams = ($targetUser->id === $user->id)
                    ? CkpTarget::getLedTeamsForLeader($user)
                    : CkpTarget::getSharedLedTeamsWithMember($user, $targetUser);
                $timKerjaId = $sharedTeams->first()?->id ? (int) $sharedTeams->first()->id : ($ledIds[0] ?? null);
            }
        } else {
            $timKerjaId = $request->filled('tim_kerja_id') ? (int) $request->input('tim_kerja_id') : null;
        }

        $kegiatan = $request->kegiatan_tugas_jabatan;
        $satuan = $request->satuan_kuantitas ?: 'Dokumen';
        $ak = (float) ($request->angka_kredit ?? 0.0000);
        $kode = $request->kode_kegiatan;

        // Jika memilih dari Master Kegiatan, ambil data resmi (nama, satuan, kode butir, AK jenjang)
        if ($request->filled('master_kegiatan_id')) {
            $master = MasterKegiatan::find($request->master_kegiatan_id);
            if ($master) {
                $kegiatan = $kegiatan ?: $master->nama_kegiatan;
                $satuan = $request->satuan_kuantitas ?: ($master->satuan ?: 'Dokumen');
                $kode = $kode ?: $master->kode_kegiatan;
                $jenjangKode = $targetUser->jabatanFungsional?->kode;
                $ak = $master->getAngkaKreditForJenjang($jenjangKode);
            }
        }

        $tglSkp = $request->tgl_skp ?: date("{$request->tahun}-01-02");

        $guardKey = 'skp_store_guard_' . $user->id . '_' . md5(json_encode([
            'target_user_id' => $targetUser->id,
            'tahun' => (int) $request->tahun,
            'tim_kerja_id' => $timKerjaId,
            'master_kegiatan_id' => $request->master_kegiatan_id,
            'kegiatan' => $kegiatan,
            'target_kuantitas' => (string) $request->target_kuantitas,
        ]));
        if (!\Illuminate\Support\Facades\Cache::add($guardKey, 1, now()->addSeconds(4))) {
            return back()->with('success', 'Sasaran Kinerja Pegawai (SKP) tahunan berhasil ditambahkan.');
        }

        SkpTahunan::create([
            'user_id' => $targetUser->id,
            'tahun' => $request->tahun,
            'tim_kerja_id' => $timKerjaId,
            'created_by' => $user->id,
            'master_kegiatan_id' => $request->master_kegiatan_id,
            'kode_kegiatan' => $kode,
            'kegiatan_tugas_jabatan' => $kegiatan,
            'angka_kredit' => $ak,
            'target_kuantitas' => $request->target_kuantitas,
            'satuan_kuantitas' => $satuan,
            'target_kualitas' => $request->target_kualitas,
            'target_waktu' => $request->target_waktu,
            'satuan_waktu' => $request->input('satuan_waktu', 'Bulan'),
            'target_biaya' => $request->input('target_biaya', 0),
            'tgl_skp' => $tglSkp,
            'status' => $isKasiForMember ? 'disetujui' : 'draft',
            'approved_by' => $isKasiForMember ? $user->id : null,
            'approved_at' => $isKasiForMember ? now() : null,
        ]);

        return back()->with('success', 'Sasaran Kinerja Pegawai (SKP) tahunan berhasil ditambahkan.');
    }

    public function update(Request $request, SkpTahunan $skp)
    {
        $user = Auth::user();

        if ($user->isStaf()) {
            abort(403, 'Anggota Tim tidak dapat mengubah butir SKP.');
        }

        if ($user->isKasi()) {
            $isOwnEditable = ((int) $skp->user_id === (int) $user->id && $skp->status !== 'disetujui');
            $ledIds = CkpTarget::getLedTeamIdsForLeader($user);
            $isLedMemberItem = ($skp->tim_kerja_id !== null && in_array((int) $skp->tim_kerja_id, $ledIds, true));
            if (!$isOwnEditable && !$isLedMemberItem) {
                abort(403, 'Anda tidak berhak mengubah butir SKP ini.');
            }
        } elseif (!$user->isAdmin() && !$user->isKepala()) {
            abort(403, 'Anda tidak berhak mengubah butir SKP pegawai lain.');
        }

        if ($skp->status === 'disetujui' && !($user->isKasi() && (int) $skp->user_id !== (int) $user->id)) {
            return back()->with('error', 'Item SKP ini sudah disetujui dan tidak dapat diubah.');
        }

        $request->validate([
            'kegiatan_tugas_jabatan' => 'required|string',
            'target_kuantitas' => 'required|numeric|min:0.01',
            'satuan_kuantitas' => 'required|string|max:50',
            'angka_kredit' => 'nullable|numeric|min:0',
            'target_kualitas' => 'required|numeric|min:0|max:100',
            'target_waktu' => 'required|integer|min:1|max:12',
            'satuan_waktu' => 'nullable|string|max:20',
            'target_biaya' => 'nullable|numeric|min:0',
            'kode_kegiatan' => 'nullable|string|max:50',
        ]);

        $skp->update([
            'kegiatan_tugas_jabatan' => $request->kegiatan_tugas_jabatan,
            'target_kuantitas' => $request->target_kuantitas,
            'satuan_kuantitas' => $request->satuan_kuantitas,
            'angka_kredit' => $request->angka_kredit ?? $skp->angka_kredit,
            'target_kualitas' => $request->target_kualitas,
            'target_waktu' => $request->target_waktu,
            'satuan_waktu' => $request->input('satuan_waktu', $skp->satuan_waktu),
            'target_biaya' => $request->input('target_biaya', 0),
            'kode_kegiatan' => $request->kode_kegiatan ?? $skp->kode_kegiatan,
        ]);

        return back()->with('success', 'Sasaran Kinerja Pegawai (SKP) berhasil diperbarui.');
    }

    public function destroy(SkpTahunan $skp)
    {
        $user = Auth::user();

        if ($user->isStaf()) {
            abort(403, 'Anggota Tim tidak dapat menghapus butir SKP.');
        }

        if ($user->isKasi()) {
            $isOwnEditable = ((int) $skp->user_id === (int) $user->id && $skp->status !== 'disetujui');
            $ledIds = CkpTarget::getLedTeamIdsForLeader($user);
            $isLedMemberItem = ($skp->tim_kerja_id !== null && in_array((int) $skp->tim_kerja_id, $ledIds, true));
            if (!$isOwnEditable && !$isLedMemberItem) {
                abort(403, 'Anda tidak berhak menghapus butir SKP ini.');
            }
        } elseif (!$user->isAdmin() && !$user->isKepala()) {
            abort(403, 'Anda tidak berhak menghapus butir SKP pegawai lain.');
        }

        if ($skp->status === 'disetujui' && !($user->isKasi() && (int) $skp->user_id !== (int) $user->id)) {
            return back()->with('error', 'Item SKP ini sudah disetujui dan tidak dapat dihapus.');
        }

        $skp->delete();
        return back()->with('success', 'Item SKP berhasil dihapus.');
    }

    /**
     * Ketua Tim mengajukan SKP Tahunannya sendiri ke Kepala BPS
     */
    public function ajukan(Request $request)
    {
        $user = Auth::user();

        if ($user->isStaf()) {
            abort(403, 'Anggota Tim tidak dapat mengajukan SKP.');
        }
        $tahun = (int) $request->input('tahun', date('Y'));

        $count = SkpTahunan::where('user_id', $user->id)
            ->where('tahun', $tahun)
            ->count();

        if ($count === 0) {
            return back()->with('error', 'Belum ada target kegiatan SKP untuk diajukan.');
        }

        SkpTahunan::where('user_id', $user->id)
            ->where('tahun', $tahun)
            ->update([
                'status' => 'diajukan',
                'catatan_approval' => null,
            ]);

        return back()->with('success', 'Sasaran Kinerja Pegawai (SKP) tahun ' . $tahun . ' berhasil diajukan ke atasan penilai.');
    }

    /**
     * Kepala BPS atau Kasi menyetujui (Approve) SKP Pegawai
     */
    public function approve(Request $request)
    {
        $currentUser = Auth::user();
        $tahun = (int) $request->input('tahun', date('Y'));
        $targetUser = User::findOrFail($request->input('user_id'));

        $authorized = false;
        if ($currentUser->isAdmin() || $currentUser->isKepala()) {
            $authorized = ($currentUser->id !== $targetUser->id);
        } elseif ($currentUser->isKasi()) {
            $authorized = $currentUser->canApproveOrEvaluate($targetUser);
        }

        if (!$authorized) {
            abort(403, 'Anda tidak memiliki hak untuk menyetujui SKP pegawai ini.');
        }

        $count = SkpTahunan::where('user_id', $targetUser->id)
            ->where('tahun', $tahun)
            ->count();

        if ($count === 0) {
            return back()->with('error', 'Pegawai bersangkutan belum memiliki butir target SKP di tahun ' . $tahun . '.');
        }

        SkpTahunan::where('user_id', $targetUser->id)
            ->where('tahun', $tahun)
            ->update([
                'status' => 'disetujui',
                'approved_by' => $currentUser->id,
                'approved_at' => now(),
                'catatan_approval' => $request->input('catatan_approval'),
            ]);

        return back()->with('success', 'Sasaran Kinerja Pegawai (SKP) ' . $targetUser->nama_lengkap . ' tahun ' . $tahun . ' berhasil disetujui.');
    }

    /**
     * Kepala BPS atau Kasi menolak / meminta revisi SKP Pegawai
     */
    public function reject(Request $request)
    {
        $currentUser = Auth::user();
        $tahun = (int) $request->input('tahun', date('Y'));
        $targetUser = User::findOrFail($request->input('user_id'));

        $authorized = false;
        if ($currentUser->isAdmin() || $currentUser->isKepala()) {
            $authorized = ($currentUser->id !== $targetUser->id);
        } elseif ($currentUser->isKasi()) {
            $authorized = $currentUser->canApproveOrEvaluate($targetUser);
        }

        if (!$authorized) {
            abort(403, 'Anda tidak memiliki hak untuk menolak / mengembalikan SKP pegawai ini.');
        }

        $request->validate([
            'catatan_approval' => 'required|string|max:500',
        ]);

        SkpTahunan::where('user_id', $targetUser->id)
            ->where('tahun', $tahun)
            ->update([
                'status' => 'ditolak',
                'approved_by' => $currentUser->id,
                'approved_at' => now(),
                'catatan_approval' => $request->input('catatan_approval'),
            ]);

        return back()->with('info', 'SKP ' . $targetUser->nama_lengkap . ' tahun ' . $tahun . ' dikembalikan untuk revisi / perbaikan.');
    }

    /**
     * Kepala BPS atau Kasi membatalkan persetujuan SKP Pegawai
     */
    public function batalApprove(Request $request)
    {
        $currentUser = Auth::user();
        $tahun = (int) $request->input('tahun', date('Y'));
        $targetUser = User::findOrFail($request->input('user_id'));

        $authorized = false;
        if ($currentUser->isAdmin() || $currentUser->isKepala()) {
            $authorized = ($currentUser->id !== $targetUser->id);
        } elseif ($currentUser->isKasi()) {
            $authorized = $currentUser->canApproveOrEvaluate($targetUser);
        }

        if (!$authorized) {
            abort(403, 'Anda tidak memiliki hak untuk membatalkan persetujuan SKP pegawai ini.');
        }

        SkpTahunan::where('user_id', $targetUser->id)
            ->where('tahun', $tahun)
            ->update([
                'status' => 'draft',
                'approved_by' => null,
                'approved_at' => null,
                'catatan_approval' => null,
            ]);

        return back()->with('success', 'Persetujuan SKP ' . $targetUser->nama_lengkap . ' tahun ' . $tahun . ' berhasil dibatalkan. Pegawai kini dapat memperbaiki target SKP.');
    }
}
