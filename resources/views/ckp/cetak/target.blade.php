<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>CKP-T_{{ $user->name }}_{{ $bulan }}_{{ $tahun }}</title>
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
        @page {
            margin: 12mm 14mm 15mm 14mm;
            @top-left { content: ""; }
            @top-center { content: ""; }
            @top-right { content: ""; }
            @bottom-left { content: ""; }
            @bottom-center { content: ""; }
            @bottom-right {
                content: "Halaman " counter(page) " dari " counter(pages);
                font-family: Arial, Helvetica, sans-serif;
                font-size: 9px;
                color: #475569;
            }
        }
        @media print {
            * {
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
                color-adjust: exact !important;
            }
            .no-print { display: none !important; }
            body { margin: 0; }
            thead { display: table-header-group; }
            tfoot { display: table-row-group; }
            tr { page-break-inside: avoid; break-inside: avoid; }
        }
    </style>
</head>
<body>

    <div class="no-print">
        <button onclick="window.print()" class="btn-print">&Downarrow; Cetak / Simpan PDF (Ctrl + P)</button>
    </div>

    @include('ckp.cetak.partials.kop_header', [
        'title' => 'TARGET CAPAIAN KINERJA PEGAWAI (CKP-T)',
        'subtitle' => 'Bulan: ' . $bulanNames[$bulan] . ' ' . $tahun,
    ])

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
            <td width="50%" style="vertical-align: top;">
                @include('ckp.cetak.partials.penilai_info')
            </td>
        </tr>
    </table>

    <table class="data-table">
        <thead>
            <tr>
                <th width="30">No</th>
                <th>Kegiatan Tugas Jabatan</th>
                <th width="70">Satuan</th>
                <th width="60">Target Kuantitas</th>
                <th width="70">Angka Kredit</th>
                <th width="70">Kode Butir</th>
                <th width="100">Keterangan</th>
            </tr>
        </thead>
        <tbody>
            @if($targets->isEmpty())
            <tr>
                <td colspan="7" align="center" style="padding: 20px;">Tidak ada data target kegiatan.</td>
            </tr>
            @else
                @php
                    $utamaTargets = $kegiatanUtama ?? $targets->filter(fn($t) => $t->jenis === 'utama')->values();
                    $tambahanTargets = $kegiatanTambahan ?? $targets->filter(fn($t) => $t->jenis === 'tambahan')->values();
                    $kelompokTarget = [['label' => 'UTAMA', 'items' => $utamaTargets, 'emptyText' => 'Tidak ada kegiatan utama.']];
                    if ($tambahanTargets->isNotEmpty()) {
                        $kelompokTarget[] = ['label' => 'TAMBAHAN', 'items' => $tambahanTargets, 'emptyText' => 'Tidak ada kegiatan tambahan.'];
                    }
                @endphp
                @foreach($kelompokTarget as $kelompok)
                    <tr style="background-color: #eef2ff;">
                        <td colspan="7"><strong>{{ $kelompok['label'] }}</strong></td>
                    </tr>
                    @forelse($kelompok['items'] as $idx => $t)
                    <tr>
                        <td align="center">{{ $idx + 1 }}</td>
                        <td>{{ $t->uraian_kegiatan }}</td>
                        <td align="center">{{ $t->satuan }}</td>
                        <td align="center"><strong>{{ number_format($t->target_kuantitas, 0) }}</strong></td>
                        <td align="center">{{ number_format($t->angka_kredit, 4) }}</td>
                        <td align="center">{{ $t->kode_butir ?: '-' }}</td>
                        <td>{{ $t->keterangan ?: '-' }}</td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" align="center" style="padding: 10px;">{{ $kelompok['emptyText'] }}</td>
                    </tr>
                    @endforelse
                @endforeach
            @endif
        </tbody>
        @if($targets->isNotEmpty())
        <tfoot>
            <tr>
                <td colspan="4" align="right"><strong>JUMLAH ANGKA KREDIT:</strong></td>
                <td align="center"><strong>{{ number_format($totalAk, 4) }}</strong></td>
                <td colspan="2"></td>
            </tr>
        </tfoot>
        @endif
    </table>

    <table class="sign-table">
        <tr>
            <td>
                Pegawai yang Dinilai,
                <div class="sign-space"></div>
                <strong>{{ $user->nama_lengkap }}</strong><br>
                NIP. {{ $user->nipbaru ?: $user->niplama }}
            </td>
            @php $signPenilai = $ttdPenilai ?? $penilai; @endphp
            <td>
                Kisaran, {{ $penilaian && $penilaian->tgl_disetujui_target ? $penilaian->tgl_disetujui_target->translatedFormat('d F Y') : '01 ' . $bulanNames[$bulan] . ' ' . $tahun }}<br>
                Pejabat Penilai,
                <div class="sign-space"></div>
                <strong>{{ $signPenilai?->nama_lengkap ?? '.........................................' }}</strong><br>
                NIP. {{ $signPenilai?->nipbaru ?: ($signPenilai?->niplama ?? '...........................') }}
            </td>
        </tr>
    </table>

</body>
</html>
