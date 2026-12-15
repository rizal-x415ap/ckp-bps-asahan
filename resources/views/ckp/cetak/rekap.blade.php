<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Rekap_CKP_{{ $tahun }}</title>
    <style>
        @page {
            size: landscape;
            margin: 12mm 12mm 14mm 12mm;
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
        body {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 10px;
            color: #000;
            background: #fff;
            margin: 15px;
            line-height: 1.25;
        }
        .header {
            text-align: center;
            margin-bottom: 15px;
        }
        .header h2 {
            margin: 0;
            font-size: 13px;
            text-transform: uppercase;
        }
        .header h3 {
            margin: 3px 0;
            font-size: 11px;
            font-weight: normal;
        }
        .data-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }
        .data-table th, .data-table td {
            border: 1px solid #000;
            padding: 4px 5px;
        }
        .data-table th {
            background-color: #f2f2f2;
            text-align: center;
            font-weight: bold;
        }
        .sign-table {
            width: 100%;
            margin-top: 20px;
            border-collapse: collapse;
        }
        .sign-table td {
            vertical-align: top;
            text-align: center;
        }
        .sign-space {
            height: 50px;
        }
        .no-print {
            margin-bottom: 15px;
            padding: 8px 12px;
            background: #e2e8f0;
            border-radius: 8px;
            text-align: right;
        }
        .btn-print {
            background: #2563eb;
            color: #fff;
            padding: 6px 14px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-weight: bold;
            font-size: 11px;
        }
        .btn-close {
            background: #64748b;
            color: #fff;
            padding: 6px 12px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-weight: bold;
            font-size: 11px;
            margin-right: 6px;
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
            tr { page-break-inside: avoid; break-inside: avoid; }
        }
    </style>
</head>
<body>

    <div class="no-print">
        <button onclick="window.close()" class="btn-close">Tutup</button>
        <button onclick="window.print()" class="btn-print">&Downarrow; Cetak / Simpan PDF (Ctrl + P)</button>
    </div>

    @include('ckp.cetak.partials.kop_header', [
        'title' => 'REKAPITULASI CAPAIAN KINERJA PEGAWAI (CKP)',
        'subtitle' => 'Tahun Penilaian: ' . $tahun,
    ])

    <table class="data-table">
        <thead>
            <tr>
                <th width="25">No</th>
                <th>Nama Pegawai</th>
                <th width="110">NIP</th>
                <th width="110">Tim Kerja</th>
                <th width="32">Jan</th>
                <th width="32">Feb</th>
                <th width="32">Mar</th>
                <th width="32">Apr</th>
                <th width="32">Mei</th>
                <th width="32">Jun</th>
                <th width="32">Jul</th>
                <th width="32">Ags</th>
                <th width="32">Sep</th>
                <th width="32">Okt</th>
                <th width="32">Nov</th>
                <th width="32">Des</th>
                <th width="45">Rata2</th>
            </tr>
        </thead>
        <tbody>
            @forelse($users as $idx => $u)
            @php
                $item = $rekapMatrix[$u->id] ?? null;
                $rata = $item['rata_tahunan'] ?? 0;
            @endphp
            <tr>
                <td align="center">{{ $idx + 1 }}</td>
                <td><strong>{{ $u->nama_lengkap }}</strong></td>
                <td align="center">{{ $u->nipbaru ?: ($u->niplama ?: '-') }}</td>
                <td>{{ $u->tim_kerja ?: ($u->jabatan ?: '-') }}</td>
                @for($m = 1; $m <= 12; $m++)
                    @php
                        $sc = $item['scores'][$m] ?? 0;
                    @endphp
                    <td align="center">{{ $sc > 0 ? number_format($sc, 0) : '-' }}</td>
                @endfor
                <td align="center"><strong>{{ $rata > 0 ? number_format($rata, 2) : '-' }}</strong></td>
            </tr>
            @empty
            <tr>
                <td colspan="17" align="center" style="padding: 20px;">Tidak ada data pegawai.</td>
            </tr>
            @endforelse
        </tbody>
    </table>

    <table class="sign-table">
        <tr>
            <td width="65%"></td>
            <td width="35%">
                Kisaran, 31 Desember {{ $tahun }}<br>
                Kepala Badan Pusat Statistik<br>Kabupaten Asahan,
                <div class="sign-space"></div>
                <strong>{{ $kepala?->nama_lengkap ?? 'Rahmat Gustiar, S.Si., M.Si.' }}</strong><br>
                NIP. {{ $kepala?->nipbaru ?: ($kepala?->niplama ?? '...........................') }}
            </td>
        </tr>
    </table>

</body>
</html>
