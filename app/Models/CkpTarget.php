<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class CkpTarget extends Model
{
    use HasFactory;

    public const MIN_YEAR = 2026;
    public const MAX_YEAR = 2036;

    /**
     * Rentang tahun standar untuk seluruh filter/dropdown aplikasi (mulai 2026 ke atas 10 tahun)
     */
    public static function getAvailableYears(): array
    {
        return range(self::MIN_YEAR, max(self::MAX_YEAR, (int) date('Y') + 1));
    }

    protected $table = 'ckp_targets';

    protected $fillable = [
        'user_id',
        'niplama',
        'bulan',
        'tahun',
        'tim_kerja_id',
        'created_by',
        'master_kegiatan_id',
        'uraian_kegiatan',
        'satuan',
        'target_kuantitas',
        'angka_kredit',
        'kode_butir',
        'jenis',
        'status',
        'keterangan',
    ];

    protected $casts = [
        'target_kuantitas' => 'decimal:2',
        'angka_kredit' => 'decimal:4',
        'bulan' => 'integer',
        'tahun' => 'integer',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function timKerja()
    {
        return $this->belongsTo(TimKerja::class, 'tim_kerja_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function masterKegiatan()
    {
        return $this->belongsTo(MasterKegiatan::class, 'master_kegiatan_id');
    }

    public function realisasi()
    {
        return $this->hasOne(CkpRealisasi::class, 'ckp_target_id');
    }

    /**
     * Target kegiatan anggota tim yang ditautkan ke target Kepala Tim ini
     */
    public function linkedMemberTargets()
    {
        return $this->belongsToMany(
            CkpTarget::class,
            'ckp_target_links',
            'leader_target_id',
            'member_target_id'
        )->withTimestamps();
    }

    /**
     * Target Kepala Tim yang menautkan target anggota ini
     */
    public function linkedLeaderTargets()
    {
        return $this->belongsToMany(
            CkpTarget::class,
            'ckp_target_links',
            'member_target_id',
            'leader_target_id'
        )->withTimestamps();
    }

    /**
     * Aturan tautan berbasis Tim Kerja & Nama Kegiatan (otomatis seluruh anggota tim)
     */
    public function teamLinkRules()
    {
        return $this->hasMany(CkpTargetTeamRule::class, 'leader_target_id');
    }

    /**
     * Ambil daftar Tim Kerja yang dipimpin oleh Kepala Tim ini
     */
    public static function getLedTeamsForLeader(User $leader)
    {
        $ledTeams = TimKerja::active()
            ->where('ketua_id', $leader->id)
            ->orderBy('urutan', 'asc')
            ->orderBy('nama_tim', 'asc')
            ->get();

        if ($ledTeams->isEmpty() && !empty($leader->tim_kerja) && $leader->tim_kerja !== '-') {
            $ledTeams = TimKerja::active()
                ->where('nama_tim', $leader->tim_kerja)
                ->orderBy('urutan', 'asc')
                ->get();
        }

        return $ledTeams;
    }

    /**
     * Daftar ID Tim Kerja yang dipimpin oleh Kepala/Ketua Tim ini
     */
    public static function getLedTeamIdsForLeader(User $leader): array
    {
        return static::getLedTeamsForLeader($leader)
            ->pluck('id')
            ->map(fn($id) => (int) $id)
            ->values()
            ->all();
    }

    /**
     * Daftar Tim Kerja yang dipimpin oleh $leader sekaligus diikuti oleh $member
     */
    public static function getSharedLedTeamsWithMember(User $leader, User $member)
    {
        $ledTeams = static::getLedTeamsForLeader($leader);
        if ($ledTeams->isEmpty() || !$member->pegawai) {
            return $ledTeams;
        }

        $memberTeamIds = $member->pegawai->timKerjas()
            ->pluck('tim_kerjas.id')
            ->map(fn($id) => (int) $id)
            ->all();
        $legacyTim = $member->pegawai->tim_kerja;

        $shared = $ledTeams->filter(function ($tim) use ($memberTeamIds, $legacyTim) {
            return in_array((int) $tim->id, $memberTeamIds, true)
                || (!empty($legacyTim) && $legacyTim !== '-' && $tim->nama_tim === $legacyTim);
        })->values();

        return $shared->isNotEmpty() ? $shared : $ledTeams;
    }

    /**
     * Scope query target agar Ketua Tim hanya melihat target dari Tim Kerja yang dipimpinnya
     */
    public function scopeForLeaderTeams($query, User $leader)
    {
        if (!$leader->isKasi()) {
            return $query;
        }

        $ledTeamIds = static::getLedTeamIdsForLeader($leader);
        if (empty($ledTeamIds)) {
            return $query->whereRaw('1 = 0');
        }

        return $query->whereIn('tim_kerja_id', $ledTeamIds);
    }

    /**
     * Cek apakah target ini boleh dikelola/dinilai oleh $leader
     */
    public function isManagedByLeader(User $leader): bool
    {
        if ($leader->isAdmin() || $leader->isKepala()) {
            return true;
        }

        if (!$leader->isKasi()) {
            return false;
        }

        if ((int) $this->user_id === (int) $leader->id) {
            return true;
        }

        $ledTeamIds = static::getLedTeamIdsForLeader($leader);
        return $this->tim_kerja_id !== null && in_array((int) $this->tim_kerja_id, $ledTeamIds, true);
    }

    /**
     * Ambil daftar user_id anggota tim untuk suatu Tim Kerja (atau seluruh bawahan jika null)
     */
    public static function getMemberUserIdsForTeam(User $leader, ?int $timKerjaId = null): array
    {
        if ($timKerjaId === null) {
            return User::subordinatesFor($leader)->pluck('id')->all();
        }

        $tim = TimKerja::find($timKerjaId);
        if (!$tim) {
            return [];
        }

        return User::whereHas('pegawai', function ($pq) use ($tim) {
                $pq->whereHas('timKerjas', fn($tq) => $tq->where('tim_kerjas.id', $tim->id))
                   ->orWhere('tim_kerja', $tim->nama_tim);
            })
            ->where('id', '!=', $leader->id)
            ->where('role', '!=', 'kepala')
            ->pluck('id')
            ->all();
    }

    /**
     * Bentuk key unik untuk pasangan (tim_kerja_id, uraian_kegiatan)
     */
    public static function makeTeamActivityKey(?int $timKerjaId, string $uraianKegiatan): string
    {
        $timPart = $timKerjaId !== null ? (string) $timKerjaId : 'all';
        $norm = mb_strtolower(trim($uraianKegiatan));
        return $timPart . '|' . sha1($norm);
    }

    /**
     * Selesaikan seluruh target anggota tim secara dinamis dari aturan (Tim + Nama Kegiatan)
     */
    public function resolveTeamMemberTargetsFromRules()
    {
        $rules = $this->relationLoaded('teamLinkRules')
            ? $this->teamLinkRules
            : $this->teamLinkRules()->with('timKerja')->get();

        if ($rules->isEmpty()) {
            return collect();
        }

        $leader = $this->relationLoaded('user') ? $this->user : $this->user()->first();
        if (!$leader) {
            return collect();
        }

        $memberCache = [];
        $matchedTargets = collect();

        foreach ($rules as $rule) {
            $cacheKey = $rule->tim_kerja_id !== null ? (string) $rule->tim_kerja_id : 'all';
            if (!array_key_exists($cacheKey, $memberCache)) {
                $memberCache[$cacheKey] = static::getMemberUserIdsForTeam($leader, $rule->tim_kerja_id);
            }

            $memberIds = $memberCache[$cacheKey];
            if (empty($memberIds)) {
                continue;
            }

            $normUraian = mb_strtolower(trim((string) $rule->uraian_kegiatan));
            $targets = static::whereIn('user_id', $memberIds)
                ->where('bulan', $this->bulan)
                ->where('tahun', $this->tahun)
                ->where('id', '!=', $this->id)
                ->whereRaw('LOWER(TRIM(uraian_kegiatan)) = ?', [$normUraian])
                ->with(['user', 'realisasi'])
                ->orderBy('user_id', 'asc')
                ->get();

            foreach ($targets as $mt) {
                $matchedTargets->put($mt->id, $mt);
            }
        }

        return $matchedTargets->values();
    }

    /**
     * Data pilihan Tim & Nama Kegiatan unik untuk modal Pilih Target Tim
     */
    public static function buildTeamActivityPickerData(User $leader, int $bulan, int $tahun): array
    {
        if (!$leader->isKasi()) {
            return ['hasSubordinates' => false, 'teams' => [], 'groups' => []];
        }

        $subordinateIds = User::subordinatesFor($leader)->pluck('id')->all();
        $hasSubordinates = !empty($subordinateIds);
        if (!$hasSubordinates) {
            return ['hasSubordinates' => false, 'teams' => [], 'groups' => []];
        }

        $ledTeams = static::getLedTeamsForLeader($leader);
        $teamsList = [];
        $teamBuckets = [];

        if ($ledTeams->isNotEmpty()) {
            foreach ($ledTeams as $tim) {
                $memberIds = static::getMemberUserIdsForTeam($leader, (int) $tim->id);
                $teamsList[] = [
                    'id' => (int) $tim->id,
                    'nama' => $tim->nama_tim,
                    'singkatan' => $tim->singkatan ?: $tim->nama_tim,
                ];
                $teamBuckets[] = [
                    'tim_kerja_id' => (int) $tim->id,
                    'tim_nama' => $tim->nama_tim,
                    'tim_singkatan' => $tim->singkatan ?: $tim->nama_tim,
                    'member_ids' => $memberIds,
                ];
            }
        } else {
            $teamsList[] = [
                'id' => null,
                'nama' => 'Tim Kerja Saya',
                'singkatan' => 'Tim Saya',
            ];
            $teamBuckets[] = [
                'tim_kerja_id' => null,
                'tim_nama' => 'Tim Kerja Saya',
                'tim_singkatan' => 'Tim Saya',
                'member_ids' => $subordinateIds,
            ];
        }

        $allMemberIds = collect($teamBuckets)->pluck('member_ids')->flatten()->unique()->values()->all();
        if (empty($allMemberIds)) {
            return ['hasSubordinates' => true, 'teams' => $teamsList, 'groups' => []];
        }

        $allMemberTargets = static::whereIn('user_id', $allMemberIds)
            ->where('bulan', $bulan)
            ->where('tahun', $tahun)
            ->with(['user', 'realisasi'])
            ->orderBy('uraian_kegiatan', 'asc')
            ->orderBy('user_id', 'asc')
            ->get();

        $targetsByUser = $allMemberTargets->groupBy('user_id');
        $groups = [];

        foreach ($teamBuckets as $bucket) {
            $timTargets = collect();
            foreach ($bucket['member_ids'] as $uid) {
                if ($targetsByUser->has($uid)) {
                    $timTargets = $timTargets->concat($targetsByUser->get($uid));
                }
            }

            if ($timTargets->isEmpty()) {
                continue;
            }

            $byUraian = $timTargets->groupBy(fn($mt) => mb_strtolower(trim((string) $mt->uraian_kegiatan)));

            foreach ($byUraian as $normUraian => $items) {
                $first = $items->first();
                $sumTarget = 0.0;
                $sumReal = 0.0;
                $members = [];

                foreach ($items as $mt) {
                    $mTgt = (float) $mt->target_kuantitas;
                    $isRejected = ($mt->realisasi && $mt->realisasi->status === 'ditolak');
                    $mReal = ($mt->realisasi && !$isRejected) ? (float) $mt->realisasi->realisasi_kuantitas : 0.0;
                    $mPct = $mTgt > 0 ? round(($mReal / $mTgt) * 100, 1) : 0.0;

                    $sumTarget += $mTgt;
                    $sumReal += $mReal;

                    $members[] = [
                        'user_name' => $mt->user?->nama_lengkap ?? $mt->user?->name ?? 'Pegawai',
                        'target' => $mTgt,
                        'realisasi' => $mReal,
                        'persen' => $mPct,
                        'status_realisasi' => $mt->realisasi?->status ?? 'draft',
                    ];
                }

                $pctGroup = $sumTarget > 0 ? round(($sumReal / $sumTarget) * 100, 1) : 0.0;
                $groups[] = [
                    'key' => static::makeTeamActivityKey($bucket['tim_kerja_id'], $first->uraian_kegiatan),
                    'tim_kerja_id' => $bucket['tim_kerja_id'],
                    'tim_nama' => $bucket['tim_nama'],
                    'tim_singkatan' => $bucket['tim_singkatan'],
                    'uraian_kegiatan' => $first->uraian_kegiatan,
                    'satuan' => $first->satuan ?: 'Dokumen',
                    'member_count' => count($members),
                    'sum_target' => round($sumTarget, 2),
                    'sum_realisasi' => round($sumReal, 2),
                    'persen' => $pctGroup,
                    'members' => $members,
                ];
            }
        }

        return [
            'hasSubordinates' => true,
            'teams' => $teamsList,
            'groups' => array_values($groups),
        ];
    }

    /**
     * Key aturan (Tim + Kegiatan) yang aktif pada target Kepala Tim ini
     */
    public function getSelectedTeamActivityKeys(): array
    {
        $rules = $this->relationLoaded('teamLinkRules')
            ? $this->teamLinkRules
            : $this->teamLinkRules()->get();

        return $rules->map(function ($r) {
            return static::makeTeamActivityKey(
                $r->tim_kerja_id !== null ? (int) $r->tim_kerja_id : null,
                (string) $r->uraian_kegiatan
            );
        })->values()->all();
    }

    /**
     * Hitung ringkasan progres gabungan dari seluruh target anggota tim yang ditautkan
     */
    public function getTeamProgressSummary(): array
    {
        $rules = $this->relationLoaded('teamLinkRules')
            ? $this->teamLinkRules
            : $this->teamLinkRules()->with('timKerja')->get();

        $isRuleBased = $rules->isNotEmpty();

        if ($isRuleBased) {
            $memberTargets = $this->resolveTeamMemberTargetsFromRules();
        } else {
            $memberTargets = $this->relationLoaded('linkedMemberTargets')
                ? $this->linkedMemberTargets
                : $this->linkedMemberTargets()->with(['user', 'realisasi'])->get();
        }

        // Filter proteksi anti-loop (tidak boleh menautkan diri sendiri atau user yang sama)
        $validMembers = $memberTargets->filter(function ($m) {
            return (int) $m->id !== (int) $this->id && (int) $m->user_id !== (int) $this->user_id;
        })->values();

        $ruleLabels = $rules->map(function ($r) {
            $timNama = $r->timKerja?->singkatan ?: ($r->timKerja?->nama_tim ?? 'Tim Kerja');
            return $timNama . ': ' . $r->uraian_kegiatan;
        })->values()->all();

        if (!$isRuleBased && $validMembers->isEmpty()) {
            return [
                'is_linked' => false,
                'is_rule_based' => false,
                'count' => 0,
                'rule_count' => 0,
                'rule_labels' => [],
                'sum_target' => 0.0,
                'sum_realisasi' => 0.0,
                'persen_tim' => 0.0,
                'details' => [],
            ];
        }

        if ($validMembers->isNotEmpty()) {
            $validMembers = new \Illuminate\Database\Eloquent\Collection($validMembers->all());
            $validMembers->loadMissing(['user', 'realisasi']);
        }

        $sumTarget = 0.0;
        $sumRealisasi = 0.0;
        $details = [];

        foreach ($validMembers as $m) {
            $mTarget = (float) $m->target_kuantitas;
            $mReal = ($m->realisasi && $m->realisasi->status !== 'ditolak')
                ? (float) $m->realisasi->realisasi_kuantitas
                : 0.0;

            $sumTarget += $mTarget;
            $sumRealisasi += $mReal;

            $details[] = [
                'id' => $m->id,
                'user_name' => $m->user?->nama_lengkap ?? $m->user?->name ?? 'Pegawai',
                'uraian' => $m->uraian_kegiatan,
                'satuan' => $m->satuan,
                'target_qty' => $mTarget,
                'realisasi_qty' => $mReal,
                'status' => $m->realisasi?->status ?? 'belum',
            ];
        }

        $persenTim = $sumTarget > 0 ? round(($sumRealisasi / $sumTarget) * 100, 2) : 0.0;

        return [
            'is_linked' => true,
            'is_rule_based' => $isRuleBased,
            'count' => $validMembers->count(),
            'rule_count' => $rules->count(),
            'rule_labels' => $ruleLabels,
            'sum_target' => $sumTarget,
            'sum_realisasi' => $sumRealisasi,
            'persen_tim' => $persenTim,
            'details' => $details,
        ];
    }

    /**
     * Sinkronkan nilai realisasi target Kepala Tim berdasarkan capaian gabungan anggota tim yang tertaut
     */
    /**
     * Hitung Angka Kredit Realisasi: AK Target dikali Kuantitas Realisasi
     */
    public static function hitungAkRealisasi(float $akTarget, float $realKuantitas): float
    {
        return round(max(0.0, $akTarget) * max(0.0, $realKuantitas), 4);
    }

    public function syncRealisasiFromTeam(): void
    {
        $summary = $this->getTeamProgressSummary();
        if (!$summary['is_linked']) {
            return;
        }

        $penilaian = CkpPenilaian::where('user_id', $this->user_id)
            ->where('bulan', $this->bulan)
            ->where('tahun', $this->tahun)
            ->first();

        // Jangan menimpa capaian yang sudah dinilai & disetujui final oleh atasan
        if ($penilaian && $penilaian->status_realisasi === 'disetujui') {
            return;
        }

        $this->loadMissing(['user.pegawai.jabatanFungsional', 'masterKegiatan', 'realisasi']);

        // Sinkronkan juga Target Kuantitas Ketua Tim dari Total Target Tim jika > 0
        $sumTargetTim = round((float) ($summary['sum_target'] ?? 0), 2);
        if ($sumTargetTim > 0 && abs((float) $this->target_kuantitas - $sumTargetTim) > 0.001) {
            $this->target_kuantitas = $sumTargetTim;
            $this->save();
        }

        $targetQty = (float) $this->target_kuantitas;
        $leaderRealQty = round((float) $summary['sum_realisasi'], 2);

        $akTarget = (float) $this->angka_kredit;
        if ($akTarget <= 0 && $this->masterKegiatan) {
            $akTarget = $this->masterKegiatan->getAngkaKreditForJenjang($this->user?->jabatanFungsional?->kode);
        }

        $persenQty = $targetQty > 0 ? round(($leaderRealQty / $targetQty) * 100, 2) : 100.0;
        $akRiil = static::hitungAkRealisasi($akTarget, $leaderRealQty);

        $existing = $this->realisasi;
        $owner = $this->user;

        CkpRealisasi::updateOrCreate(
            ['ckp_target_id' => $this->id],
            [
                'user_id' => $this->user_id,
                'niplama' => $owner?->niplama ?: ($owner?->username ?? ''),
                'bulan' => $this->bulan,
                'tahun' => $this->tahun,
                'realisasi_kuantitas' => $leaderRealQty,
                'persen_kuantitas' => $persenQty,
                'kualitas' => $existing ? (float) $existing->kualitas : 100.00,
                'angka_kredit_riil' => $akRiil,
                'kode_butir' => $this->kode_butir,
                'keterangan' => $existing?->keterangan ?: $this->keterangan,
                'status' => $existing?->status ?? 'draft',
            ]
        );
    }

    /**
     * Sinkronkan seluruh target milik user (Kepala Tim) yang tertaut ke anggota tim pada bulan/tahun tertentu
     */
    public static function syncLeaderTargetsForUser(int $userId, int $bulan, int $tahun): void
    {
        $leaderTargets = static::where('user_id', $userId)
            ->where('bulan', $bulan)
            ->where('tahun', $tahun)
            ->where(function ($q) {
                $q->whereIn('id', DB::table('ckp_target_team_rules')->select('leader_target_id'))
                  ->orWhereIn('id', DB::table('ckp_target_links')->select('leader_target_id'));
            })
            ->with([
                'teamLinkRules.timKerja',
                'linkedMemberTargets.user',
                'linkedMemberTargets.realisasi',
                'realisasi',
                'masterKegiatan',
                'user.pegawai.jabatanFungsional',
            ])
            ->get();

        foreach ($leaderTargets as $lt) {
            $lt->syncRealisasiFromTeam();
        }
    }

    /**
     * Sinkronkan seluruh target Kepala Tim yang menautkan target milik anggota tertentu
     */
    public static function syncLeadersLinkedToUser(int $memberUserId, int $bulan, int $tahun): void
    {
        $memberTargetIds = static::where('user_id', $memberUserId)
            ->where('bulan', $bulan)
            ->where('tahun', $tahun)
            ->pluck('id');

        $legacyLeaderIds = collect();
        if ($memberTargetIds->isNotEmpty()) {
            $legacyLeaderIds = DB::table('ckp_target_links')
                ->whereIn('member_target_id', $memberTargetIds)
                ->pluck('leader_target_id');
        }

        $ruleLeaderIds = static::where('bulan', $bulan)
            ->where('tahun', $tahun)
            ->where('user_id', '!=', $memberUserId)
            ->whereIn('id', DB::table('ckp_target_team_rules')->select('leader_target_id'))
            ->pluck('id');

        $leaderTargetIds = $legacyLeaderIds->concat($ruleLeaderIds)->unique()->values();

        if ($leaderTargetIds->isEmpty()) {
            return;
        }

        $leaderTargets = static::whereIn('id', $leaderTargetIds)
            ->with([
                'teamLinkRules.timKerja',
                'linkedMemberTargets.user',
                'linkedMemberTargets.realisasi',
                'realisasi',
                'masterKegiatan',
                'user.pegawai.jabatanFungsional',
            ])
            ->get();

        foreach ($leaderTargets as $lt) {
            $lt->syncRealisasiFromTeam();
        }
    }

    /**
     * Hitung ulang status persetujuan target (CKP-T) global dari seluruh target pegawai di bulan/tahun berjalan
     */
    public static function syncPenilaianTargetStatus(int $userId, int $bulan, int $tahun, ?int $penilaiId = null): CkpPenilaian
    {
        $targets = static::where('user_id', $userId)
            ->where('bulan', $bulan)
            ->where('tahun', $tahun)
            ->get(['id', 'status']);

        $statusTarget = 'draft';
        $tglDisetujui = null;

        if ($targets->isNotEmpty()) {
            if ($targets->every(fn($t) => $t->status === 'disetujui')) {
                $statusTarget = 'disetujui';
                $tglDisetujui = now();
            } elseif ($targets->contains(fn($t) => $t->status === 'diajukan')) {
                $statusTarget = 'diajukan';
            }
        }

        $existing = CkpPenilaian::where('user_id', $userId)
            ->where('bulan', $bulan)
            ->where('tahun', $tahun)
            ->first();

        $payload = [
            'status_target' => $statusTarget,
            'tgl_disetujui_target' => $statusTarget === 'disetujui'
                ? ($existing?->tgl_disetujui_target ?? $tglDisetujui)
                : null,
        ];
        if ($penilaiId !== null) {
            $payload['penilai_id'] = $penilaiId;
        }

        return CkpPenilaian::updateOrCreate(
            ['user_id' => $userId, 'bulan' => $bulan, 'tahun' => $tahun],
            $payload
        );
    }

    /**
     * Hitung ulang rekap nilai CKP (kuantitas, kualitas, AK, beban kerja, kepatuhan) dan status_realisasi global
     */
    public static function syncPenilaianRealisasiSummary(
        User $targetUser,
        int $bulan,
        int $tahun,
        ?int $penilaiId = null,
        ?string $catatan = null,
        bool $preserveExistingNote = true
    ): CkpPenilaian {
        $allTargets = static::where('user_id', $targetUser->id)
            ->where('bulan', $bulan)
            ->where('tahun', $tahun)
            ->with(['masterKegiatan', 'realisasi'])
            ->orderBy('id', 'asc')
            ->get();

        $totalKualitas = 0.0;
        $count = 0;
        $persenKuantitasList = [];
        $totalAkRiil = 0.0;

        foreach ($allTargets as $t) {
            $tQty = (float) $t->target_kuantitas;
            $rQty = (float) ($t->realisasi?->realisasi_kuantitas ?? 0.0);
            $kualitas = (float) ($t->realisasi?->kualitas ?? 100.0);

            $akTarget = (float) $t->angka_kredit;
            if ($akTarget <= 0 && $t->masterKegiatan) {
                $akTarget = $t->masterKegiatan->getAngkaKreditForJenjang($targetUser->jabatanFungsional?->kode);
            }
            $akRiil = $t->realisasi && $t->realisasi->angka_kredit_riil !== null
                ? (float) $t->realisasi->angka_kredit_riil
                : static::hitungAkRealisasi($akTarget, $rQty);

            $totalKualitas += $kualitas;
            $count++;
            if ($tQty > 0) {
                $persenKuantitasList[] = min(100.0, ($rQty / $tQty) * 100);
            }
            $totalAkRiil += $akRiil;
        }

        $rataKualitas = $count > 0 ? round($totalKualitas / $count, 2) : 100.00;
        $rataKuantitas = count($persenKuantitasList) > 0
            ? (array_sum($persenKuantitasList) / count($persenKuantitasList))
            : 100.00;

        $bebanKerja = MasterBebanKerja::hitungPoin((float) $totalAkRiil, $targetUser->jabatan_fungsional_id);

        $kepatuhans = CkpKepatuhan::where('user_id', $targetUser->id)
            ->where('bulan', $bulan)
            ->where('tahun', $tahun)
            ->get();
        $kepatuhanRasioList = [];
        foreach ($kepatuhans as $k) {
            if ($k->target > 0) {
                $kepatuhanRasioList[] = ($k->realisasi / $k->target);
            }
        }
        $avgKepatuhanRasio = count($kepatuhanRasioList) > 0
            ? (array_sum($kepatuhanRasioList) / count($kepatuhanRasioList))
            : 1.0;
        $kepatuhanPoin = round($avgKepatuhanRasio * 10, 2);

        $capaianKinerja = round((0.35 * $rataKuantitas) + (0.35 * $rataKualitas) + $bebanKerja + $kepatuhanPoin, 2);

        $statusRealisasi = 'draft';
        if ($allTargets->isNotEmpty()) {
            if ($allTargets->every(fn($t) => $t->realisasi && $t->realisasi->status === 'disetujui')) {
                $statusRealisasi = 'disetujui';
            } elseif ($allTargets->contains(fn($t) => $t->realisasi && $t->realisasi->status === 'ditolak')) {
                $statusRealisasi = 'ditolak';
            } elseif ($allTargets->contains(fn($t) => $t->realisasi && $t->realisasi->status === 'diajukan')) {
                $statusRealisasi = 'diajukan';
            }
        }

        $existing = CkpPenilaian::where('user_id', $targetUser->id)
            ->where('bulan', $bulan)
            ->where('tahun', $tahun)
            ->first();

        $payload = [
            'rata_kualitas' => $statusRealisasi === 'ditolak' ? 0.00 : $rataKualitas,
            'capaian_kinerja' => $statusRealisasi === 'ditolak' ? 0.00 : $capaianKinerja,
            'capaian_kepatuhan' => round($avgKepatuhanRasio * 100, 2),
            'total_angka_kredit' => $totalAkRiil,
            'status_realisasi' => $statusRealisasi,
            'tgl_disetujui_realisasi' => $statusRealisasi === 'disetujui'
                ? ($existing?->tgl_disetujui_realisasi ?? now())
                : null,
        ];

        if ($penilaiId !== null) {
            $payload['penilai_id'] = $penilaiId;
        }
        if ($catatan !== null) {
            $payload['catatan_atasan'] = $catatan;
        } elseif ($preserveExistingNote && $existing) {
            $payload['catatan_atasan'] = $existing->catatan_atasan;
        }

        return CkpPenilaian::updateOrCreate(
            ['user_id' => $targetUser->id, 'bulan' => $bulan, 'tahun' => $tahun],
            $payload
        );
    }

    /**
     * Ambil daftar Ketua Tim penilai (+ singkatan Tim Kerja) dan Kepala BPS sebagai TTD Pejabat Penilai
     */
    public static function getPenilaiDisplayData(User $user, int $bulan, int $tahun): array
    {
        $ttdPenilai = User::with(['pegawai.golongan', 'golongan'])
            ->where('role', 'kepala')
            ->first();

        $assessors = [];

        $addTeam = function (?TimKerja $tim) use (&$assessors, $user) {
            if (!$tim || !$tim->ketua_id || (int) $tim->ketua_id === (int) $user->id) {
                return;
            }
            $ketua = $tim->relationLoaded('ketua') ? $tim->ketua : $tim->ketua()->first();
            if (!$ketua) {
                return;
            }
            $assessors[(int) $tim->id] = [
                'user_id' => (int) $ketua->id,
                'nama' => $ketua->nama_lengkap,
                'tim_singkatan' => $tim->singkatan ?: $tim->nama_tim,
            ];
        };

        // 1. Dari Tim Kerja yang memberi target pada bulan/tahun berjalan
        $targetTeams = static::where('user_id', $user->id)
            ->where('bulan', $bulan)
            ->where('tahun', $tahun)
            ->whereNotNull('tim_kerja_id')
            ->with('timKerja.ketua')
            ->get();

        foreach ($targetTeams as $t) {
            $addTeam($t->timKerja);
        }

        // 2. Dari keanggotaan aktif pegawai pada tabel pivot pegawai_tim_kerja
        if ($user->pegawai) {
            $memberTeams = $user->pegawai->timKerjas()
                ->active()
                ->with('ketua')
                ->get();
            foreach ($memberTeams as $mt) {
                $addTeam($mt);
            }
        }

        // 3. Fallback legacy tim_kerja
        if (empty($assessors) && !empty($user->tim_kerja) && $user->tim_kerja !== '-') {
            $legacyTim = TimKerja::where('nama_tim', $user->tim_kerja)->with('ketua')->first();
            $addTeam($legacyTim);
        }

        // 4. Penilai Kepatuhan: ambil dari creator_id kepatuhan yang sudah dinilai (status = '1'),
        //    atau fallback ke user yang diberi akses penilai kepatuhan (can_assess_kepatuhan = true)
        $kepCreatorIds = CkpKepatuhan::where('user_id', $user->id)
            ->where('bulan', $bulan)
            ->where('tahun', $tahun)
            ->where('status', '1')
            ->whereNotNull('creator_id')
            ->distinct()
            ->pluck('creator_id')
            ->filter(fn($id) => (int) $id !== (int) $user->id)
            ->values();

        if ($kepCreatorIds->isNotEmpty()) {
            $kepAssessors = User::with('pegawai')->whereIn('id', $kepCreatorIds)->get();
        } else {
            $kepAssessors = User::with('pegawai')
                ->where('can_assess_kepatuhan', true)
                ->where('id', '!=', $user->id)
                ->get();
        }

        foreach ($kepAssessors as $ka) {
            $existingKey = null;
            foreach ($assessors as $k => $item) {
                if (($item['user_id'] ?? null) === (int) $ka->id) {
                    $existingKey = $k;
                    break;
                }
            }
            if ($existingKey !== null) {
                if (!str_contains($assessors[$existingKey]['tim_singkatan'], 'Penilai Kepatuhan')) {
                    $assessors[$existingKey]['tim_singkatan'] .= ', Penilai Kepatuhan';
                }
            } else {
                $assessors['kep_' . $ka->id] = [
                    'user_id' => (int) $ka->id,
                    'nama' => $ka->nama_lengkap,
                    'tim_singkatan' => 'Penilai Kepatuhan',
                ];
            }
        }

        // 5. Untuk Ketua Tim / Kepala / pegawai tanpa tim, sertakan Kepala BPS
        if (($user->isKasi() || $user->isKepala() || empty($assessors)) && $ttdPenilai) {
            $hasKepala = false;
            foreach ($assessors as $k => $item) {
                if (($item['user_id'] ?? null) === (int) $ttdPenilai->id) {
                    $hasKepala = true;
                    break;
                }
            }
            if (!$hasKepala) {
                array_unshift($assessors, [
                    'user_id' => (int) $ttdPenilai->id,
                    'nama' => $ttdPenilai->nama_lengkap,
                    'tim_singkatan' => 'Kepala BPS',
                ]);
            }
        }

        return [
            'assessors' => array_values($assessors),
            'ttd_penilai' => $ttdPenilai,
        ];
    }
}
