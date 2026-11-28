<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>CKP_{{ $user->name }}_{{ $bulan }}_{{ $tahun }}</title>
    <style>
        body {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 11px;
            color: #000;
            background: #fff;
            margin: 20px;
            line-height: 1.3;
        }
        .header {
            text-align: center;
            margin-bottom: 20px;
        }
        .header h2 {
            margin: 0;
            font-size: 14px;
            text-transform: uppercase;
        }
        .header h3 {
            margin: 4px 0;
            font-size: 12px;
            font-weight: normal;
        }
        .info-table {
            width: 100%;
            margin-bottom: 15px;
            border-collapse: collapse;
        }
        .info-table td {
            padding: 3px 6px;
            vertical-align: top;
        }
        .section-title {
            font-size: 11px;
            font-weight: bold;
            margin: 10px 0 5px 0;
            text-transform: uppercase;
        }
        .data-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 15px;
        }
        .data-table th, .data-table td {
            border: 1px solid #000;
            padding: 5px 6px;
        }
        .data-table th {
            background-color: #f2f2f2;
            text-align: center;
            font-weight: bold;
        }
        .ckp-score-box {
            border: 1px solid #000;
            padding: 10px;
            margin-bottom: 20px;
            background: #fafafa;
        }
        .sign-table {
            width: 100%;
            margin-top: 25px;
            border-collapse: collapse;
        }
        .sign-table td {
            vertical-align: top;
            text-align: center;
            width: 50%;
        }
        .sign-space {
            height: 60px;
        }
        .no-print {
            margin-bottom: 20px;
            padding: 10px;
            background: #e2e8f0;
            border-radius: 8px;
            text-align: right;
        }
        .btn-print {
            background: #2563eb;
            color: #fff;
            padding: 8px 16px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-weight: bold;
            font-size: 12px;
        }
        .btn-close {
            background: #64748b;
            color: #fff;
            padding: 8px 14px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-weight: bold;
            font-size: 12px;
            margin-right: 6px;
        }
        @media print {
            .no-print { display: none !important; }
            body { margin: 0; }
        }
    </style>
</head>
<body>

    <div class="no-print">
        <button onclick="window.close()" class="btn-close">Tutup</button>
        <button onclick="window.print()" class="btn-print">&Downarrow; Cetak / Simpan PDF (Ctrl + P)</button>
    </div>

    <div class="header">
        <h2>CAPAIAN KINERJA PEGAWAI (CKP)</h2>
        <h3>BADAN PUSAT STATISTIK KABUPATEN ASAHAN</h3>
        <h3>Periode: 1 {{ $bulanNames[$bulan] }} {{ $tahun }} s.d. {{ cal_days_in_month(CAL_GREGORIAN, $bulan, $tahun) }} {{ $bulanNames[$bulan] }} {{ $tahun }}</h3>
    </div>

    <table class="info-table">
        <tr>
            <td width="50%">
                <table width="100%">
                    <tr>
                        <td width="35%"><strong>Pegawai Yang Dinilai</strong></td>
                        <td width="5%">:</td>
                        <td>{{ $user->nama_lengkap }}</td>
                    </tr>
                    <tr>
                        <td>NIP</td>
                        <td>:</td>
                        <td>{{ $user->nipbaru ?: $user->niplama }}</td>
                    </tr>
                    <tr>
                        <td>Pangkat/Golongan</td>
                        <td>:</td>
                        <td>{{ $user->golongan?->pangkat ?? '-' }} / {{ $user->golongan?->nama_golongan ?? '-' }}</td>
                    </tr>
                    <tr>
                        <td>Jabatan</td>
                        <td>:</td>
                        <td>{{ $user->jabatan ?: '-' }}</td>
                    </tr>
                    <tr>
                        <td>Unit Organisasi</td>
                        <td>:</td>
                        <td>BPS Kabupaten Asahan</td>
                    </tr>
                </table>
            </td>
            <td width="50%">
                <table width="100%">
                    <tr>
                        <td width="35%"><strong>Pejabat Penilai</strong></td>
                        <td width="5%">:</td>
                        <td>{{ $penilai?->nama_lengkap ?? '-' }}</td>
                    </tr>
                    <tr>
                        <td>NIP</td>
                        <td>:</td>
                        <td>{{ $penilai?->nipbaru ?: ($penilai?->niplama ?? '-') }}</td>
                    </tr>
                    <tr>
                        <td>Pangkat/Golongan</td>
                        <td>:</td>
                        <td>{{ $penilai?->golongan?->pangkat ?? '-' }} / {{ $penilai?->golongan?->nama_golongan ?? '-' }}</td>
                    </tr>
                    <tr>
                        <td>Jabatan</td>
                        <td>:</td>
                        <td>{{ $penilai?->jabatan ?: '-' }}</td>
                    </tr>
                    <tr>
                        <td>Unit Organisasi</td>
                        <td>:</td>
                        <td>BPS Kabupaten Asahan</td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    <!-- I. KEGIATAN UTAMA -->
    <div class="section-title">I. Kegiatan Utama</div>
    <table class="data-table">
        <thead>
            <tr>
                <th width="25" rowspan="2">No</th>
                <th rowspan="2">Uraian Kegiatan</th>
                <th width="50" rowspan="2">Satuan</th>
                <th colspan="3">Kuantitas</th>
                <th width="50" rowspan="2">Kualitas (%)</th>
                <th colspan="2">Angka Kredit</th>
                <th width="65" rowspan="2">Kode Butir</th>
            </tr>
            <tr>
                <th width="45">Target</th>
                <th width="45">Realisasi</th>
                <th width="45">%</th>
                <th width="50">Target</th>
                <th width="50">Realisasi</th>
            </tr>
        </thead>
        <tbody>
            @forelse($kegiatanUtama as $idx => $t)
            <tr>
                <td align="center">{{ $idx + 1 }}</td>
                <td>{{ $t->uraian_kegiatan }}</td>
                <td align="center">{{ $t->satuan }}</td>
                <td align="center">{{ number_format($t->target_kuantitas, 0) }}</td>
                <td align="center"><strong>{{ number_format($t->realisasi?->realisasi_kuantitas ?? 0, 0) }}</strong></td>
                <td align="center">{{ number_format($t->realisasi?->persen_kuantitas ?? 0, 1) }}%</td>
                <td align="center"><strong>{{ number_format($t->realisasi?->kualitas ?? 100, 0) }}%</strong></td>
                <td align="center">{{ number_format($t->angka_kredit, 4) }}</td>
                <td align="center"><strong>{{ number_format($t->realisasi?->angka_kredit_riil ?? 0, 4) }}</strong></td>
                <td align="center">{{ $t->kode_butir ?: '-' }}</td>
            </tr>
            @empty
            <tr>
                <td colspan="10" align="center" style="padding: 10px;">Tidak ada kegiatan utama.</td>
            </tr>
            @endforelse
        </tbody>
        @if($kegiatanUtama->isNotEmpty())
        <tfoot>
            <tr>
                <td colspan="7" align="right"><strong>JUMLAH ANGKA KREDIT UTAMA:</strong></td>
                <td align="center"><strong>{{ number_format($kegiatanUtama->sum('angka_kredit'), 4) }}</strong></td>
                <td align="center"><strong>{{ number_format($kegiatanUtama->sum(fn($t) => $t->realisasi?->angka_kredit_riil ?? 0), 4) }}</strong></td>
                <td></td>
            </tr>
        </tfoot>
        @endif
    </table>

    <!-- II. KEGIATAN TAMBAHAN (Jika Ada) -->
    @if($kegiatanTambahan->isNotEmpty())
    <div class="section-title">II. Kegiatan Tambahan</div>
    <table class="data-table">
        <thead>
            <tr>
                <th width="25" rowspan="2">No</th>
                <th rowspan="2">Uraian Kegiatan</th>
                <th width="50" rowspan="2">Satuan</th>
                <th colspan="3">Kuantitas</th>
                <th width="50" rowspan="2">Kualitas (%)</th>
                <th colspan="2">Angka Kredit</th>
                <th width="65" rowspan="2">Kode Butir</th>
            </tr>
            <tr>
                <th width="45">Target</th>
                <th width="45">Realisasi</th>
                <th width="45">%</th>
                <th width="50">Target</th>
                <th width="50">Realisasi</th>
            </tr>
        </thead>
        <tbody>
            @foreach($kegiatanTambahan as $idx => $t)
            <tr>
                <td align="center">{{ $idx + 1 }}</td>
                <td>{{ $t->uraian_kegiatan }}</td>
                <td align="center">{{ $t->satuan }}</td>
                <td align="center">{{ number_format($t->target_kuantitas, 0) }}</td>
                <td align="center"><strong>{{ number_format($t->realisasi?->realisasi_kuantitas ?? 0, 0) }}</strong></td>
                <td align="center">{{ number_format($t->realisasi?->persen_kuantitas ?? 0, 1) }}%</td>
                <td align="center"><strong>{{ number_format($t->realisasi?->kualitas ?? 100, 0) }}%</strong></td>
                <td align="center">{{ number_format($t->angka_kredit, 4) }}</td>
                <td align="center"><strong>{{ number_format($t->realisasi?->angka_kredit_riil ?? 0, 4) }}</strong></td>
                <td align="center">{{ $t->kode_butir ?: '-' }}</td>
            </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr>
                <td colspan="7" align="right"><strong>JUMLAH ANGKA KREDIT TAMBAHAN:</strong></td>
                <td align="center"><strong>{{ number_format($kegiatanTambahan->sum('angka_kredit'), 4) }}</strong></td>
                <td align="center"><strong>{{ number_format($kegiatanTambahan->sum(fn($t) => $t->realisasi?->angka_kredit_riil ?? 0), 4) }}</strong></td>
                <td></td>
            </tr>
        </tfoot>
    </table>
    @endif

    <!-- III. CATATAN KEPATUHAN -->
    @if($kepatuhans->isNotEmpty())
    <div class="section-title">III. Indikator Kepatuhan</div>
    <table class="data-table">
        <thead>
            <tr>
                <th width="25">No</th>
                <th>Indikator Kepatuhan</th>
                <th width="60">Target</th>
                <th width="60">Realisasi</th>
                <th width="60">Capaian (%)</th>
            </tr>
        </thead>
        <tbody>
            @foreach($kepatuhans as $idx => $kep)
            @php
                $pct = $kep->target > 0 ? min(100, ($kep->realisasi / $kep->target) * 100) : 100;
            @endphp
            <tr>
                <td align="center">{{ $idx + 1 }}</td>
                <td>{{ $kep->masterKepatuhan?->ket ?? 'Indikator Kepatuhan' }}</td>
                <td align="center">{{ $kep->target }} {{ $kep->masterKepatuhan?->satuan ?? 'Hari' }}</td>
                <td align="center"><strong>{{ $kep->realisasi }} {{ $kep->masterKepatuhan?->satuan ?? 'Hari' }}</strong></td>
                <td align="center"><strong>{{ number_format($pct, 1) }}%</strong></td>
            </tr>
            @endforeach
        </tbody>
    </table>
    @endif

    <!-- REKAPITULASI PENILAIAN CAPAIAN KINERJA (FORMULA RESMI BPS) -->
    <div class="ckp-score-box">
        <table width="100%">
            <tr>
                <td width="32%"><strong>1. Capaian Kuantitas (35%)</strong></td>
                <td width="3%">:</td>
                <td width="25%">{{ number_format($avgKuantitas, 2) }}% &times; 35% = <strong>{{ number_format($skorKuantitas, 2) }}</strong></td>
                <td width="40%" rowspan="4" align="center" style="border-left: 1px solid #000; padding-left: 15px;">
                    <div style="font-size: 11px; text-transform: uppercase; font-weight: bold;">NILAI CAPAIAN KINERJA PEGAWAI (CKP):</div>
                    @if($isRealisasiDisetujui && $totalCkpScore !== null)
                        <div style="font-size: 26px; font-weight: bold; color: #1e3a8a; margin: 4px 0;">
                            {{ number_format($totalCkpScore, 2) }}
                        </div>
                        <div style="font-size: 11px;">
                            Kategori: <strong>
                                @if($totalCkpScore >= 91) Sangat Baik
                                @elseif($totalCkpScore >= 76) Baik
                                @elseif($totalCkpScore >= 61) Cukup
                                @elseif($totalCkpScore >= 51) Sedang
                                @else Buruk
                                @endif
                            </strong>
                        </div>
                    @else
                        <div style="font-size: 15px; font-weight: bold; color: #d97706; margin: 8px 0;">
                            Menunggu Penilaian Atasan
                        </div>
                        <div style="font-size: 10px; color: #64748b;">(Belum Dinilai / Disetujui)</div>
                    @endif
                </td>
            </tr>
            <tr>
                <td><strong>2. Capaian Kualitas (35%)</strong></td>
                <td>:</td>
                <td>
                    @if($isRealisasiDisetujui && $avgKualitas !== null)
                        {{ number_format($avgKualitas, 2) }}% &times; 35% = <strong>{{ number_format($skorKualitas, 2) }}</strong>
                    @else
                        <span style="color: #64748b; font-style: italic;">Belum Dinilai Atasan</span>
                    @endif
                </td>
            </tr>
            <tr>
                <td><strong>3. Beban Kerja (AK) (20%)</strong></td>
                <td>:</td>
                <td>
                    @if(($totalAkTarget ?? 0) > 0)
                        ({{ number_format($totalAkRealisasi, 4) }} / {{ number_format($totalAkTarget, 4) }}) &times; 20% = <strong>{{ number_format($skorBebanKerja, 2) }}</strong> <span style="font-size: 10px; color: #555;">(Skala maks: 20)</span>
                    @else
                        (0.0000 / 0.0000) &times; 20% = <strong>0.00</strong> <span style="font-size: 10px; color: #555;">(Skala maks: 20)</span>
                    @endif
                </td>
            </tr>
            <tr>
                <td><strong>4. Kepatuhan Pegawai (10%)</strong></td>
                <td>:</td>
                <td>Skor: {{ number_format($kepatuhanScore, 1) }}% &times; 10% = <strong>{{ number_format($skorKepatuhan, 2) }}</strong> <span style="font-size: 10px; color: #555;">(Skala maks: 10)</span></td>
            </tr>
            <tr>
                <td colspan="4" style="font-size: 10px; color: #555; padding-top: 6px; border-top: 1px dotted #ccc;">
                    Kriteria Nilai CKP: &ge; 91.00 (Sangat Baik), 76.00 - 90.99 (Baik), 61.00 - 75.00 (Cukup), 51.00 - 60.00 (Sedang), &le; 50.00 (Buruk)
                </td>
            </tr>
            @if($penilaian && $penilaian->catatan_atasan)
            <tr>
                <td colspan="4" style="padding-top: 6px; font-style: italic;">
                    <strong>Catatan Atasan Penilai:</strong> "{{ $penilaian->catatan_atasan }}"
                </td>
            </tr>
            @endif
        </table>
    </div>

    <!-- TANDA TANGAN -->
    <table class="sign-table">
        <tr>
            <td>
                Pegawai yang Dinilai,
                <div class="sign-space"></div>
                <strong>{{ $user->nama_lengkap }}</strong><br>
                NIP. {{ $user->nipbaru ?: $user->niplama }}
            </td>
            <td>
                Kisaran, {{ $penilaian && $penilaian->tgl_disetujui_realisasi ? $penilaian->tgl_disetujui_realisasi->translatedFormat('d F Y') : date('t', mktime(0, 0, 0, $bulan, 1, $tahun)) . ' ' . $bulanNames[$bulan] . ' ' . $tahun }}<br>
                Pejabat Penilai,
                <div class="sign-space"></div>
                <strong>{{ $penilai?->nama_lengkap ?? '.........................................' }}</strong><br>
                NIP. {{ $penilai?->nipbaru ?: ($penilai?->niplama ?? '...........................') }}
            </td>
        </tr>
    </table>

</body>
</html>
