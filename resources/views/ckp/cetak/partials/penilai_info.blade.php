<table width="100%">
    <tr>
        <td width="35%" style="vertical-align: top;"><strong>Pejabat Penilai</strong></td>
        <td width="5%" style="vertical-align: top;">:</td>
        <td style="vertical-align: top;">
            @if(!empty($assessors))
                @foreach($assessors as $idx => $asr)
                    <div style="{{ $idx > 0 ? 'margin-top: 2px;' : '' }}">
                        @if(count($assessors) > 1){{ $idx + 1 }}. @endif{{ $asr['nama'] }} <strong>({{ $asr['tim_singkatan'] }})</strong>
                    </div>
                @endforeach
            @else
                {{ $penilai?->nama_lengkap ?? '-' }}
            @endif
        </td>
    </tr>
</table>
