<?php

namespace App\Http\Controllers;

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
            // Kasi tetap dapat melihat dan membuat SKP untuk dirinya sendiri
            $allUsers = collect([$user])->merge($subordinates);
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

        $skps = SkpTahunan::with(['masterKegiatan', 'approver'])
            ->where('user_id', $targetUser->id)
            ->where('tahun', $tahun)
            ->get();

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

        // Cek apakah atasan (Kasi atau Kepala) sedang melihat SKP pegawai bawahan
        $isViewingSubordinate = ($user->id !== $targetUser->id);
        $hideDataForSupervisor = false;

        if ($isViewingSubordinate && ($user->isKasi() || $user->isKepala())) {
            // Sebelum staf mengajukan (status belum diajukan/disetujui), jangan munculkan datanya di halaman atasan
            if (!in_array($skpStatus, ['diajukan', 'disetujui'])) {
                $hideDataForSupervisor = true;
                $skps = collect();
                $sumAk = 0.0;
            }
        }

        // Siapa yang boleh menyetujui (Approve SKP)?
        // Atasan hanya boleh menyetujui jika SKP sudah diajukan oleh pegawai dan data tidak disembunyikan
        $canApprove = false;
        if (!$hideDataForSupervisor && $skps->isNotEmpty()) {
            if ($user->isAdmin() || $user->isKepala()) {
                $canApprove = ($user->id !== $targetUser->id);
            } elseif ($user->isKasi()) {
                $canApprove = $user->canApproveOrEvaluate($targetUser);
            }
        }

        // Siapa yang boleh menambah / mengubah SKP?
        // Pegawai pemilik SKP jika belum disetujui/diajukan, atau Atasan (Kepala / Admin) untuk membina target bawahan
        $canAdd = false;
        if ($user->id === $targetUser->id && !$user->isKepala() && $skpStatus !== 'disetujui' && $skpStatus !== 'diajukan') {
            $canAdd = true;
        } elseif (($user->isAdmin() || $user->isKepala()) && $skpStatus !== 'disetujui') {
            $canAdd = true;
        }

        // Jenjang jabatan fungsional targetUser untuk auto-kalkulasi Angka Kredit resmi
        $jenjangKode = $targetUser->jabatanFungsional?->kode;

        // Ambil daftar Master Kegiatan yang sudah di-resolve Angka Kredit sesuai jenjang targetUser
        $masterKegiatans = MasterKegiatan::orderBy('nama_kegiatan', 'asc')->get()->map(function ($keg) use ($jenjangKode) {
            $keg->angka_kredit_jenjang = $keg->getAngkaKreditForJenjang($jenjangKode);
            return $keg;
        });

        $arrayTahun = range(2017, max(2030, (int)date('Y') + 1));

        return view('skp.index', compact(
            'skps',
            'targetUser',
            'tahun',
            'allUsers',
            'arrayTahun',
            'masterKegiatans',
            'sumAk',
            'skpStatus',
            'canApprove',
            'canAdd',
            'approver',
            'approvedAt',
            'catatanApproval',
            'pendingUserIds',
            'hideDataForSupervisor',
            'filterPegawai'
        ));
    }

    public function store(Request $request)
    {
        $user = Auth::user();

        $userId = $request->input('user_id', $user->id);
        $targetUser = User::find($userId) ?? $user;

        // Kepala BPS tidak menginput SKP untuk dirinya sendiri di sistem ini
        if ($user->isKepala() && $user->id === $targetUser->id) {
            return back()->with('error', 'Kepala BPS tidak menginput SKP individu di sistem ini.');
        }

        // Pegawai menyusun SKP masing-masing sebelum diajukan ke atasan, atau ditambahkan langsung oleh Atasan (Kepala / Admin)
        if ($user->id !== $targetUser->id && !$user->isAdmin() && !$user->isKepala()) {
            return back()->with('error', 'Pegawai menyusun SKP masing-masing sebelum diajukan ke atasan.');
        }

        $isApproved = SkpTahunan::where('user_id', $targetUser->id)->where('tahun', $request->tahun)->where('status', 'disetujui')->exists();
        if ($isApproved) {
            return back()->with('error', 'SKP tahun ' . $request->tahun . ' telah disetujui. Batalkan persetujuan terlebih dahulu sebelum menambah butir baru.');
        }

        $request->validate([
            'tahun' => 'required|integer',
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

        SkpTahunan::create([
            'user_id' => $targetUser->id,
            'tahun' => $request->tahun,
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
            'status' => 'draft',
        ]);

        return back()->with('success', 'Sasaran Kinerja Pegawai (SKP) tahunan berhasil ditambahkan.');
    }

    public function update(Request $request, SkpTahunan $skp)
    {
        $user = Auth::user();

        if ($user->id !== $skp->user_id && !$user->isAdmin() && !$user->isKepala()) {
            abort(403, 'Anda tidak berhak mengubah butir SKP pegawai lain.');
        }

        if ($skp->status === 'disetujui') {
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

        if ($user->id !== $skp->user_id && !$user->isAdmin() && !$user->isKepala()) {
            abort(403, 'Anda tidak berhak menghapus butir SKP pegawai lain.');
        }

        if ($skp->status === 'disetujui') {
            return back()->with('error', 'Item SKP ini sudah disetujui dan tidak dapat dihapus.');
        }

        $skp->delete();
        return back()->with('success', 'Item SKP berhasil dihapus.');
    }

    /**
     * Staf mengajukan SKP Tahunan ke Atasan Penilai
     */
    public function ajukan(Request $request)
    {
        $user = Auth::user();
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
