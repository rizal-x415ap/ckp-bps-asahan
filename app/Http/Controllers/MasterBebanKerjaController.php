<?php

namespace App\Http\Controllers;

use App\Models\JabatanFungsional;
use App\Models\MasterBebanKerja;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MasterBebanKerjaController extends Controller
{
    public function index(Request $request)
    {
        $jabatans = JabatanFungsional::whereIn('kode', MasterBebanKerja::TARGET_KODE_JENJANG)
            ->orderBy('kode', 'asc')
            ->get();

        // Pastikan tiap jenjang target dan Default memiliki aturan awal jika tabel masih kosong
        if (MasterBebanKerja::whereNull('jabatan_fungsional_id')->doesntExist()) {
            MasterBebanKerja::resetToDefault(null);
        }
        foreach ($jabatans as $jf) {
            if (MasterBebanKerja::where('jabatan_fungsional_id', $jf->id)->doesntExist()) {
                MasterBebanKerja::resetToDefault($jf->id);
            }
        }

        $allIntervals = MasterBebanKerja::orderBy('urutan', 'asc')
            ->orderByRaw('batas_bawah IS NULL ASC, batas_bawah DESC')
            ->get();

        $intervalsByJabatan = [
            'default' => $allIntervals->whereNull('jabatan_fungsional_id')->values(),
        ];
        foreach ($jabatans as $jf) {
            $intervalsByJabatan[(string) $jf->id] = $allIntervals
                ->where('jabatan_fungsional_id', $jf->id)
                ->values();
        }

        $activeTab = (string) $request->input('tab', (string) ($jabatans->first()?->id ?? 'default'));
        if (!array_key_exists($activeTab, $intervalsByJabatan)) {
            $activeTab = 'default';
        }

        return view('master.beban_kerja', compact('jabatans', 'intervalsByJabatan', 'activeTab'));
    }

    public function update(Request $request)
    {
        $validated = $request->validate([
            'jabatan_fungsional_id' => ['nullable', 'integer', 'exists:jabatan_fungsional,id'],
            'rows' => ['required', 'array', 'min:1'],
            'rows.*.batas_bawah' => ['nullable', 'numeric', 'min:0', 'max:9999'],
            'rows.*.batas_atas' => ['nullable', 'numeric', 'min:0', 'max:9999'],
            'rows.*.poin' => ['required', 'numeric', 'min:0', 'max:20'],
        ], [
            'rows.required' => 'Minimal harus ada 1 baris interval penilaian.',
            'rows.*.poin.required' => 'Nilai persentase/poin wajib diisi.',
            'rows.*.poin.max' => 'Nilai persentase/poin maksimal adalah 20.',
            'rows.*.poin.min' => 'Nilai persentase/poin minimal adalah 0.',
        ]);

        $jfId = !empty($validated['jabatan_fungsional_id'])
            ? (int) $validated['jabatan_fungsional_id']
            : null;

        $cleanRows = [];
        foreach ($validated['rows'] as $idx => $row) {
            $bawah = ($row['batas_bawah'] !== null && $row['batas_bawah'] !== '') ? (float) $row['batas_bawah'] : null;
            $atas = ($row['batas_atas'] !== null && $row['batas_atas'] !== '') ? (float) $row['batas_atas'] : null;
            $poin = round((float) $row['poin'], 2);

            if ($bawah !== null && $atas !== null && $atas <= $bawah) {
                return back()
                    ->withInput()
                    ->with('error', 'Pada baris ke-' . ($idx + 1) . ', Batas Atas harus lebih besar dari Batas Bawah.');
            }

            $cleanRows[] = [
                'batas_bawah' => $bawah,
                'batas_atas' => $atas,
                'poin' => $poin,
            ];
        }

        // Urutkan dari batas bawah tertinggi ke terendah (batas_bawah null di paling akhir)
        usort($cleanRows, function ($a, $b) {
            if ($a['batas_bawah'] === null && $b['batas_bawah'] === null) {
                return ($b['batas_atas'] ?? 0) <=> ($a['batas_atas'] ?? 0);
            }
            if ($a['batas_bawah'] === null) {
                return 1;
            }
            if ($b['batas_bawah'] === null) {
                return -1;
            }
            return $b['batas_bawah'] <=> $a['batas_bawah'];
        });

        DB::transaction(function () use ($jfId, $cleanRows) {
            if ($jfId === null) {
                MasterBebanKerja::whereNull('jabatan_fungsional_id')->delete();
            } else {
                MasterBebanKerja::where('jabatan_fungsional_id', $jfId)->delete();
            }

            foreach ($cleanRows as $i => $r) {
                MasterBebanKerja::create([
                    'jabatan_fungsional_id' => $jfId,
                    'batas_bawah' => $r['batas_bawah'],
                    'batas_atas' => $r['batas_atas'],
                    'poin' => $r['poin'],
                    'urutan' => $i + 1,
                ]);
            }
        });

        $tab = $jfId !== null ? (string) $jfId : 'default';
        $namaJf = $jfId !== null
            ? (JabatanFungsional::find($jfId)?->nama_jabatan ?? 'Jabatan Fungsional')
            : 'Default / Non-Fungsional';

        return redirect()
            ->route('master.beban-kerja.index', ['tab' => $tab])
            ->with('success', "Interval Beban Kerja (AK) untuk {$namaJf} berhasil disimpan.");
    }

    public function reset(Request $request)
    {
        $validated = $request->validate([
            'jabatan_fungsional_id' => ['nullable', 'integer', 'exists:jabatan_fungsional,id'],
        ]);

        $jfId = !empty($validated['jabatan_fungsional_id'])
            ? (int) $validated['jabatan_fungsional_id']
            : null;

        DB::transaction(function () use ($jfId) {
            MasterBebanKerja::resetToDefault($jfId);
        });

        $tab = $jfId !== null ? (string) $jfId : 'default';
        $namaJf = $jfId !== null
            ? (JabatanFungsional::find($jfId)?->nama_jabatan ?? 'Jabatan Fungsional')
            : 'Default / Non-Fungsional';

        return redirect()
            ->route('master.beban-kerja.index', ['tab' => $tab])
            ->with('success', "Interval Beban Kerja (AK) untuk {$namaJf} dikembalikan ke pengaturan default.");
    }
}
