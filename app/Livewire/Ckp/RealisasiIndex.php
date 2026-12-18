<?php

namespace App\Livewire\Ckp;

use App\Models\CkpPenilaian;
use App\Models\CkpRealisasi;
use App\Models\CkpTarget;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Url;
use Livewire\Component;

class RealisasiIndex extends Component
{
    #[Url]
    public int $bulan;

    #[Url]
    public int $tahun;

    public array $items = [];
    public ?string $flashMessage = null;

    public function mount(): void
    {
        $this->bulan = (int) request()->input('bulan', $this->bulan ?? date('n'));
        $this->tahun = (int) request()->input('tahun', $this->tahun ?? date('Y'));
        $this->loadItems(false);
    }

    public function updatedBulan(): void
    {
        $this->flashMessage = null;
        $this->loadItems(true);
    }

    public function updatedTahun(): void
    {
        $this->flashMessage = null;
        $this->loadItems(true);
    }

    private function loadItems(bool $dispatchEvent = false): array
    {
        $user = Auth::user();

        CkpTarget::syncLeaderTargetsForUser($user->id, $this->bulan, $this->tahun);

        $targets = CkpTarget::where('user_id', $user->id)
            ->where('bulan', $this->bulan)
            ->where('tahun', $this->tahun)
            ->with(['timKerja', 'realisasi', 'masterKegiatan', 'teamLinkRules.timKerja', 'linkedMemberTargets.user', 'linkedMemberTargets.realisasi'])
            ->orderBy('id', 'asc')
            ->get();

        $penilaian = CkpPenilaian::firstOrCreate(
            ['user_id' => $user->id, 'bulan' => $this->bulan, 'tahun' => $this->tahun],
            ['status_target' => 'draft', 'status_realisasi' => 'draft']
        );

        foreach ($targets as $t) {
            if (!$t->realisasi) {
                $t->realisasi = CkpRealisasi::create([
                    'ckp_target_id' => $t->id,
                    'user_id' => $user->id,
                    'niplama' => $user->niplama ?: $user->username,
                    'bulan' => $this->bulan,
                    'tahun' => $this->tahun,
                    'realisasi_kuantitas' => 0,
                    'persen_kuantitas' => 0.00,
                    'kualitas' => 100.00,
                    'angka_kredit_riil' => 0.0000,
                    'kode_butir' => $t->kode_butir,
                    'keterangan' => $t->keterangan,
                    'status' => 'draft',
                ]);
            }
        }

        $this->items = [];
        foreach ($targets as $t) {
            $rQty = (float) ($t->realisasi?->realisasi_kuantitas ?? 0);
            $this->items[$t->id] = [
                'realisasi_kuantitas' => fmod($rQty, 1) == 0.0 ? (int) $rQty : $rQty,
                'kualitas' => (float) ($t->realisasi?->kualitas ?? 100),
                'keterangan' => (string) ($t->realisasi?->keterangan ?? ''),
            ];
        }

        $teamActivityPicker = $user->isKasi()
            ? CkpTarget::buildTeamActivityPickerData($user, $this->bulan, $this->tahun)
            : ['hasSubordinates' => false, 'teams' => [], 'groups' => []];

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

        if ($dispatchEvent) {
            $this->dispatch('ckp-realisasi-refreshed', [
                'teams' => $teamActivityPicker['teams'] ?? [],
                'groups' => $teamActivityPicker['groups'] ?? [],
                'ownMap' => $ownTargetsPayload,
            ]);
        }

        return compact('targets', 'penilaian', 'teamActivityPicker', 'ownTargetsPayload');
    }

    public function save(bool $showFlash = true): void
    {
        $user = Auth::user();
        $userId = (int) $user->id;

        foreach ($this->items as $targetId => $data) {
            $target = CkpTarget::where('id', $targetId)->where('user_id', $userId)->first();
            if (!$target) {
                continue;
            }
            if ($target->realisasi && $target->realisasi->status === 'disetujui') {
                continue;
            }

            $isLinkedToTeam = $target->teamLinkRules()->exists() || $target->linkedMemberTargets()->exists();
            $kualitas = min(100, max(0, (float) ($data['kualitas'] ?? 100)));
            if ($target->realisasi) {
                $target->realisasi->update([
                    'kualitas' => $kualitas,
                    'keterangan' => $data['keterangan'] ?? null,
                ]);
            }

            if ($isLinkedToTeam) {
                $target->syncRealisasiFromTeam();
            } else {
                $realKuantitas = max(0, (float) ($data['realisasi_kuantitas'] ?? 0));
                $targetKuantitas = (float) $target->target_kuantitas;

                $akTarget = (float) $target->angka_kredit;
                if ($akTarget <= 0 && $target->masterKegiatan) {
                    $akTarget = $target->masterKegiatan->getAngkaKreditForJenjang($user->jabatanFungsional?->kode);
                }

                $persen = $targetKuantitas > 0 ? round(($realKuantitas / $targetKuantitas) * 100, 2) : 100.00;
                $akRiil = CkpTarget::hitungAkRealisasi($akTarget, $realKuantitas);

                CkpRealisasi::updateOrCreate(
                    ['ckp_target_id' => $target->id],
                    [
                        'user_id' => $userId,
                        'niplama' => $user->niplama ?: $user->username,
                        'bulan' => $this->bulan,
                        'tahun' => $this->tahun,
                        'realisasi_kuantitas' => $realKuantitas,
                        'persen_kuantitas' => $persen,
                        'kualitas' => $kualitas,
                        'angka_kredit_riil' => $akRiil,
                        'kode_butir' => $target->kode_butir,
                        'keterangan' => $data['keterangan'] ?? null,
                    ]
                );
            }
        }

        CkpTarget::syncLeadersLinkedToUser($userId, $this->bulan, $this->tahun);
        $this->loadItems(true);

        if ($showFlash) {
            $this->flashMessage = 'Data realisasi capaian kinerja berhasil disimpan.';
        }
    }

    public function ajukan(): void
    {
        $this->save(false);

        $userId = (int) Auth::id();

        CkpTarget::syncLeaderTargetsForUser($userId, $this->bulan, $this->tahun);

        CkpRealisasi::where('user_id', $userId)
            ->where('bulan', $this->bulan)
            ->where('tahun', $this->tahun)
            ->where('status', '!=', 'disetujui')
            ->update(['status' => 'diajukan']);

        CkpTarget::syncLeadersLinkedToUser($userId, $this->bulan, $this->tahun);

        CkpPenilaian::updateOrCreate(
            ['user_id' => $userId, 'bulan' => $this->bulan, 'tahun' => $this->tahun],
            [
                'status_realisasi' => 'diajukan',
                'catatan_atasan' => null,
            ]
        );

        $this->loadItems(true);
        $this->flashMessage = 'Realisasi CKP-R berhasil diajukan ke atasan untuk penilaian.';
    }

    public function render()
    {
        $user = Auth::user();

        $targets = CkpTarget::where('user_id', $user->id)
            ->where('bulan', $this->bulan)
            ->where('tahun', $this->tahun)
            ->with(['timKerja', 'realisasi', 'masterKegiatan', 'teamLinkRules.timKerja', 'linkedMemberTargets.user', 'linkedMemberTargets.realisasi'])
            ->orderBy('id', 'asc')
            ->get();

        $penilaian = CkpPenilaian::firstOrCreate(
            ['user_id' => $user->id, 'bulan' => $this->bulan, 'tahun' => $this->tahun],
            ['status_target' => 'draft', 'status_realisasi' => 'draft']
        );

        $teamActivityPicker = $user->isKasi()
            ? CkpTarget::buildTeamActivityPickerData($user, $this->bulan, $this->tahun)
            : ['hasSubordinates' => false, 'teams' => [], 'groups' => []];
        $hasKasiSubordinates = $teamActivityPicker['hasSubordinates'];

        $bulanNames = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];

        $totalAkTarget = (float) $targets->sum('angka_kredit');
        $totalAkRealisasi = 0.0;
        foreach ($targets as $t) {
            $isLinked = $t->teamLinkRules->isNotEmpty() || $t->linkedMemberTargets->isNotEmpty();
            $rQty = $isLinked
                ? (float) ($t->realisasi?->realisasi_kuantitas ?? 0)
                : max(0.0, (float) ($this->items[$t->id]['realisasi_kuantitas'] ?? ($t->realisasi?->realisasi_kuantitas ?? 0)));
            $akTarget = (float) $t->angka_kredit;
            if ($akTarget <= 0 && $t->masterKegiatan) {
                $akTarget = $t->masterKegiatan->getAngkaKreditForJenjang($user->jabatanFungsional?->kode);
            }
            $totalAkRealisasi += CkpTarget::hitungAkRealisasi($akTarget, $rQty);
        }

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

        return view('livewire.ckp.realisasi-index', compact(
            'targets',
            'penilaian',
            'bulanNames',
            'totalAkTarget',
            'totalAkRealisasi',
            'teamActivityPicker',
            'hasKasiSubordinates',
            'ownTargetsPayload'
        ));
    }
}
