<?php

namespace App\Livewire\Kepatuhan;

use App\Models\CkpKepatuhan;
use App\Models\CkpTarget;
use App\Models\TimKerja;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Url;
use Livewire\Component;

class KepatuhanIndex extends Component
{
    #[Url]
    public int $bulan;

    #[Url]
    public int $tahun;

    #[Url(as: 'filter_pegawai')]
    public ?string $filterPegawai = null;

    #[Url(as: 'user_id')]
    public ?int $userId = null;

    public array $items = [];
    public ?string $flashMessage = null;

    public function mount(): void
    {
        $user = Auth::user();
        if (!$user || !$user->canAccessKepatuhan()) {
            abort(403, 'Maaf, Anda tidak memiliki hak akses untuk membuka halaman Penilaian Kepatuhan.');
        }

        $this->bulan = (int) request()->input('bulan', $this->bulan ?? date('n'));
        $this->tahun = (int) request()->input('tahun', $this->tahun ?? date('Y'));

        if ($user->canAssessAllKepatuhan()) {
            $this->filterPegawai = request()->input('filter_pegawai', $this->filterPegawai ?? ($user->isKepala() ? 'kasi' : 'semua'));
        } else {
            $this->filterPegawai = null;
        }

        $this->loadItems();
    }

    public function updatedFilterPegawai(): void
    {
        $this->userId = null;
        $this->flashMessage = null;
        $this->loadItems();
    }

    public function updatedUserId(): void
    {
        $this->flashMessage = null;
        $this->loadItems();
    }

    public function updatedBulan(): void
    {
        $this->flashMessage = null;
        $this->loadItems();
    }

    public function updatedTahun(): void
    {
        $this->flashMessage = null;
        $this->loadItems();
    }

    private function getSubordinats(User $user)
    {
        $query = User::whereHas('pegawai')->orderBy('name', 'asc');

        if (!$user->can_assess_kepatuhan) {
            $query->where('id', '!=', $user->id);
        }

        if (!$user->canAssessAllKepatuhan()) {
            $query->where('role', '!=', 'kepala');
        } else {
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
        }

        return $query->get();
    }

    private function resolveTargetUser(User $user, $subordinats): User
    {
        if ($this->userId && $subordinats->contains('id', (int) $this->userId)) {
            return $subordinats->firstWhere('id', (int) $this->userId);
        }

        $target = $subordinats->first() ?? $user;
        $this->userId = $target->id;

        return $target;
    }

    private function loadItems(): void
    {
        $user = Auth::user();
        $subordinats = $this->getSubordinats($user);
        $targetUser = $this->resolveTargetUser($user, $subordinats);

        if ($targetUser && $targetUser->id) {
            CkpKepatuhan::ensureDefaultsForUser($targetUser->id, (int) $this->bulan, (int) $this->tahun, $user->id);
        }

        $kepatuhans = CkpKepatuhan::where('user_id', $targetUser->id)
            ->where('bulan', $this->bulan)
            ->where('tahun', $this->tahun)
            ->get();

        $this->items = [];
        foreach ($kepatuhans as $k) {
            $this->items[$k->id] = [
                'target' => (int) $k->target,
                'realisasi' => (int) $k->realisasi,
            ];
        }
    }

    public function save(string $action = 'setujui'): void
    {
        $user = Auth::user();
        if (!$user || !$user->canAccessKepatuhan()) {
            abort(403, 'Maaf, Anda tidak memiliki hak akses untuk menilai kepatuhan.');
        }

        $targetStatus = ($action === 'pending') ? '0' : '1';
        $affectedMonths = [];

        foreach ($this->items as $id => $data) {
            $kepatuhan = CkpKepatuhan::find($id);
            if ($kepatuhan) {
                $ownerUser = User::find($kepatuhan->user_id);
                if (!$ownerUser || !$user->canAssessKepatuhanFor($ownerUser)) {
                    abort(403, 'Anda tidak memiliki hak akses untuk menilai kepatuhan pegawai ini.');
                }

                $kepatuhan->update([
                    'target' => max(0, (int) ($data['target'] ?? $kepatuhan->target)),
                    'realisasi' => max(0, (int) ($data['realisasi'] ?? $kepatuhan->realisasi)),
                    'status' => $targetStatus,
                    'creator_id' => $user->id,
                ]);

                $key = $kepatuhan->user_id . '_' . $kepatuhan->bulan . '_' . $kepatuhan->tahun;
                $affectedMonths[$key] = [
                    'user_id' => (int) $kepatuhan->user_id,
                    'bulan' => (int) $kepatuhan->bulan,
                    'tahun' => (int) $kepatuhan->tahun,
                ];
            }
        }

        foreach ($affectedMonths as $m) {
            CkpKepatuhan::syncPenilaianSummary($m['user_id'], $m['bulan'], $m['tahun']);
        }

        $this->loadItems();

        $this->flashMessage = ($targetStatus === '1')
            ? 'Data kepatuhan pegawai berhasil dinilai dan disetujui.'
            : 'Status kepatuhan pegawai berhasil diubah menjadi Pending.';
    }

    public function render()
    {
        $user = Auth::user();
        $subordinats = $this->getSubordinats($user);
        $targetUser = $this->resolveTargetUser($user, $subordinats);

        $kepatuhans = CkpKepatuhan::where('user_id', $targetUser->id)
            ->where('bulan', $this->bulan)
            ->where('tahun', $this->tahun)
            ->with('masterKepatuhan')
            ->get();

        $bulanNames = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];
        $arrayTahun = CkpTarget::getAvailableYears();

        return view('livewire.kepatuhan.kepatuhan-index', compact(
            'kepatuhans',
            'targetUser',
            'subordinats',
            'bulanNames',
            'arrayTahun'
        ));
    }
}
