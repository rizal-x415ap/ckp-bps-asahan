<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>SKP_{{ $user->name }}_{{ $tahun }}</title>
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
        .data-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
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
        .sign-table {
            width: 100%;
            margin-top: 30px;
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
        <h2>SASARAN KINERJA PEGAWAI (SKP)</h2>
        <h3>BADAN PUSAT STATISTIK KABUPATEN ASAHAN</h3>
        <h3>Jangka Waktu Penilaian: 1 Januari {{ $tahun }} s.d. 31 Desember {{ $tahun }}</h3>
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
                        <td>{{ $user->jabatan ?: $user->role_label }}</td>
                    </tr>
                    <tr>
                        <td>Jenjang Fungsional</td>
                        <td>:</td>
                        <td>{{ $user->jabatanFungsional?->nama_jabatan ?: 'Umum / Struktural' }}</td>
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
                        <td>Jenjang Fungsional</td>
                        <td>:</td>
                        <td>{{ $penilai?->jabatanFungsional?->nama_jabatan ?: 'Struktural' }}</td>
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

    <table class="data-table">
        <thead>
            <tr>
                <th width="30" rowspan="2">No</th>
                <th rowspan="2">Kegiatan Tugas Jabatan</th>
                <th width="75" rowspan="2">Kode Butir</th>
                <th width="65" rowspan="2">Satuan AK</th>
                <th width="65" rowspan="2">Total AK</th>
                <th colspan="4">Target</th>
                <th width="75" rowspan="2">Biaya</th>
            </tr>
            <tr>
                <th width="55">Kuantitas</th>
                <th width="65">Satuan</th>
                <th width="55">Mutu (%)</th>
                <th width="65">Waktu</th>
            </tr>
        </thead>
        <tbody>
            @forelse($skps as $idx => $s)
            <tr>
                <td align="center">{{ $idx + 1 }}</td>
                <td>{{ $s->kegiatan_tugas_jabatan }}</td>
                <td align="center">{{ $s->kode_kegiatan_display }}</td>
                <td align="center">{{ number_format($s->angka_kredit, 3) }}</td>
                <td align="center"><strong>{{ number_format($s->angka_kredit * $s->target_kuantitas, 3) }}</strong></td>
                <td align="center">{{ number_format($s->target_kuantitas, 0) }}</td>
                <td align="center">{{ $s->satuan_kuantitas }}</td>
                <td align="center">{{ number_format($s->target_kualitas, 0) }}%</td>
                <td align="center">{{ $s->target_waktu }} {{ $s->satuan_waktu }}</td>
                <td align="center">{{ $s->target_biaya > 0 ? 'Rp ' . number_format($s->target_biaya, 0, ',', '.') : '-' }}</td>
            </tr>
            @empty
            <tr>
                <td colspan="10" align="center" style="padding: 20px;">Tidak ada target SKP tercatat untuk tahun {{ $tahun }}.</td>
            </tr>
            @endforelse
        </tbody>
        @if($skps->isNotEmpty())
        <tfoot>
            <tr>
                <td colspan="4" align="right"><strong>JUMLAH TOTAL ANGKA KREDIT:</strong></td>
                <td align="center"><strong>{{ number_format($sumAk, 3) }}</strong></td>
                <td colspan="5"></td>
            </tr>
        </tfoot>
        @endif
    </table>

    <table class="sign-table">
        <tr>
            <td>
                Pegawai Negeri Sipil Yang Dinilai,
                <div class="sign-space"></div>
                <strong>{{ $user->nama_lengkap }}</strong><br>
                NIP. {{ $user->nipbaru ?: $user->niplama }}
            </td>
            <td>
                Kisaran, 02 Januari {{ $tahun }}<br>
                Pejabat Penilai,
                <div class="sign-space"></div>
                <strong>{{ $penilai?->nama_lengkap ?? '.........................................' }}</strong><br>
                NIP. {{ $penilai?->nipbaru ?: ($penilai?->niplama ?? '...........................') }}
            </td>
        </tr>
    </table>

</body>
</html>
