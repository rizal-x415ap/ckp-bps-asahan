<?php

namespace App\Http\Controllers;

use App\Models\CkpKepatuhan;
use App\Models\CkpPenilaian;
use App\Models\CkpTarget;
use App\Models\MasterKepatuhan;
use App\Models\TimKerja;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class KepatuhanController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();
        $bulan = (int) $request->input('bulan', date('n'));
        $tahun = (int) $request->input('tahun', date('Y'));

        // Filter pegawai untuk role kepala: default auto-select 'kasi' (Kepala Tim)
        $filterPegawai = $request->input('filter_pegawai', $user->isKepala() ? 'kasi' : 'semua');

        $query = User::whereHas('pegawai')
            ->where('id', '!=', $user->id)
            ->orderBy('name', 'asc');

        if ($user->isKasi()) {
            $query->where('role', '!=', 'kepala');
            $filterPegawai = null;
        } else {
            // Admin dan Kepala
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
        }

        $subordinats = $query->get();

        $selectedPegawaiId = $request->input('user_id');
        if ($selectedPegawaiId && $subordinats->contains('id', (int) $selectedPegawaiId)) {
            $targetUser = $subordinats->firstWhere('id', (int) $selectedPegawaiId);
        } else {
            $targetUser = $subordinats->first() ?? $user;
        }

        $masterKepatuhans = MasterKepatuhan::all();

        // Pastikan entri bulanan dibuat jika belum ada
        if ($targetUser && $targetUser->id) {
            foreach ($masterKepatuhans as $mk) {
                CkpKepatuhan::firstOrCreate(
                    [
                        'user_id' => $targetUser->id,
                        'master_kepatuhan_id' => $mk->id,
                        'bulan' => $bulan,
                        'tahun' => $tahun,
                    ],
                    [
                        'target' => 20,
                        'realisasi' => 0,
                        'status' => '0',
                        'creator_id' => $user->id,
                    ]
                );
            }
        }

        $kepatuhans = CkpKepatuhan::where('user_id', $targetUser->id)
            ->where('bulan', $bulan)
            ->where('tahun', $tahun)
            ->with('masterKepatuhan')
            ->get();

        $bulanNames = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
        ];
        $arrayTahun = range(2017, max(2030, (int)date('Y') + 1));

        return view('kepatuhan.index', compact(
            'kepatuhans',
            'targetUser',
            'subordinats',
            'bulan',
            'tahun',
            'bulanNames',
            'arrayTahun',
            'filterPegawai'
        ));
    }

    public function storeOrUpdate(Request $request)
    {
        $user = Auth::user();
        $targetUserId = (int) $request->input('user_id');
        $bulan = (int) $request->input('bulan', date('n'));
        $tahun = (int) $request->input('tahun', date('Y'));
        $items = $request->input('items', []);
        $action = $request->input('action', 'setujui');
        // Status hanya '1' (Disetujui) atau '0' (Pending). Otomatis pending jika action=pending, otomatis disetujui jika dinilai.
        $targetStatus = ($action === 'pending') ? '0' : '1';
        $affectedMonths = [];

        foreach ($items as $id => $data) {
            $kepatuhan = CkpKepatuhan::find($id);
            if ($kepatuhan) {
                $kepatuhan->update([
                    'target' => (int) ($data['target'] ?? $kepatuhan->target),
                    'realisasi' => (int) ($data['realisasi'] ?? $kepatuhan->realisasi),
                    'status' => $targetStatus,
                    'creator_id' => $user->id,
                ]);

                $key = $kepatuhan->user_id . '_' . $kepatuhan->bulan . '_' . $kepatuhan->tahun;
                $affectedMonths[$key] = [
                    'user_id' => $kepatuhan->user_id,
                    'bulan' => $kepatuhan->bulan,
                    'tahun' => $kepatuhan->tahun,
                ];
            }
        }

        // Sinkronisasi penilaian capaian kepatuhan & capaian kinerja jika sudah ada penilaian
        foreach ($affectedMonths as $m) {
            $allKep = CkpKepatuhan::where('user_id', $m['user_id'])
                ->where('bulan', $m['bulan'])
                ->where('tahun', $m['tahun'])
                ->get();

            $totalPersenKepatuhan = 0.0;
            foreach ($allKep as $k) {
                $tKep = (float) $k->target;
                $rKep = (float) $k->realisasi;
                $totalPersenKepatuhan += ($tKep > 0 ? min(100.0, ($rKep / $tKep) * 100) : 100.0);
            }
            $avgKepatuhan = $allKep->count() > 0 ? ($totalPersenKepatuhan / $allKep->count()) : 100.0;

            // Pastikan CkpPenilaian ada dan tersinkron
            $penilaian = CkpPenilaian::firstOrCreate(
                ['user_id' => $m['user_id'], 'bulan' => $m['bulan'], 'tahun' => $m['tahun']],
                ['status_target' => 'draft', 'status_realisasi' => 'draft']
            );

            $penilaian->capaian_kepatuhan = round($avgKepatuhan, 2);

            if ($penilaian->status_realisasi === 'disetujui') {
                $targets = CkpTarget::where('user_id', $m['user_id'])
                    ->where('bulan', $m['bulan'])
                    ->where('tahun', $m['tahun'])
                    ->with(['realisasi', 'masterKegiatan'])
                    ->get();

                $persenQty = [];
                $totalAkTarget = 0.0;
                $totalAkRiil = 0.0;

                foreach ($targets as $t) {
                    $tq = (float) $t->target_kuantitas;
                    $rq = (float) ($t->realisasi?->realisasi_kuantitas ?? 0);
                    if ($tq > 0) {
                        $persenQty[] = min(100.0, ($rq / $tq) * 100);
                    }

                    $akTarget = (float) $t->angka_kredit;
                    if ($akTarget <= 0 && $t->masterKegiatan) {
                        $akTarget = $t->masterKegiatan->getAngkaKreditForJenjang($penilaian->user?->jabatanFungsional?->kode);
                    }
                    $totalAkTarget += $akTarget;

                    if ($t->realisasi) {
                        $akRiil = $t->realisasi->angka_kredit_riil !== null
                            ? (float) $t->realisasi->angka_kredit_riil
                            : ($tq > 0 ? round(($rq / $tq) * $akTarget, 4) : 0.0);
                        $totalAkRiil += $akRiil;
                    }
                }

                $avgQty = count($persenQty) > 0 ? (array_sum($persenQty) / count($persenQty)) : 0.0;
                $avgKual = (float) $penilaian->rata_kualitas;

                // Beban Kerja Proporsional (Maksimal 20 Poin): (Total AK Realisasi / Total AK Target) * 20
                $bebanKerja = $totalAkTarget > 0 
                    ? round(min(20.0, max(0.0, ($totalAkRiil / $totalAkTarget) * 20.0)), 2) 
                    : 0.0;

                $kepatuhanPoin = 0.10 * $avgKepatuhan;
                $penilaian->capaian_kinerja = round((0.35 * $avgQty) + (0.35 * $avgKual) + $bebanKerja + $kepatuhanPoin, 2);
                $penilaian->total_angka_kredit = $totalAkRiil;
            }

            $penilaian->save();
        }

        $redirectParams = [
            'bulan' => $bulan,
            'tahun' => $tahun,
        ];
        if ($targetUserId > 0) {
            $redirectParams['user_id'] = $targetUserId;
        }
        if ($request->has('filter_pegawai')) {
            $redirectParams['filter_pegawai'] = $request->input('filter_pegawai');
        }

        $successMessage = ($targetStatus === '1')
            ? 'Data kepatuhan pegawai berhasil dinilai dan disetujui.'
            : 'Status kepatuhan pegawai berhasil diubah menjadi Pending.';

        return redirect()->route('ckp.kepatuhan.index', $redirectParams)
            ->with('success', $successMessage);
    }
}
