<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>PPK_{{ $user->name }}_{{ $tahun }}</title>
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
            margin: 15px 0 5px 0;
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
        .ppk-summary-box {
            border: 1px solid #000;
            padding: 10px;
            margin-bottom: 20px;
            background: #fafafa;
        }
        .sign-table {
            width: 100%;
            margin-top: 30px;
            border-collapse: collapse;
        }
        .sign-table td {
            vertical-align: top;
            text-align: center;
            width: 33.33%;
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
        <h2>PENILAIAN PRESTASI KERJA PEGAWAI NEGERI SIPIL</h2>
        <h3>BADAN PUSAT STATISTIK KABUPATEN ASAHAN</h3>
        <h3>Jangka Waktu Penilaian: 1 Januari {{ $tahun }} s.d. 31 Desember {{ $tahun }}</h3>
    </div>

    <!-- IDENTITAS 3 PIHAK -->
    <table class="info-table">
        <tr>
            <td width="50%">
                <table width="100%">
                    <tr>
                        <td width="40%"><strong>1. Pegawai Yang Dinilai</strong></td>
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
                        <td>{{ $user->jabatan ?: $user->role_label }}</td>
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
                        <td width="40%"><strong>2. Pejabat Penilai</strong></td>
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

    <!-- RINGKASAN NILAI PRESTASI KERJA (PPK) -->
    <div class="ppk-summary-box">
        <table width="100%">
            <tr>
                <td width="30%"><strong>1. Nilai SKP (Bobot 60%)</strong></td>
                <td width="5%">:</td>
                <td width="20%">{{ number_format($nilaiSkp, 2) }} &times; 60% = <strong>{{ number_format(0.60 * $nilaiSkp, 2) }}</strong></td>
                <td width="45%" rowspan="3" align="center" style="border-left: 1px solid #000; padding-left: 15px;">
                    <div style="font-size: 11px; text-transform: uppercase; font-weight: bold;">NILAI PRESTASI KERJA (PPK):</div>
                    <div style="font-size: 26px; font-weight: bold; color: #1e3a8a; margin: 4px 0;">
                        {{ number_format($totalPpk, 2) }}
                    </div>
                    <div style="font-size: 11px;">
                        Kategori Sebutan: <strong style="text-transform: uppercase;">{{ $sebutanPpk }}</strong>
                    </div>
                </td>
            </tr>
            <tr>
                <td><strong>2. Nilai Perilaku Kerja (Bobot 40%)</strong></td>
                <td>:</td>
                <td>{{ number_format($nilaiPerilaku, 2) }} &times; 40% = <strong>{{ number_format(0.40 * $nilaiPerilaku, 2) }}</strong></td>
            </tr>
            <tr>
                <td colspan="3" style="font-size: 10px; color: #555; padding-top: 4px;">
                    Kriteria: &ge; 91.00 (Sangat Baik), 76.00 - 90.99 (Baik), 61.00 - 75.00 (Cukup), 51.00 - 60.00 (Sedang), &le; 50.00 (Buruk)
                </td>
            </tr>
        </table>
    </div>

    <!-- TABEL 1: CAPAIAN SASARAN KINERJA PEGAWAI (SKP) -->
    <div class="section-title">I. Capaian Sasaran Kinerja Pegawai (SKP)</div>
    <table class="data-table">
        <thead>
            <tr>
                <th width="25" rowspan="2">No</th>
                <th rowspan="2">Kegiatan Tugas Jabatan</th>
                <th colspan="3">Target SKP</th>
                <th colspan="3">Realisasi CKP</th>
                <th width="75" rowspan="2">Nilai Capaian</th>
            </tr>
            <tr>
                <th width="65">Kuantitas</th>
                <th width="50">Mutu (%)</th>
                <th width="55">Waktu</th>
                <th width="65">Kuantitas</th>
                <th width="50">Mutu (%)</th>
                <th width="55">Waktu</th>
            </tr>
        </thead>
        <tbody>
            @forelse($ppkItems as $idx => $item)
            <tr>
                <td align="center">{{ $idx + 1 }}</td>
                <td>
                    {{ $item['uraian'] }}
                    @if($item['is_tambahan'])
                        <span style="font-size: 9px; color: #b45309; font-weight: bold;">(Kegiatan Tambahan)</span>
                    @endif
                </td>
                <td align="center">{{ number_format($item['target_kuantitas'], 0) }} {{ $item['satuan'] }}</td>
                <td align="center">{{ number_format($item['target_kualitas'], 0) }}%</td>
                <td align="center">{{ $item['target_waktu'] }} {{ $item['satuan_waktu'] }}</td>
                <td align="center"><strong>{{ number_format($item['realisasi_kuantitas'], 0) }} {{ $item['satuan'] }}</strong></td>
                <td align="center"><strong>{{ number_format($item['realisasi_kualitas'], 1) }}%</strong></td>
                <td align="center">{{ $item['target_waktu'] }} {{ $item['satuan_waktu'] }}</td>
                <td align="center"><strong>{{ number_format($item['nilai_capaian'], 2) }}</strong></td>
            </tr>
            @empty
            <tr>
                <td colspan="9" align="center" style="padding: 10px;">Tidak ada data kegiatan SKP.</td>
            </tr>
            @endforelse
        </tbody>
        @if(count($ppkItems) > 0)
        <tfoot>
            <tr>
                <td colspan="8" align="right"><strong>NILAI CAPAIAN SKP (RATA-RATA):</strong></td>
                <td align="center"><strong>{{ number_format($nilaiSkp, 2) }}</strong></td>
            </tr>
        </tfoot>
        @endif
    </table>

    <!-- TABEL 2: PERILAKU KERJA (40%) -->
    <div class="section-title">II. Penilaian Perilaku Kerja (Bobot 40%)</div>
    <table class="data-table">
        <thead>
            <tr>
                <th width="25">No</th>
                <th>Unsur yang Dinilai</th>
                <th width="100">Nilai Angka</th>
                <th width="120">Sebutan</th>
            </tr>
        </thead>
        <tbody>
            @php
                $unsurs = [
                    ['no' => 1, 'nama' => 'Orientasi Pelayanan', 'nilai' => $perilaku?->orientasi_pelayanan],
                    ['no' => 2, 'nama' => 'Integritas', 'nilai' => $perilaku?->integritas],
                    ['no' => 3, 'nama' => 'Komitmen', 'nilai' => $perilaku?->komitmen],
                    ['no' => 4, 'nama' => 'Disiplin', 'nilai' => $perilaku?->disiplin],
                    ['no' => 5, 'nama' => 'Kerjasama', 'nilai' => $perilaku?->kerjasama],
                ];
                if ($isPejabat) {
                    $unsurs[] = ['no' => 6, 'nama' => 'Kepemimpinan (Pejabat Struktural)', 'nilai' => $perilaku?->kepemimpinan];
                }
            @endphp
            @foreach($unsurs as $u)
            @php
                $val = $u['nilai'] ?? 0;
                $seb = match(true) {
                    $val >= 91.0 => 'Sangat Baik',
                    $val > 75.0 => 'Baik',
                    $val > 60.0 => 'Cukup',
                    $val > 50.0 => 'Sedang',
                    default => $val > 0 ? 'Buruk' : 'Belum Dinilai',
                };
            @endphp
            <tr>
                <td align="center">{{ $u['no'] }}</td>
                <td>{{ $u['nama'] }}</td>
                <td align="center"><strong>{{ $u['nilai'] !== null ? number_format($val, 2) : '-' }}</strong></td>
                <td align="center">{{ $seb }}</td>
            </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr>
                <td colspan="2" align="right"><strong>JUMLAH RATA-RATA NILAI PERILAKU KERJA:</strong></td>
                <td align="center"><strong>{{ number_format($nilaiPerilaku, 2) }}</strong></td>
                <td align="center"><strong>
                    @php
                        echo match(true) {
                            $nilaiPerilaku >= 91.0 => 'Sangat Baik',
                            $nilaiPerilaku > 75.0 => 'Baik',
                            $nilaiPerilaku > 60.0 => 'Cukup',
                            $nilaiPerilaku > 50.0 => 'Sedang',
                            default => $nilaiPerilaku > 0 ? 'Buruk' : '-',
                        };
                    @endphp
                </strong></td>
            </tr>
        </tfoot>
    </table>

    <!-- TANDA TANGAN 3 PIHAK -->
    <table class="sign-table">
        <tr>
            <td>
                Pegawai Negeri Sipil Yang Dinilai,
                <div class="sign-space"></div>
                <strong>{{ $user->nama_lengkap }}</strong><br>
                NIP. {{ $user->nipbaru ?: $user->niplama }}
            </td>
            <td>
                Kisaran, 31 Desember {{ $tahun }}<br>
                Pejabat Penilai,
                <div class="sign-space"></div>
                <strong>{{ $penilai?->nama_lengkap ?? '.........................................' }}</strong><br>
                NIP. {{ $penilai?->nipbaru ?: ($penilai?->niplama ?? '...........................') }}
            </td>
            <td>
                Kisaran, 31 Desember {{ $tahun }}<br>
                Atasan Pejabat Penilai,
                <div class="sign-space"></div>
                <strong>{{ $atasanPenilai?->nama_lengkap ?? 'Kepala BPS Kabupaten Asahan' }}</strong><br>
                NIP. {{ $atasanPenilai?->nipbaru ?: ($atasanPenilai?->niplama ?? '...........................') }}
            </td>
        </tr>
    </table>

</body>
</html>
