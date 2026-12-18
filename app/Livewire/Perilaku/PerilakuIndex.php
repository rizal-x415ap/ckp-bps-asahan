<?php

namespace App\Livewire\Perilaku;

use App\Models\CkpTarget;
use App\Models\PerilakuKerja;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Url;
use Livewire\Component;

class PerilakuIndex extends Component
{
    #[Url(as: 'user_id')]
    public ?int $userId = null;

    #[Url]
    public int $tahun;

    public $orientasi_pelayanan = 80.00;
    public $integritas = 80.00;
    public $komitmen = 80.00;
    public $disiplin = 80.00;
    public $kerjasama = 80.00;
    public $kepemimpinan = null;

    public ?string $flashMessage = null;
    public ?string $errorMessage = null;

    public function mount(): void
    {
        $this->tahun = (int) request()->input('tahun', $this->tahun ?? date('Y'));
        if (request()->has('user_id')) {
            $this->userId = (int) request()->input('user_id');
        }
        $this->loadPerilakuValues();
    }

    public function updatedUserId(): void
    {
        $this->flashMessage = null;
        $this->errorMessage = null;
        $this->resetValidation();
        $this->loadPerilakuValues();
    }

    public function updatedTahun(): void
    {
        $this->flashMessage = null;
        $this->errorMessage = null;
        $this->resetValidation();
        $this->loadPerilakuValues();
    }

    private function resolveContext(): array
    {
        $penilai = Auth::user();

        $query = User::whereHas('pegawai');
        if ($penilai->isAdmin() || $penilai->isKepala()) {
            $query->where('id', '!=', $penilai->id);
        } else {
            $query->subordinatesFor($penilai);
        }

        $subordinats = $query->orderBy('name', 'asc')->get();

        $selectedUserId = $this->userId ?: ($subordinats->first()?->id ?? $penilai->id);
        $targetUser = User::whereHas('pegawai')->find($selectedUserId) ?? $subordinats->first() ?? $penilai;

        if ($penilai->isKasi() && $targetUser->id !== $penilai->id && !$penilai->canApproveOrEvaluate($targetUser)) {
            $targetUser = $subordinats->first() ?? $penilai;
        }

        $this->userId = $targetUser->id;

        $perilaku = PerilakuKerja::firstOrCreate(
            ['user_id' => $targetUser->id, 'tahun' => $this->tahun],
            [
                'penilai_id' => $penilai->id,
                'orientasi_pelayanan' => 80.00,
                'integritas' => 80.00,
                'komitmen' => 80.00,
                'disiplin' => 80.00,
                'kerjasama' => 80.00,
                'kepemimpinan' => in_array($targetUser->role, ['kasi', 'kepala']) ? 80.00 : null,
            ]
        );

        $arrayTahun = CkpTarget::getAvailableYears();

        return compact('penilai', 'targetUser', 'subordinats', 'perilaku', 'arrayTahun');
    }

    private function loadPerilakuValues(): void
    {
        ['perilaku' => $perilaku] = $this->resolveContext();

        $this->orientasi_pelayanan = (float) $perilaku->orientasi_pelayanan;
        $this->integritas = (float) $perilaku->integritas;
        $this->komitmen = (float) $perilaku->komitmen;
        $this->disiplin = (float) $perilaku->disiplin;
        $this->kerjasama = (float) $perilaku->kerjasama;
        $this->kepemimpinan = $perilaku->kepemimpinan !== null ? (float) $perilaku->kepemimpinan : null;
    }

    public function save(): void
    {
        $penilai = Auth::user();
        ['targetUser' => $targetUser] = $this->resolveContext();

        if ($penilai->isKasi() && !$penilai->canApproveOrEvaluate($targetUser)) {
            abort(403, 'Akses ditolak. Anda hanya berhak menilai perilaku pegawai dari tim yang Anda kelola.');
        }

        $validated = $this->validate([
            'orientasi_pelayanan' => 'required|numeric|min:0|max:100',
            'integritas' => 'required|numeric|min:0|max:100',
            'komitmen' => 'required|numeric|min:0|max:100',
            'disiplin' => 'required|numeric|min:0|max:100',
            'kerjasama' => 'required|numeric|min:0|max:100',
            'kepemimpinan' => 'nullable|numeric|min:0|max:100',
        ]);

        PerilakuKerja::updateOrCreate(
            ['user_id' => $targetUser->id, 'tahun' => $this->tahun],
            [
                'penilai_id' => Auth::id(),
                'orientasi_pelayanan' => $validated['orientasi_pelayanan'],
                'integritas' => $validated['integritas'],
                'komitmen' => $validated['komitmen'],
                'disiplin' => $validated['disiplin'],
                'kerjasama' => $validated['kerjasama'],
                'kepemimpinan' => ($validated['kepemimpinan'] !== '' && $validated['kepemimpinan'] !== null) ? $validated['kepemimpinan'] : null,
            ]
        );

        $this->errorMessage = null;
        $this->flashMessage = 'Penilaian Perilaku Kerja berhasil disimpan.';
        $this->loadPerilakuValues();
    }

    public function render()
    {
        $data = $this->resolveContext();
        return view('livewire.perilaku.perilaku-index', $data + ['tahun' => $this->tahun]);
    }
}
