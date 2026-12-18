<?php

namespace App\Livewire\Skp;

use App\Models\CkpTarget;
use App\Models\MasterKegiatan;
use App\Models\SkpTahunan;
use App\Models\TimKerja;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Url;
use Livewire\Component;

class SkpIndex extends Component
{
    #[Url]
    public int $tahun;

    #[Url(as: 'filter_pegawai')]
    public ?string $filterPegawai = null;

    #[Url(as: 'user_id')]
    public ?int $userId = null;

    public ?string $flashMessage = null;
    public ?string $errorMessage = null;

    public function mount(): void
    {
        $user = Auth::user();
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
        $this->flashMessage = null;
        $this->errorMessage = null;
        $this->dispatchRefreshed();
    }

    public function updatedUserId(): void
    {
        $this->flashMessage = null;
        $this->errorMessage = null;
        $this->dispatchRefreshed();
    }

    public function updatedTahun(): void
    {
        $this->flashMessage = null;
        $this->errorMessage = null;
        $this->dispatchRefreshed();
    }

    private function buildDataPayload(): array
    {
        $user = Auth::user();

        if ($user->isKasi()) {
            $subordinates = User::subordinatesFor($user)->orderBy('name', 'asc')->get();
            $allUsers = collect([$user])->merge($subordinates)->unique('id')->values();
        } elseif ($user->isStaf()) {
            $allUsers = collect([$user]);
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

        $pendingUserIds = SkpTahunan::where('tahun', $this->tahun)
            ->where('status', 'diajukan')
            ->whereIn('user_id', $allUsers->pluck('id'))
            ->distinct()
            ->pluck('user_id')
            ->toArray();

        if ($user->isKepala()) {
            if ($this->userId && $allUsers->contains('id', (int) $this->userId)) {
                $targetUser = $allUsers->firstWhere('id', (int) $this->userId);
            } else {
                $pendingFirst = $allUsers->whereIn('id', $pendingUserIds)->where('role', '!=', 'kepala')->first();
                $firstPegawai = $allUsers->where('role', '!=', 'kepala')->first() ?: $allUsers->first();
                $targetUser = $pendingFirst ?: ($firstPegawai ?: $user);
            }
        } elseif ($user->isKasi()) {
            if ($this->userId && $allUsers->contains('id', (int) $this->userId)) {
                $targetUser = $allUsers->firstWhere('id', (int) $this->userId);
            } else {
                $targetUser = $user;
            }
        } else {
            $selectedUserId = $this->userId ?: $user->id;
            $targetUser = User::find($selectedUserId) ?? $user;
        }

        $this->userId = (int) $targetUser->id;

        $skpsQuery = SkpTahunan::with(['masterKegiatan', 'approver', 'timKerja'])
            ->where('user_id', $targetUser->id)
            ->where('tahun', $this->tahun)
            ->orderBy('id', 'asc');

        if ($user->isKasi() && $targetUser->id !== $user->id) {
            $ledIds = CkpTarget::getLedTeamIdsForLeader($user);
            if (!empty($ledIds)) {
                $skpsQuery->whereIn('tim_kerja_id', $ledIds);
            } else {
                $skpsQuery->whereRaw('1 = 0');
            }
        }

        $skps = $skpsQuery->get();

        $sumAk = (float) $skps->sum(fn($s) => $s->angka_kredit * $s->target_kuantitas);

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
            }
        }

        $approver = $skps->whereNotNull('approved_by')->first()?->approver;
        $approvedAt = $skps->whereNotNull('approved_at')->first()?->approved_at;
        $catatanApproval = $skps->whereNotNull('catatan_approval')->first()?->catatan_approval;

        $isViewingSubordinate = ($user->id !== $targetUser->id);
        $hideDataForSupervisor = false;

        if ($isViewingSubordinate && $user->isKepala() && !in_array($skpStatus, ['diajukan', 'disetujui'])) {
            $hideDataForSupervisor = true;
            $skps = collect();
            $sumAk = 0.0;
        }

        $canApprove = false;
        if (!$hideDataForSupervisor && $skps->isNotEmpty()) {
            if ($user->isAdmin() || $user->isKepala()) {
                $canApprove = ($user->id !== $targetUser->id);
            } elseif ($user->isKasi() && $user->id !== $targetUser->id) {
                $canApprove = $user->canApproveOrEvaluate($targetUser);
            }
        }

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

        $masterKegiatans = MasterKegiatan::searchForPicker('', $targetUser, $this->tahun, 'skp', 25);
        $totalMasterKegiatan = MasterKegiatan::count();
        $arrayTahun = CkpTarget::getAvailableYears();

        return compact(
            'skps',
            'targetUser',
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
            'assignableTeams'
        ) + ['tahun' => $this->tahun, 'filterPegawai' => $this->filterPegawai];
    }

    private function dispatchRefreshed(): void
    {
        $data = $this->buildDataPayload();
        $this->dispatch('skp-refreshed', [
            'masterKegiatans' => $data['masterKegiatans'],
        ]);
    }

    public function deleteSkp(int $skpId): void
    {
        $user = Auth::user();
        $skp = SkpTahunan::findOrFail($skpId);

        if ($user->isStaf()) {
            abort(403, 'Anggota Tim tidak dapat menghapus butir SKP.');
        }

        if ($user->isKasi()) {
            $targetOwner = User::find($skp->user_id);
            if ($skp->user_id !== $user->id) {
                if (!$targetOwner || !$user->canApproveOrEvaluate($targetOwner)) {
                    abort(403);
                }
                $ledIds = CkpTarget::getLedTeamIdsForLeader($user);
                if (!$skp->tim_kerja_id || !in_array((int) $skp->tim_kerja_id, $ledIds, true)) {
                    abort(403, 'Anda hanya berhak menghapus SKP untuk Tim Kerja yang Anda pimpin.');
                }
            } elseif ($skp->status === 'disetujui') {
                $this->errorMessage = 'Item SKP yang sudah disetujui tidak dapat dihapus.';
                return;
            }
        }

        $skp->delete();
        $this->errorMessage = null;
        $this->flashMessage = 'Item SKP berhasil dihapus.';
        $this->dispatchRefreshed();
    }

    public function ajukan(): void
    {
        $user = Auth::user();
        if ($user->isStaf()) {
            abort(403, 'Anggota Tim tidak dapat mengajukan SKP.');
        }

        $count = SkpTahunan::where('user_id', $user->id)->where('tahun', $this->tahun)->count();
        if ($count === 0) {
            $this->errorMessage = 'Belum ada target kegiatan SKP untuk diajukan.';
            return;
        }

        SkpTahunan::where('user_id', $user->id)
            ->where('tahun', $this->tahun)
            ->update([
                'status' => 'diajukan',
                'catatan_approval' => null,
            ]);

        $this->errorMessage = null;
        $this->flashMessage = 'Sasaran Kinerja Pegawai (SKP) tahun ' . $this->tahun . ' berhasil diajukan ke atasan penilai.';
        $this->dispatchRefreshed();
    }

    public function approve(): void
    {
        $currentUser = Auth::user();
        ['targetUser' => $targetUser] = $this->buildDataPayload();

        $authorized = ($currentUser->isAdmin() || $currentUser->isKepala())
            ? ($currentUser->id !== $targetUser->id)
            : ($currentUser->isKasi() && $currentUser->canApproveOrEvaluate($targetUser));

        if (!$authorized) {
            abort(403, 'Anda tidak memiliki hak untuk menyetujui SKP pegawai ini.');
        }

        $count = SkpTahunan::where('user_id', $targetUser->id)->where('tahun', $this->tahun)->count();
        if ($count === 0) {
            $this->errorMessage = 'Pegawai bersangkutan belum memiliki butir target SKP di tahun ' . $this->tahun . '.';
            return;
        }

        SkpTahunan::where('user_id', $targetUser->id)
            ->where('tahun', $this->tahun)
            ->update([
                'status' => 'disetujui',
                'approved_by' => $currentUser->id,
                'approved_at' => now(),
                'catatan_approval' => null,
            ]);

        $this->errorMessage = null;
        $this->flashMessage = 'Sasaran Kinerja Pegawai (SKP) ' . $targetUser->nama_lengkap . ' tahun ' . $this->tahun . ' berhasil disetujui.';
        $this->dispatchRefreshed();
    }

    public function batalApprove(): void
    {
        $currentUser = Auth::user();
        ['targetUser' => $targetUser] = $this->buildDataPayload();

        $authorized = ($currentUser->isAdmin() || $currentUser->isKepala())
            ? ($currentUser->id !== $targetUser->id)
            : ($currentUser->isKasi() && $currentUser->canApproveOrEvaluate($targetUser));

        if (!$authorized) {
            abort(403, 'Anda tidak memiliki hak untuk membatalkan persetujuan SKP pegawai ini.');
        }

        SkpTahunan::where('user_id', $targetUser->id)
            ->where('tahun', $this->tahun)
            ->update([
                'status' => 'draft',
                'approved_by' => null,
                'approved_at' => null,
            ]);

        $this->errorMessage = null;
        $this->flashMessage = 'Persetujuan SKP ' . $targetUser->nama_lengkap . ' tahun ' . $this->tahun . ' telah dibatalkan.';
        $this->dispatchRefreshed();
    }

    public function render()
    {
        return view('livewire.skp.skp-index', $this->buildDataPayload());
    }
}
