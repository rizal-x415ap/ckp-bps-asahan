<?php

namespace App\Livewire\Ckp;

use App\Models\CkpKepatuhan;
use App\Models\CkpPenilaian;
use App\Models\CkpRealisasi;
use App\Models\CkpTarget;
use App\Models\SkpTahunan;
use App\Models\TimKerja;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Livewire\Attributes\Url;
use Livewire\Component;

class TargetIndex extends Component
{
    #[Url]
    public int $bulan;

    #[Url]
    public int $tahun;

    #[Url(as: 'filter_pegawai')]
    public ?string $filterPegawai = null;

    #[Url(as: 'user_id')]
    public ?int $userId = null;

    // Form Tambah Target dari SKP
    public string $addSkpId = '';
    public $addKuantitas = 1;
    public string $addJenis = 'utama';
    public string $addKeterangan = '';

    public ?string $flashMessage = null;
    public ?string $errorMessage = null;

    public function mount(): void
    {
        $user = Auth::user();
        $this->bulan = (int) request()->input('bulan', $this->bulan ?? date('n'));
        $this->tahun = (int) request()->input('tahun', $this->tahun ?? date('Y'));

        if ($user->isAdmin() || $user->isKepala()) {
            $this->filterPegawai = request()->input('filter_pegawai', $this->filterPegawai ?? ($user->isKepala() ? 'kasi' : 'semua'));
        } else {
            $this->filterPegawai = null;
        }

        if (request()->has('user_id')) {
            $this->userId = (int) request()->input('user_id');
        }
    }

    public function updatedFilterPegawai(): void
    {
        $this->userId = null;
        $this->clearMessages();
        $this->dispatchRefreshedPayload();
    }

    public function updatedUserId(): void
    {
        $this->addSkpId = '';
        $this->clearMessages();
        $this->dispatchRefreshedPayload();
    }

    public function updatedBulan(): void
    {
        $this->clearMessages();
        $this->dispatchRefreshedPayload();
    }

    public function updatedTahun(): void
    {
        $this->addSkpId = '';
        $this->clearMessages();
        $this->dispatchRefreshedPayload();
    }

    private function clearMessages(): void
    {
        $this->flashMessage = null;
        $this->errorMessage = null;
    }

    private function resolveUsersContext(User $user): array
    {
        $hasKasiSubordinates = false;
        if ($user->isStaf()) {
            $allUsers = collect([$user]);
        } elseif ($user->isKasi()) {
            $subordinates = User::subordinatesFor($user)->orderBy('name', 'asc')->get();
            $hasKasiSubordinates = $subordinates->isNotEmpty();
            $allUsers = collect([$user])->merge($subordinates)->unique('id')->values();
        } else {
            $query = User::whereHas('pegawai')
                ->where('role', '!=', 'admin')
                ->where('id', '!=', $user->id)
                ->orderBy('name', 'asc');

            if ($this->filterPegawai === 'kasi') {
                $ketuaIds = TimKerja::whereNotNull('ketua_id')->pluck('ketua_id')->filter()->all();
                $query->where(function ($q) use ($ketuaIds) {
                    $q->where('role', 'kasi');
                    if (!empty($ketuaIds)) {
                        $q->orWhereIn('id', $ketuaIds);
                    }
                });
            } elseif ($this->filterPegawai === 'staf') {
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

        $defaultTargetUser = $user->isKasi() ? $user : ($allUsers->first() ?? $user);
        if ($this->userId && $candidate = User::with(['pegawai.jabatanFungsional', 'pegawai.golongan'])->find($this->userId)) {
            if ($user->isAdmin() || $user->isKepala() || $user->canApproveOrEvaluate($candidate) || $candidate->id === $user->id) {
                $targetUser = $candidate;
            } else {
                $targetUser = $defaultTargetUser;
            }
        } else {
            $targetUser = $defaultTargetUser;
        }

        $this->userId = (int) $targetUser->id;

        return compact('allUsers', 'targetUser', 'hasKasiSubordinates');
    }

    private function buildDataPayload(): array
    {
        $user = Auth::user();
        ['allUsers' => $allUsers, 'targetUser' => $targetUser, 'hasKasiSubordinates' => $hasKasiSubordinates] = $this->resolveUsersContext($user);

        $targetsQuery = CkpTarget::where('user_id', $targetUser->id)
            ->where('bulan', $this->bulan)
            ->where('tahun', $this->tahun)
            ->with(['timKerja', 'teamLinkRules.timKerja', 'linkedMemberTargets.user', 'linkedMemberTargets.realisasi', 'realisasi'])
            ->orderBy('id', 'asc');

        if ($user->isKasi() && $targetUser->id !== $user->id) {
            $targetsQuery->forLeaderTeams($user);
        }

        $targets = $targetsQuery->get();

        $penilaian = CkpPenilaian::firstOrCreate(
            ['user_id' => $targetUser->id, 'bulan' => $this->bulan, 'tahun' => $this->tahun],
            ['status_target' => 'draft', 'status_realisasi' => 'draft']
        );

        $teamActivityPicker = ($user->isKasi() && $targetUser->id === $user->id)
            ? CkpTarget::buildTeamActivityPickerData($user, $this->bulan, $this->tahun)
            : ['hasSubordinates' => false, 'teams' => [], 'groups' => []];

        $skpOptions = SkpTahunan::with(['timKerja', 'masterKegiatan'])
            ->where('user_id', $targetUser->id)
            ->where('tahun', $this->tahun)
            ->orderBy('id', 'asc')
            ->get();

        $skpOptionsPayload = $skpOptions->map(function ($s) {
            return [
                'id' => (int) $s->id,
                'uraian' => (string) $s->kegiatan_tugas_jabatan,
                'satuan' => (string) ($s->satuan_kuantitas ?: 'Dokumen'),
                'ak' => number_format((float) ($s->angka_kredit ?? 0), 4, '.', ''),
                'kode' => (string) ($s->kode_kegiatan ?? ''),
                'target_skp' => (float) $s->target_kuantitas,
                'master_kegiatan_id' => $s->master_kegiatan_id ? (int) $s->master_kegiatan_id : null,
                'tim_kerja_id' => $s->tim_kerja_id ? (int) $s->tim_kerja_id : null,
                'tim_nama' => $s->timKerja ? ($s->timKerja->singkatan ?: $s->timKerja->nama_tim) : '',
            ];
        })->values()->all();

        $ownTargetsPayload = $targets->mapWithKeys(function ($t) {
            return [
                (int) $t->id => [
                    'id' => (int) $t->id,
                    'uraian' => $t->uraian_kegiatan,
                    'satuan' => $t->satuan,
                    'target' => (float) $t->target_kuantitas,
                    'linkedKeys' => $t->getSelectedTeamActivityKeys(),
                ],
            ];
        })->all();

        return compact(
            'allUsers',
            'targetUser',
            'hasKasiSubordinates',
            'targets',
            'penilaian',
            'teamActivityPicker',
            'skpOptions',
            'skpOptionsPayload',
            'ownTargetsPayload'
        );
    }

    private function dispatchRefreshedPayload(): void
    {
        $data = $this->buildDataPayload();
        $this->dispatch('ckp-target-refreshed', [
            'skpOptions' => $data['skpOptionsPayload'],
            'teams' => $data['teamActivityPicker']['teams'] ?? [],
            'groups' => $data['teamActivityPicker']['groups'] ?? [],
            'ownMap' => $data['ownTargetsPayload'],
        ]);
    }

    public function saveTarget(): void
    {
        $user = Auth::user();
        ['targetUser' => $targetStaff] = $this->resolveUsersContext($user);

        if (!$user->isStaf() && !$user->isAdmin() && !$user->isKepala() && !$user->canApproveOrEvaluate($targetStaff) && $targetStaff->id !== $user->id) {
            abort(403, 'Anda tidak memiliki hak akses untuk menetapkan target kegiatan bagi pegawai ini.');
        }

        $this->validate([
            'addSkpId' => ['required', 'integer', 'exists:skp_tahunan,id'],
            'addKuantitas' => ['required', 'numeric', 'min:0.01'],
            'addJenis' => ['required', 'in:utama,tambahan'],
            'addKeterangan' => ['nullable', 'string'],
        ]);

        $guardKey = 'ckp_target_store_guard_' . $user->id . '_' . md5(json_encode([
            'target_user_id' => $targetStaff->id,
            'bulan' => $this->bulan,
            'tahun' => $this->tahun,
            'skp_tahunan_id' => (int) $this->addSkpId,
            'target_kuantitas' => (string) $this->addKuantitas,
            'jenis' => $this->addJenis,
        ]));

        if (!Cache::add($guardKey, 1, now()->addSeconds(4))) {
            $this->dispatch('close-target-modals');
            $this->flashMessage = 'Target kegiatan berhasil ditambahkan.';
            return;
        }

        $skpItem = SkpTahunan::where('id', (int) $this->addSkpId)
            ->where('user_id', $targetStaff->id)
            ->where('tahun', $this->tahun)
            ->first();

        if (!$skpItem) {
            $this->errorMessage = 'Kegiatan target harus berasal dari daftar SKP tahunan pegawai yang bersangkutan.';
            return;
        }

        CkpTarget::create([
            'user_id' => $targetStaff->id,
            'niplama' => $targetStaff->niplama ?: $targetStaff->username,
            'bulan' => $this->bulan,
            'tahun' => $this->tahun,
            'tim_kerja_id' => $skpItem->tim_kerja_id ? (int) $skpItem->tim_kerja_id : null,
            'created_by' => $user->id,
            'master_kegiatan_id' => $skpItem->master_kegiatan_id,
            'uraian_kegiatan' => $skpItem->kegiatan_tugas_jabatan,
            'satuan' => $skpItem->satuan_kuantitas ?: 'Dokumen',
            'target_kuantitas' => $this->addKuantitas,
            'angka_kredit' => $skpItem->angka_kredit ?? 0.0000,
            'kode_butir' => $skpItem->kode_kegiatan,
            'jenis' => $this->addJenis,
            'status' => $user->isStaf() ? 'draft' : 'disetujui',
            'keterangan' => $this->addKeterangan !== '' ? $this->addKeterangan : null,
        ]);

        if ($user->isStaf()) {
            CkpTarget::syncPenilaianTargetStatus((int) $user->id, $this->bulan, $this->tahun);
            CkpTarget::syncLeadersLinkedToUser((int) $user->id, $this->bulan, $this->tahun);
        } else {
            CkpTarget::syncLeadersLinkedToUser((int) $targetStaff->id, $this->bulan, $this->tahun);
            CkpTarget::syncPenilaianTargetStatus((int) $targetStaff->id, $this->bulan, $this->tahun, (int) $user->id);
        }

        $this->addSkpId = '';
        $this->addKuantitas = 1;
        $this->addJenis = 'utama';
        $this->addKeterangan = '';
        $this->errorMessage = null;
        $this->flashMessage = $user->isStaf()
            ? 'Target kegiatan bulanan berhasil ditambahkan dari daftar SKP Anda.'
            : 'Target kegiatan berhasil ditambahkan dan ditetapkan.';

        $this->dispatch('close-target-modals');
        $this->dispatchRefreshedPayload();
    }

    public function deleteTarget(int $targetId): void
    {
        $user = Auth::user();
        $target = CkpTarget::findOrFail($targetId);

        if ($user->isStaf()) {
            if ((int) $target->user_id !== (int) $user->id) {
                abort(403, 'Anda tidak memiliki hak akses untuk menghapus target pegawai lain.');
            }
            if ($target->status === 'disetujui') {
                $this->errorMessage = 'Target yang sudah disetujui Ketua Tim tidak dapat dihapus.';
                return;
            }
        } else {
            $targetOwner = User::find($target->user_id);
            if (!$targetOwner || (!$user->isAdmin() && !$user->isKepala() && !$user->canApproveOrEvaluate($targetOwner) && $target->user_id !== $user->id)) {
                abort(403, 'Anda tidak memiliki hak akses untuk menghapus target kegiatan pegawai ini.');
            }
            if (!$target->isManagedByLeader($user)) {
                abort(403, 'Anda hanya berhak menghapus target kegiatan dari Tim Kerja yang Anda pimpin.');
            }
        }

        $targetUserId = (int) $target->user_id;
        $bulan = (int) $target->bulan;
        $tahun = (int) $target->tahun;

        $affectedLeaderTargets = $target->linkedLeaderTargets()->get();
        CkpRealisasi::where('ckp_target_id', $target->id)->delete();
        $target->delete();

        foreach ($affectedLeaderTargets as $lt) {
            $lt->syncRealisasiFromTeam();
        }

        $remainingExists = CkpTarget::where('user_id', $targetUserId)
            ->where('bulan', $bulan)
            ->where('tahun', $tahun)
            ->exists();

        if (!$remainingExists) {
            CkpPenilaian::where('user_id', $targetUserId)->where('bulan', $bulan)->where('tahun', $tahun)->delete();
            CkpKepatuhan::where('user_id', $targetUserId)->where('bulan', $bulan)->where('tahun', $tahun)->delete();
            $this->flashMessage = 'Seluruh target kegiatan bulan ini telah terhapus, penilaian dan notifikasi terkait ikut dibersihkan.';
        } else {
            CkpTarget::syncPenilaianTargetStatus($targetUserId, $bulan, $tahun);
            CkpTarget::syncLeadersLinkedToUser($targetUserId, $bulan, $tahun);
            $this->flashMessage = 'Target kegiatan berhasil dihapus.';
        }

        $this->errorMessage = null;
        $this->dispatchRefreshedPayload();
    }

    public function ajukanTargets(): void
    {
        $user = Auth::user();
        ['targetUser' => $targetStaff] = $this->resolveUsersContext($user);

        if (!$user->isStaf() && !$user->isAdmin() && !$user->isKepala() && !$user->canApproveOrEvaluate($targetStaff) && $targetStaff->id !== $user->id) {
            abort(403, 'Anda tidak memiliki hak akses untuk menetapkan target pegawai ini.');
        }

        if ($user->isStaf()) {
            CkpTarget::where('user_id', $user->id)
                ->where('bulan', $this->bulan)
                ->where('tahun', $this->tahun)
                ->where('status', '!=', 'disetujui')
                ->update(['status' => 'diajukan']);

            CkpTarget::syncPenilaianTargetStatus((int) $user->id, $this->bulan, $this->tahun);
            $this->flashMessage = 'Target CKP-T bulan ini berhasil diajukan ke Ketua Tim untuk disetujui.';
        } else {
            CkpTarget::where('user_id', $targetStaff->id)
                ->where('bulan', $this->bulan)
                ->where('tahun', $this->tahun)
                ->when($user->isKasi() && $targetStaff->id !== $user->id, fn($q) => $q->forLeaderTeams($user))
                ->update(['status' => 'disetujui']);

            CkpTarget::syncPenilaianTargetStatus((int) $targetStaff->id, $this->bulan, $this->tahun, (int) $user->id);
            $this->flashMessage = 'Target CKP-T bulan ini berhasil ditetapkan / disetujui.';
        }

        $this->errorMessage = null;
        $this->dispatchRefreshedPayload();
    }

    public function resetBulan(): void
    {
        $user = Auth::user();
        ['targetUser' => $targetUser] = $this->resolveUsersContext($user);

        if ($user->isStaf()) {
            if ($targetUser->id !== $user->id) {
                abort(403);
            }
            $hasApproved = CkpTarget::where('user_id', $targetUser->id)
                ->where('bulan', $this->bulan)
                ->where('tahun', $this->tahun)
                ->where('status', 'disetujui')
                ->exists();
            if ($hasApproved) {
                $this->errorMessage = 'Target yang sudah disetujui Ketua Tim tidak dapat direset.';
                return;
            }
        } elseif (!$user->isAdmin() && !$user->isKepala() && !$user->canApproveOrEvaluate($targetUser) && $targetUser->id !== $user->id) {
            abort(403);
        }

        $targetsQuery = CkpTarget::where('user_id', $targetUser->id)
            ->where('bulan', $this->bulan)
            ->where('tahun', $this->tahun);

        if ($user->isKasi() && $targetUser->id !== $user->id) {
            $targetsQuery->forLeaderTeams($user);
        }

        $targetsToDelete = $targetsQuery->get();
        $affectedLeaderTargets = collect();
        foreach ($targetsToDelete as $td) {
            $affectedLeaderTargets = $affectedLeaderTargets->merge($td->linkedLeaderTargets()->get());
        }

        $targetIds = $targetsToDelete->pluck('id');
        if ($targetIds->isNotEmpty()) {
            CkpRealisasi::whereIn('ckp_target_id', $targetIds)->delete();
            CkpTarget::whereIn('id', $targetIds)->delete();
        }

        foreach ($affectedLeaderTargets->unique('id') as $lt) {
            $lt->syncRealisasiFromTeam();
        }

        $hasAnyRemaining = CkpTarget::where('user_id', $targetUser->id)
            ->where('bulan', $this->bulan)
            ->where('tahun', $this->tahun)
            ->exists();

        if (!$hasAnyRemaining) {
            CkpPenilaian::where('user_id', $targetUser->id)->where('bulan', $this->bulan)->where('tahun', $this->tahun)->delete();
            CkpKepatuhan::where('user_id', $targetUser->id)->where('bulan', $this->bulan)->where('tahun', $this->tahun)->delete();
        } else {
            CkpTarget::syncPenilaianTargetStatus((int) $targetUser->id, $this->bulan, $this->tahun);
        }

        $this->errorMessage = null;
        $this->flashMessage = 'Seluruh target, realisasi, penilaian, dan notifikasi CKP bulan tersebut berhasil dihapus.';
        $this->dispatchRefreshedPayload();
    }

    public function render()
    {
        $data = $this->buildDataPayload();
        $bulanNames = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];
        $totalAk = (float) $data['targets']->sum('angka_kredit');

        return view('livewire.ckp.target-index', array_merge($data, [
            'bulanNames' => $bulanNames,
            'totalAk' => $totalAk,
        ]));
    }
}
