<?php

namespace App\Http\Controllers;

use App\Models\MasterKegiatan;
use App\Models\UnitKerja;
use App\Models\User;
use Illuminate\Http\Request;

class MasterKegiatanController extends Controller
{
    public function index(Request $request)
    {
        $search = trim($request->input('search', ''));
        $unitKerjaFilter = $request->input('unit_kerja', '');

        $query = MasterKegiatan::query()->searchKeyword($search);

        if (!empty($unitKerjaFilter)) {
            $query->where('id_unitkerja', $unitKerjaFilter);
        }

        $kegiatans = $query->orderBy('id', 'desc')->paginate(20)->withQueryString();
        $unitKerjas = UnitKerja::all();

        return view('master.kegiatan', compact('kegiatans', 'search', 'unitKerjaFilter', 'unitKerjas'));
    }

    /**
     * Endpoint pencarian ringan (AJAX) Master Kegiatan untuk form CKP-T & SKP.
     */
    public function search(Request $request)
    {
        $user = auth()->user();
        $keyword = trim((string) $request->input('q', ''));
        $tahun = (int) $request->input('tahun', date('Y'));
        $context = $request->input('context', 'ckp') === 'skp' ? 'skp' : 'ckp';
        $limit = max(1, min((int) $request->input('limit', 30), 50));

        $targetUser = $user;
        $requestedUserId = $request->input('user_id');
        if ($requestedUserId && (int) $requestedUserId !== (int) $user->id) {
            if ($user->isAdmin() || $user->isKepala()) {
                $targetUser = User::find($requestedUserId) ?? $user;
            } elseif ($user->isKasi()) {
                $candidate = User::find($requestedUserId);
                if ($candidate && $user->canApproveOrEvaluate($candidate)) {
                    $targetUser = $candidate;
                }
            }
        }

        $items = MasterKegiatan::searchForPicker($keyword, $targetUser, $tahun, $context, $limit);

        return response()->json([
            'items' => $items,
            'count' => $items->count(),
            'total_master' => MasterKegiatan::count(),
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'nama_kegiatan' => 'required|string|max:255',
            'satuan' => 'required|string|max:50',
            'angka_kredit' => 'nullable|numeric|min:0',
            'id_unitkerja' => 'nullable|string',
        ]);

        $akMaks = (float) $request->input('angka_kredit', 0);

        MasterKegiatan::create([
            'kode_kegiatan' => $request->input('kode_kegiatan'),
            'nama_kegiatan' => $request->input('nama_kegiatan'),
            'satuan' => $request->input('satuan'),
            'bukti_fisik' => $request->input('bukti_fisik'),
            'angka_kredit' => $akMaks,
            'pelaksana_pemula' => (float) $request->input('pelaksana_pemula', 0),
            'pelaksana' => (float) $request->input('pelaksana', 0),
            'pelaksana_lanjutan' => (float) $request->input('pelaksana_lanjutan', 0),
            'penyelia' => (float) $request->input('penyelia', 0),
            'pertama' => (float) $request->input('pertama', 0),
            'muda' => (float) $request->input('muda', 0),
            'madya' => (float) $request->input('madya', 0),
            'utama' => (float) $request->input('utama', 0),
            'id_unitkerja' => $request->input('id_unitkerja', '1'),
        ]);

        return redirect()->route('master.kegiatan.index')
            ->with('success', 'Master kegiatan baru berhasil ditambahkan.');
    }

    public function update(Request $request, MasterKegiatan $kegiatan)
    {
        $request->validate([
            'nama_kegiatan' => 'required|string|max:255',
            'satuan' => 'required|string|max:50',
            'angka_kredit' => 'nullable|numeric|min:0',
        ]);

        $akMaks = (float) $request->input('angka_kredit', $kegiatan->angka_kredit);

        $kegiatan->update([
            'kode_kegiatan' => $request->input('kode_kegiatan'),
            'nama_kegiatan' => $request->input('nama_kegiatan'),
            'satuan' => $request->input('satuan'),
            'bukti_fisik' => $request->input('bukti_fisik'),
            'angka_kredit' => $akMaks,
            'pelaksana_pemula' => (float) $request->input('pelaksana_pemula', $kegiatan->pelaksana_pemula),
            'pelaksana' => (float) $request->input('pelaksana', $kegiatan->pelaksana),
            'pelaksana_lanjutan' => (float) $request->input('pelaksana_lanjutan', $kegiatan->pelaksana_lanjutan),
            'penyelia' => (float) $request->input('penyelia', $kegiatan->penyelia),
            'pertama' => (float) $request->input('pertama', $kegiatan->pertama),
            'muda' => (float) $request->input('muda', $kegiatan->muda),
            'madya' => (float) $request->input('madya', $kegiatan->madya),
            'utama' => (float) $request->input('utama', $kegiatan->utama),
            'id_unitkerja' => $request->input('id_unitkerja', $kegiatan->id_unitkerja),
        ]);

        return redirect()->route('master.kegiatan.index')
            ->with('success', 'Master kegiatan berhasil diperbarui.');
    }

    public function destroy(MasterKegiatan $kegiatan)
    {
        $kegiatan->delete();

        return redirect()->route('master.kegiatan.index')
            ->with('success', 'Master kegiatan berhasil dihapus.');
    }
}
