<?php

namespace App\Http\Controllers;

use App\Models\Golongan;
use App\Models\JabatanFungsional;
use App\Models\Pegawai;
use App\Models\TimKerja;
use App\Models\UnitKerja;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class PegawaiController extends Controller
{
    /**
     * Tampilkan daftar pegawai
     */
    public function index(Request $request)
    {
        $search = trim($request->input('search', ''));
        $timKerjaFilter = $request->input('tim_kerja', '');
        $statusFilter = $request->input('status', '');

        $query = Pegawai::with(['user', 'unitKerja', 'golongan', 'jabatanFungsional', 'timKerjas']);

        if (!empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('nama', 'like', "%{$search}%")
                  ->orWhere('niplama', 'like', "%{$search}%")
                  ->orWhere('nipbaru', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('jabatan', 'like', "%{$search}%")
                  ->orWhere('tim_kerja', 'like', "%{$search}%")
                  ->orWhereHas('timKerjas', function ($tq) use ($search) {
                      $tq->where('nama_tim', 'like', "%{$search}%")
                         ->orWhere('singkatan', 'like', "%{$search}%");
                  })
                  ->orWhereHas('user', function ($uq) use ($search) {
                      $uq->where('username', 'like', "%{$search}%");
                  });
            });
        }

        if (!empty($timKerjaFilter)) {
            $query->where(function ($q) use ($timKerjaFilter) {
                $q->where('tim_kerja', $timKerjaFilter)
                  ->orWhereHas('timKerjas', fn($tq) => $tq->where('nama_tim', $timKerjaFilter));
            });
        }

        if (!empty($statusFilter)) {
            $query->where('status_pegawai', $statusFilter);
        }

        // Order by unit kerja, then nip lama
        $query->orderBy('id_unitkerja', 'asc')->orderBy('niplama', 'asc');

        $pegawais = $query->paginate(15)->withQueryString();

        $unitKerjas = UnitKerja::all();
        $golongans = Golongan::all();
        $jabatanFungsionals = JabatanFungsional::whereNotIn('kode', ['A0101', 'A0108'])
            ->orderBy('kode', 'asc')
            ->get();

        $masterTimKerja = TimKerja::active()->orderBy('urutan', 'asc')->orderBy('nama_tim', 'asc')->get();

        $timKerjaList = $masterTimKerja->pluck('nama_tim')->all();
        $extraTeams = Pegawai::whereNotNull('tim_kerja')
            ->distinct()
            ->pluck('tim_kerja')
            ->filter(fn($tk) => $tk !== '' && $tk !== '-' && !in_array($tk, $timKerjaList))
            ->values()
            ->all();
        $timKerjaList = array_merge($timKerjaList, $extraTeams);

        return view('pegawai.index', compact(
            'pegawais',
            'search',
            'timKerjaFilter',
            'statusFilter',
            'unitKerjas',
            'golongans',
            'jabatanFungsionals',
            'masterTimKerja',
            'timKerjaList'
        ));
    }

    /**
     * Simpan pegawai baru (membuat User login sekaligus profil Pegawai)
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'niplama' => ['required', 'string', 'max:18', 'unique:pegawais,niplama'],
            'nipbaru' => ['required', 'string', 'max:25', 'unique:pegawais,nipbaru'],
            'gelar_depan' => ['nullable', 'string', 'max:20'],
            'name' => ['required', 'string', 'max:100'],
            'gelar_belakang' => ['nullable', 'string', 'max:50'],
            'email' => ['required', 'email', 'max:100', 'unique:pegawais,email', 'unique:users,email'],
            'username' => ['required', 'string', 'max:50', 'unique:users,username'],
            'password' => ['required', 'string', 'min:6'],
            'jabatan' => ['nullable', 'string', 'max:150'],
            'tim_kerja' => ['nullable', 'string', 'max:100'],
            'tim_kerja_ids' => ['nullable', 'array'],
            'tim_kerja_ids.*' => ['integer', 'exists:tim_kerjas,id'],
            'unit_kerja_id' => ['nullable', 'exists:unit_kerja,id'],
            'golongan_id' => ['nullable', 'exists:golongan,id'],
            'jabatan_fungsional_id' => ['nullable', Rule::exists('jabatan_fungsional', 'id')->whereNotIn('kode', ['A0101', 'A0108'])],
            'status_pegawai' => ['required', 'in:PNS,PPPK'],
            'role' => ['required', 'in:admin,kepala,kasi,staf'],
            'can_assess_kepatuhan' => ['nullable', 'boolean'],
        ]);

        $unitKerjaId = $validated['unit_kerja_id'] ?? null;
        $timKerjaIds = $validated['tim_kerja_ids'] ?? null;
        $timKerja = $validated['tim_kerja'] ?? null;

        if (is_array($timKerjaIds) && count($timKerjaIds) > 0 && (empty($timKerja) || $timKerja === '-')) {
            $firstTim = TimKerja::whereIn('id', $timKerjaIds)->orderBy('urutan')->first();
            $timKerja = $firstTim?->nama_tim ?? '-';
        }

        $unitKerja = null;
        if (!empty($unitKerjaId)) {
            $unitKerja = UnitKerja::find($unitKerjaId);
        } elseif (!empty($timKerja) && $timKerja !== '-') {
            $unitKerja = UnitKerja::where('nama_panjang', 'like', "%{$timKerja}%")
                ->orWhere('nama_pendek', 'like', "%{$timKerja}%")
                ->first();
        }

        $idUnitKerja = $unitKerja ? $unitKerja->kode : '1';
        $finalUnitKerjaId = $unitKerja ? $unitKerja->id : ($unitKerjaId ?: null);

        DB::transaction(function () use ($validated, $timKerja, $timKerjaIds, $idUnitKerja, $finalUnitKerjaId, $request) {
            $user = User::create([
                'name' => $validated['name'],
                'username' => $validated['username'],
                'email' => $validated['email'],
                'password' => Hash::make($validated['password']),
                'role' => $validated['role'],
                'can_assess_kepatuhan' => $request->boolean('can_assess_kepatuhan'),
            ]);

            $pegawai = Pegawai::create([
                'user_id' => $user->id,
                'niplama' => $validated['niplama'],
                'nipbaru' => $validated['nipbaru'],
                'gelar_depan' => $validated['gelar_depan'] ?? null,
                'nama' => $validated['name'],
                'gelar_belakang' => $validated['gelar_belakang'] ?? null,
                'email' => $validated['email'],
                'jabatan' => $validated['jabatan'] ?? null,
                'tim_kerja' => $timKerja ?: '-',
                'id_unitkerja' => $idUnitKerja,
                'unit_kerja_id' => $finalUnitKerjaId,
                'golongan_id' => $validated['golongan_id'] ?? null,
                'jabatan_fungsional_id' => $validated['jabatan_fungsional_id'] ?? null,
                'status_pegawai' => $validated['status_pegawai'],
                'status_fungsional' => true,
            ]);

            if (is_array($timKerjaIds)) {
                $pegawai->timKerjas()->sync($timKerjaIds);
                $pegawai->syncPrimaryTimKerja();
            } elseif (!empty($timKerja) && $timKerja !== '-') {
                $matchedTim = TimKerja::where('nama_tim', $timKerja)->first();
                if ($matchedTim) {
                    $pegawai->timKerjas()->syncWithoutDetaching([$matchedTim->id]);
                    $pegawai->syncPrimaryTimKerja();
                }
            }
        });

        return redirect()->route('pegawai.index')->with('success', 'Pegawai baru berhasil ditambahkan.');
    }

    /**
     * Tampilkan detail data pegawai (JSON untuk modal edit atau redirect)
     */
    public function show(Pegawai $pegawai)
    {
        $pegawai->load(['user', 'unitKerja', 'golongan', 'jabatanFungsional']);

        if (request()->wantsJson() || request()->ajax()) {
            return response()->json($pegawai);
        }

        return redirect()->route('pegawai.index');
    }

    /**
     * Update data profil pegawai
     */
    public function update(Request $request, Pegawai $pegawai)
    {
        $validated = $request->validate([
            'niplama' => ['required', 'string', 'max:18', Rule::unique('pegawais')->ignore($pegawai->id)],
            'nipbaru' => ['required', 'string', 'max:25', Rule::unique('pegawais')->ignore($pegawai->id)],
            'gelar_depan' => ['nullable', 'string', 'max:20'],
            'name' => ['required', 'string', 'max:100'],
            'gelar_belakang' => ['nullable', 'string', 'max:50'],
            'email' => ['required', 'email', 'max:100', Rule::unique('pegawais')->ignore($pegawai->id), Rule::unique('users')->ignore($pegawai->user_id)],
            'jabatan' => ['nullable', 'string', 'max:150'],
            'tim_kerja' => ['nullable', 'string', 'max:100'],
            'tim_kerja_ids' => ['nullable', 'array'],
            'tim_kerja_ids.*' => ['integer', 'exists:tim_kerjas,id'],
            'unit_kerja_id' => ['nullable', 'exists:unit_kerja,id'],
            'golongan_id' => ['nullable', 'exists:golongan,id'],
            'jabatan_fungsional_id' => ['nullable', Rule::exists('jabatan_fungsional', 'id')->whereNotIn('kode', ['A0101', 'A0108'])],
            'status_pegawai' => ['required', 'in:PNS,PPPK'],
            'can_assess_kepatuhan' => ['nullable', 'boolean'],
        ]);

        $unitKerjaId = $validated['unit_kerja_id'] ?? null;
        $hasTimKerjaIds = $request->has('tim_kerja_ids') || $request->has('tim_kerja_ids_submitted');
        $timKerjaIds = $validated['tim_kerja_ids'] ?? [];
        $timKerja = $validated['tim_kerja'] ?? null;

        if ($hasTimKerjaIds && count($timKerjaIds) > 0 && (empty($timKerja) || $timKerja === '-')) {
            $firstTim = TimKerja::whereIn('id', $timKerjaIds)->orderBy('urutan')->first();
            $timKerja = $firstTim?->nama_tim ?? '-';
        }

        $unitKerja = null;
        if (!empty($unitKerjaId)) {
            $unitKerja = UnitKerja::find($unitKerjaId);
        } elseif (!empty($timKerja) && $timKerja !== '-') {
            $unitKerja = UnitKerja::where('nama_panjang', 'like', "%{$timKerja}%")
                ->orWhere('nama_pendek', 'like', "%{$timKerja}%")
                ->first();
        }

        $idUnitKerja = $unitKerja ? $unitKerja->kode : ($pegawai->id_unitkerja ?: '1');
        $finalUnitKerjaId = $unitKerja ? $unitKerja->id : ($unitKerjaId ?: $pegawai->unit_kerja_id);

        DB::transaction(function () use ($pegawai, $validated, $timKerja, $hasTimKerjaIds, $timKerjaIds, $idUnitKerja, $finalUnitKerjaId, $request) {
            $pegawai->update([
                'niplama' => $validated['niplama'],
                'nipbaru' => $validated['nipbaru'],
                'gelar_depan' => $validated['gelar_depan'] ?? null,
                'nama' => $validated['name'],
                'gelar_belakang' => $validated['gelar_belakang'] ?? null,
                'email' => $validated['email'],
                'jabatan' => $validated['jabatan'] ?? null,
                'tim_kerja' => $timKerja ?: $pegawai->tim_kerja,
                'id_unitkerja' => $idUnitKerja,
                'unit_kerja_id' => $finalUnitKerjaId,
                'golongan_id' => $validated['golongan_id'] ?? null,
                'jabatan_fungsional_id' => $validated['jabatan_fungsional_id'] ?? null,
                'status_pegawai' => $validated['status_pegawai'],
            ]);

            if ($hasTimKerjaIds) {
                $pegawai->timKerjas()->sync($timKerjaIds);
                $pegawai->syncPrimaryTimKerja();
            } elseif (!empty($timKerja) && $timKerja !== '-') {
                $matchedTim = TimKerja::where('nama_tim', $timKerja)->first();
                if ($matchedTim) {
                    $pegawai->timKerjas()->syncWithoutDetaching([$matchedTim->id]);
                    $pegawai->syncPrimaryTimKerja();
                }
            }

            if ($pegawai->user) {
                $userPayload = [
                    'name' => $validated['name'],
                    'email' => $validated['email'],
                ];
                if ($request->has('can_assess_kepatuhan')) {
                    $userPayload['can_assess_kepatuhan'] = $request->boolean('can_assess_kepatuhan');
                }
                $pegawai->user->update($userPayload);
            }
        });

        return redirect()->route('pegawai.index')->with('success', 'Data pegawai ' . $pegawai->nama . ' berhasil diperbarui.');
    }

    /**
     * Update akun (Username, Password, Role)
     */
    public function updatePassword(Request $request, Pegawai $pegawai)
    {
        $user = $pegawai->user;
        if (!$user) {
            return redirect()->route('pegawai.index')->with('error', 'Akun user untuk pegawai ini tidak ditemukan.');
        }

        $validated = $request->validate([
            'username' => ['required', 'string', 'max:50', Rule::unique('users')->ignore($user->id)],
            'role' => ['required', 'in:admin,kepala,kasi,staf'],
            'password' => ['nullable', 'string', 'min:6'],
            'can_assess_kepatuhan' => ['nullable', 'boolean'],
        ]);

        $updateData = [
            'username' => $validated['username'],
            'role' => $validated['role'],
        ];
        if ($request->has('can_assess_kepatuhan')) {
            $updateData['can_assess_kepatuhan'] = $request->boolean('can_assess_kepatuhan');
        }

        if (!empty($validated['password'])) {
            $updateData['password'] = Hash::make($validated['password']);
        }

        $user->update($updateData);

        return redirect()->route('pegawai.index')->with('success', 'Akun & hak akses untuk ' . $pegawai->nama . ' berhasil diperbarui.');
    }

    /**
     * Toggle cepat hak akses Penilai Kepatuhan Seluruh Pegawai (Admin & Kepala BPS)
     */
    public function toggleKepatuhan(Pegawai $pegawai)
    {
        $actor = auth()->user();
        if (!$actor || (!$actor->isAdmin() && !$actor->isKepala())) {
            abort(403, 'Hanya Admin atau Kepala BPS yang dapat mengubah akses Penilai Kepatuhan.');
        }

        $user = $pegawai->user;
        if (!$user) {
            return redirect()->route('pegawai.index')->with('error', 'Akun user untuk pegawai ini tidak ditemukan.');
        }

        $newState = !$user->can_assess_kepatuhan;
        $user->update(['can_assess_kepatuhan' => $newState]);

        $statusLabel = $newState ? 'diaktifkan' : 'dinonaktifkan';

        return back()->with('success', "Akses Penilai Kepatuhan Seluruh Pegawai untuk {$pegawai->nama} berhasil {$statusLabel}.");
    }

    /**
     * Hapus pegawai beserta akun login-nya
     */
    public function destroy(Pegawai $pegawai)
    {
        if (auth()->id() === $pegawai->user_id) {
            return redirect()->route('pegawai.index')->with('error', 'Anda tidak dapat menghapus akun Anda sendiri yang sedang aktif.');
        }

        $nama = $pegawai->nama_lengkap;

        DB::transaction(function () use ($pegawai) {
            $user = $pegawai->user;
            $pegawai->delete();
            if ($user) {
                $user->delete();
            }
        });

        return redirect()->route('pegawai.index')->with('success', 'Data pegawai ' . $nama . ' berhasil dihapus.');
    }
}
