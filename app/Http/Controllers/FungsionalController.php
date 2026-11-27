<?php

namespace App\Http\Controllers;

use App\Models\CkpTarget;
use App\Models\FungsionalKonten;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class FungsionalController extends Controller
{
    /**
     * Usul Penetapan Angka Kredit (PAK)
     */
    public function pak(Request $request)
    {
        $user = Auth::user();
        $tahun = (int) $request->input('tahun', date('Y'));

        // Ambil seluruh realisasi kegiatan dalam tahun ini
        $realisasis = CkpTarget::where('user_id', $user->id)
            ->where('tahun', $tahun)
            ->whereHas('realisasi')
            ->with(['masterKegiatan', 'realisasi'])
            ->get();

        $jenjangKode = $user->jabatanFungsional?->kode;
        $totalAkTahunan = 0.0;

        foreach ($realisasis as $item) {
            $akSatuan = $item->masterKegiatan
                ? $item->masterKegiatan->getAngkaKreditForJenjang($jenjangKode)
                : (float) $item->angka_kredit;

            $qty = (float) ($item->realisasi?->realisasi_kuantitas ?? 0.0);
            $totalAkTahunan += ($akSatuan * $qty);
        }

        $arrayTahun = range(2017, max(2030, (int)date('Y') + 1));
        $menuInfo = FungsionalKonten::where('slug', 'pak')->first();

        return view('fungsional.pak', compact('user', 'tahun', 'realisasis', 'totalAkTahunan', 'arrayTahun', 'menuInfo'));
    }

    /**
     * Tampilan Pembaca Konten Dinamis Sub Menu Fungsional
     */
    public function show($slug)
    {
        if ($slug === 'pak') {
            return redirect()->route('fungsional.pak');
        }

        $menu = FungsionalKonten::where('slug', $slug)
            ->where('is_active', true)
            ->firstOrFail();

        $user = Auth::user();
        if (!$menu->isVisibleForUser($user)) {
            abort(403, 'Anda tidak memiliki hak akses untuk melihat sub menu ini.');
        }

        $allMenus = FungsionalKonten::where('is_active', true)
            ->orderBy('urutan')
            ->get()
            ->filter(fn($m) => $m->isVisibleForUser($user));

        return view('fungsional.show', compact('menu', 'allMenus'));
    }

    /**
     * Backward compatibility aliases
     */
    public function peraturan()
    {
        return $this->show('peraturan');
    }

    public function tunjangan()
    {
        return $this->show('tunjangan');
    }

    public function petunjuk()
    {
        return $this->show('petunjuk');
    }

    /* ==========================================================
     * ADMIN MANAGEMENT (CRUD SUB MENU & KONTEN FUNGSIONAL)
     * ========================================================== */

    /**
     * Daftar seluruh sub menu fungsional
     */
    public function adminIndex()
    {
        $items = FungsionalKonten::orderBy('urutan')->get();
        return view('fungsional.admin.index', compact('items'));
    }

    /**
     * Form tambah sub menu baru
     */
    public function adminCreate()
    {
        $nextOrder = (FungsionalKonten::max('urutan') ?? 0) + 1;
        return view('fungsional.admin.form', [
            'item' => new FungsionalKonten(['urutan' => $nextOrder, 'is_active' => true]),
            'isEdit' => false
        ]);
    }

    /**
     * Simpan sub menu & konten baru
     */
    public function adminStore(Request $request)
    {
        $validated = $request->validate([
            'judul' => 'required|string|max:255',
            'slug' => 'nullable|string|max:100|alpha_dash|unique:fungsional_kontens,slug',
            'deskripsi' => 'nullable|string|max:500',
            'konten' => 'nullable|string',
            'urutan' => 'required|integer|min:0',
            'is_active' => 'boolean',
            'target_roles' => 'nullable|array',
            'target_roles.*' => 'string',
            'file_pdf' => 'nullable|file|mimes:pdf|max:25600',
        ]);

        if (empty($validated['slug'])) {
            $validated['slug'] = Str::slug($validated['judul']);
            $count = FungsionalKonten::where('slug', 'like', $validated['slug'] . '%')->count();
            if ($count > 0) {
                $validated['slug'] .= '-' . ($count + 1);
            }
        }

        // Upload File PDF jika dilampirkan
        if ($request->hasFile('file_pdf')) {
            $file = $request->file('file_pdf');
            $originalName = $file->getClientOriginalName();
            $fileSize = $file->getSize();
            $safeName = Str::slug(pathinfo($originalName, PATHINFO_FILENAME));
            $filename = ($safeName ?: 'panduan') . '-' . time() . '.' . $file->getClientOriginalExtension();
            $path = $file->storeAs('fungsional_pdf', $filename, 'public');
            $validated['file_pdf'] = $path;
            $validated['file_nama_asli'] = $originalName;
            $validated['file_ukuran'] = $fileSize;
        }

        $roles = $request->input('target_roles', []);
        $validated['target_roles'] = empty($roles) ? ['semua'] : array_values($roles);
        $validated['is_active'] = $request->boolean('is_active');
        $validated['is_system'] = false;
        $validated['created_by'] = Auth::id();
        $validated['updated_by'] = Auth::id();

        FungsionalKonten::create($validated);

        return redirect()->route('fungsional.admin.index')
            ->with('success', 'Sub menu fungsional "' . $validated['judul'] . '" berhasil ditambahkan.');
    }

    /**
     * Form edit sub menu & konten
     */
    public function adminEdit(FungsionalKonten $item)
    {
        return view('fungsional.admin.form', [
            'item' => $item,
            'isEdit' => true
        ]);
    }

    /**
     * Update sub menu & konten
     */
    public function adminUpdate(Request $request, FungsionalKonten $item)
    {
        $validated = $request->validate([
            'judul' => 'required|string|max:255',
            'slug' => 'required|string|max:100|alpha_dash|unique:fungsional_kontens,slug,' . $item->id,
            'deskripsi' => 'nullable|string|max:500',
            'konten' => 'nullable|string',
            'urutan' => 'required|integer|min:0',
            'is_active' => 'boolean',
            'target_roles' => 'nullable|array',
            'target_roles.*' => 'string',
            'file_pdf' => 'nullable|file|mimes:pdf|max:25600',
            'hapus_pdf' => 'nullable|boolean',
        ]);

        // Upload atau Hapus File PDF
        if ($request->hasFile('file_pdf')) {
            if ($item->file_pdf && Storage::disk('public')->exists($item->file_pdf)) {
                Storage::disk('public')->delete($item->file_pdf);
            }
            $file = $request->file('file_pdf');
            $originalName = $file->getClientOriginalName();
            $fileSize = $file->getSize();
            $safeName = Str::slug(pathinfo($originalName, PATHINFO_FILENAME));
            $filename = ($safeName ?: 'panduan') . '-' . time() . '.' . $file->getClientOriginalExtension();
            $path = $file->storeAs('fungsional_pdf', $filename, 'public');
            $validated['file_pdf'] = $path;
            $validated['file_nama_asli'] = $originalName;
            $validated['file_ukuran'] = $fileSize;
        } elseif ($request->boolean('hapus_pdf')) {
            if ($item->file_pdf && Storage::disk('public')->exists($item->file_pdf)) {
                Storage::disk('public')->delete($item->file_pdf);
            }
            $validated['file_pdf'] = null;
            $validated['file_nama_asli'] = null;
            $validated['file_ukuran'] = null;
        }

        $roles = $request->input('target_roles', []);
        $validated['target_roles'] = empty($roles) ? ['semua'] : array_values($roles);
        $validated['is_active'] = $request->boolean('is_active');
        $validated['updated_by'] = Auth::id();

        // System slug (e.g. pak) cannot have its slug changed to prevent route breakage
        if ($item->is_system) {
            unset($validated['slug']);
        }

        $item->update($validated);

        return redirect()->route('fungsional.admin.index')
            ->with('success', 'Sub menu & konten "' . $item->judul . '" berhasil diperbarui.');
    }

    /**
     * Toggle status aktif
     */
    public function adminToggle(FungsionalKonten $item)
    {
        $item->is_active = !$item->is_active;
        $item->updated_by = Auth::id();
        $item->save();

        return redirect()->route('fungsional.admin.index')
            ->with('success', 'Status sub menu "' . $item->judul . '" diubah menjadi ' . ($item->is_active ? 'Aktif' : 'Non-aktif') . '.');
    }

    /**
     * Hapus sub menu (hanya jika bukan sistem)
     */
    public function adminDestroy(FungsionalKonten $item)
    {
        if ($item->is_system) {
            return redirect()->route('fungsional.admin.index')
                ->with('error', 'Sub menu sistem (' . $item->judul . ') tidak dapat dihapus.');
        }

        $nama = $item->judul;

        if ($item->file_pdf && Storage::disk('public')->exists($item->file_pdf)) {
            Storage::disk('public')->delete($item->file_pdf);
        }

        $item->delete();

        return redirect()->route('fungsional.admin.index')
            ->with('success', 'Sub menu "' . $nama . '" berhasil dihapus.');
    }
}
