<div class="space-y-6">

    <!-- Header & Filter (Disembunyikan saat Cetak) -->
    <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 p-5 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 print:hidden">
        <div>
            <h2 class="text-lg font-bold text-slate-800">Penilaian Prestasi Kerja Pegawai (PPK)</h2>
            <p class="text-xs text-slate-500">Integrasi nilai capaian Sasaran Kerja Pegawai (SKP 60%) dan Perilaku Kerja (40%) Tahun {{ $tahun }}</p>
        </div>

        <div class="flex flex-wrap items-center gap-3">
            <div class="flex flex-wrap items-center gap-2.5">
                @if(auth()->user()->isAdmin() || auth()->user()->isKepala() || auth()->user()->isKasi())
                <!-- Pemilih Pegawai -->
                <div class="inline-flex items-center rounded-xl border border-slate-300 bg-white shadow-xs overflow-hidden focus-within:ring-2 focus-within:ring-blue-500 focus-within:border-blue-600 transition-all">
                    <label for="user_id" class="flex items-center gap-1.5 px-3 py-1.5 bg-slate-50 border-r border-slate-200 text-xs font-bold text-slate-700 select-none">
                        <svg class="w-4 h-4 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
                        </svg>
                        <span>Pegawai:</span>
                    </label>
                    <select wire:model.live="userId" id="user_id"
                            class="py-1.5 pl-3 pr-8 text-xs font-bold text-slate-800 bg-white border-0 focus:ring-0 cursor-pointer hover:bg-slate-50/60 transition-colors max-w-[240px]">
                        @foreach($allUsers as $u)
                            <option value="{{ $u->id }}">
                                {{ $u->nama_lengkap }}
                            </option>
                        @endforeach
                    </select>
                </div>
                @endif

                <!-- Pemilih Tahun -->
                <div class="inline-flex items-center rounded-xl border border-slate-300 bg-white shadow-xs overflow-hidden focus-within:ring-2 focus-within:ring-blue-500 focus-within:border-blue-600 transition-all">
                    <label for="tahun" class="flex items-center gap-1.5 px-3 py-1.5 bg-slate-50 border-r border-slate-200 text-xs font-bold text-slate-700 select-none">
                        <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                        </svg>
                        <span>Tahun:</span>
                    </label>
                    <select wire:model.live="tahun" id="tahun"
                            class="py-1.5 pl-3 pr-7 text-xs font-bold text-slate-800 bg-white border-0 focus:ring-0 cursor-pointer hover:bg-slate-50/60 transition-colors">
                        @foreach($arrayTahun as $y)
                            <option value="{{ $y }}">{{ $y }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <a href="{{ route('ppk.cetak', [$targetUser->id, $tahun]) }}" target="_blank" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold shadow-xs transition-colors" title="Buka lembar cetak PPK rapi">
                <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path></svg>
                <span>Cetak PPK</span>
            </a>
        </div>
    </div>

    <!-- Header Formulir Khusus Cetak -->
    <div class="hidden print:block text-center mb-6">
        <h1 class="text-base font-bold text-slate-900 uppercase tracking-wider">PENILAIAN PRESTASI KERJA PEGAWAI NEGERI SIPIL</h1>
        <p class="text-xs text-slate-700">BADAN PUSAT STATISTIK KABUPATEN ASAHAN</p>
        <p class="text-xs text-slate-700 font-semibold">Jangka Waktu Penilaian: 1 Januari {{ $tahun }} s.d. 31 Desember {{ $tahun }}</p>
    </div>

    <!-- Konten Utama PPK dengan Loading Overlay -->
    <div class="space-y-6 relative">
        <div wire:loading.flex wire:target="userId,tahun"
             class="absolute inset-0 bg-white/60 backdrop-blur-[1px] z-10 items-center justify-center rounded-2xl print:hidden">
            <div class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-white border border-slate-200 shadow-md text-xs font-bold text-blue-700">
                <svg class="animate-spin w-4 h-4" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path></svg>
                <span>Memuat data PPK...</span>
            </div>
        </div>

        <!-- Identitas Pegawai -->
        <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 p-5 text-xs print:border-slate-400 print:shadow-none print:p-3">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="space-y-1.5">
                    <div class="flex"><span class="w-36 text-slate-500 font-medium print:text-black">Nama Pegawai</span><span class="font-bold text-slate-900 ml-1">: {{ $targetUser->nama_lengkap }}</span></div>
                    <div class="flex"><span class="w-36 text-slate-500 font-medium print:text-black">NIP</span><span class="font-semibold text-slate-800 ml-1">: {{ $targetUser->nipbaru ?: '-' }}</span></div>
                    <div class="flex"><span class="w-36 text-slate-500 font-medium print:text-black">Pangkat / Golongan</span><span class="font-semibold text-slate-800 ml-1">: {{ $targetUser->golongan ? $targetUser->golongan->nama_golongan . ' (' . $targetUser->golongan->pangkat . ')' : '-' }}</span></div>
                </div>
                <div class="space-y-1.5">
                    <div class="flex"><span class="w-36 text-slate-500 font-medium print:text-black">Jabatan</span><span class="font-semibold text-slate-800 ml-1">: {{ $targetUser->jabatan ?: $targetUser->role_label }}</span></div>
                    <div class="flex"><span class="w-36 text-slate-500 font-medium print:text-black">Jenjang Fungsional</span><span class="font-semibold text-slate-800 ml-1">: {{ $targetUser->jabatanFungsional?->nama_jabatan ?: 'Umum / Struktural' }}</span></div>
                    <div class="flex"><span class="w-36 text-slate-500 font-medium print:text-black">Unit Kerja</span><span class="font-semibold text-slate-800 ml-1">: BPS Kabupaten Asahan (1207)</span></div>
                </div>
            </div>
        </div>

        <!-- Ringkasan Nilai PPK (Formula ckp1207: 60% SKP + 40% Perilaku) -->
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 print:grid-cols-3">
            <div class="bg-white rounded-xl border border-slate-200/80 p-4 shadow-sm print:border-slate-400 print:shadow-none">
                <p class="text-xs font-semibold text-slate-500 uppercase print:text-black">1. Nilai Capaian SKP (Bobot 60%)</p>
                <p class="text-2xl font-black text-blue-600 mt-1 print:text-black">{{ number_format($nilaiSkp, 2) }}</p>
                <div class="flex items-center justify-between mt-1 text-xs text-slate-500 print:text-black">
                    <span>Kontribusi (x 60%): <strong>{{ number_format(0.60 * $nilaiSkp, 2) }}</strong></span>
                    <span class="font-semibold text-blue-700 bg-blue-50 px-2 py-0.5 rounded print:bg-transparent print:border print:border-black">{{ $sebutanSkp }}</span>
                </div>
            </div>

            <div class="bg-white rounded-xl border border-slate-200/80 p-4 shadow-sm print:border-slate-400 print:shadow-none">
                <p class="text-xs font-semibold text-slate-500 uppercase print:text-black">2. Nilai Perilaku Kerja (Bobot 40%)</p>
                <p class="text-2xl font-black text-indigo-600 mt-1 print:text-black">{{ number_format($nilaiPerilaku, 2) }}</p>
                <div class="flex items-center justify-between mt-1 text-xs text-slate-500 print:text-black">
                    <span>Kontribusi (x 40%): <strong>{{ number_format(0.40 * $nilaiPerilaku, 2) }}</strong></span>
                    <span class="font-semibold text-indigo-700 bg-indigo-50 px-2 py-0.5 rounded print:bg-transparent print:border print:border-black">
                        {{ $isPejabat ? '6 Aspek' : '5 Aspek' }}
                    </span>
                </div>
            </div>

            <div class="bg-gradient-to-br from-blue-600 to-indigo-700 text-white rounded-xl p-4 shadow-md print:bg-none print:text-black print:border print:border-black print:shadow-none">
                <p class="text-xs font-bold text-blue-100 uppercase print:text-black">Nilai Prestasi Kerja (PPK)</p>
                <p class="text-3xl font-black mt-1 print:text-black">{{ number_format($totalPpk, 2) }}</p>
                <p class="text-xs text-blue-100 mt-1 print:text-black flex items-center justify-between">
                    <span>Predikat Kinerja:</span>
                    <strong class="text-white print:text-black underline uppercase tracking-wide">{{ $sebutanPpk }}</strong>
                </p>
            </div>
        </div>

        <!-- Tabel Rincian Capaian SKP (Target vs Realisasi Sesuai ckp1207: ppk_view) -->
        <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 overflow-hidden print:border-slate-400 print:shadow-none">
            <div class="px-5 py-4 bg-slate-50 border-b border-slate-200 flex items-center justify-between print:bg-slate-100">
                <div>
                    <h3 class="text-xs font-bold text-slate-800 uppercase tracking-wider">Rincian Capaian Sasaran Kinerja Pegawai (SKP)</h3>
                    <p class="text-[11px] text-slate-500">Perbandingan Target Tahunan vs Realisasi Bulanan yang Disetujui</p>
                </div>
                <div class="text-[11px] font-bold text-slate-700">
                    Nilai Capaian SKP: <span class="text-blue-600 print:text-black">{{ number_format($nilaiSkp, 2) }}</span> ({{ $sebutanSkp }})
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs print:border print:border-slate-400">
                    <thead>
                        <tr class="bg-slate-100 border-b border-slate-200 text-slate-700 font-semibold print:bg-slate-200 print:border-slate-400">
                            <th rowspan="2" class="py-2.5 px-3 text-center w-10 border-r border-slate-200 print:border-slate-400">NO</th>
                            <th rowspan="2" class="py-2.5 px-4 border-r border-slate-200 print:border-slate-400">KEGIATAN TUGAS JABATAN</th>
                            <th colspan="3" class="py-1.5 px-2 text-center border-b border-r border-slate-200 print:border-slate-400">TARGET SKP</th>
                            <th colspan="3" class="py-1.5 px-2 text-center border-b border-r border-slate-200 print:border-slate-400">REALISASI CKP</th>
                            <th rowspan="2" class="py-2.5 px-3 text-center w-28 border-r border-slate-200 print:border-slate-400">NILAI CAPAIAN</th>
                        </tr>
                        <tr class="bg-slate-100 border-b border-slate-200 text-slate-700 font-semibold text-[11px] print:bg-slate-200 print:border-slate-400">
                            <th class="py-1.5 px-2 text-right border-r border-slate-200 print:border-slate-400">KUANTITAS</th>
                            <th class="py-1.5 px-2 text-right border-r border-slate-200 print:border-slate-400">MUTU (%)</th>
                            <th class="py-1.5 px-2 text-center border-r border-slate-200 print:border-slate-400">WAKTU</th>
                            <th class="py-1.5 px-2 text-right border-r border-slate-200 print:border-slate-400">KUANTITAS</th>
                            <th class="py-1.5 px-2 text-right border-r border-slate-200 print:border-slate-400">MUTU (%)</th>
                            <th class="py-1.5 px-2 text-center border-r border-slate-200 print:border-slate-400">WAKTU</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 print:divide-slate-300">
                        @forelse($ppkItems as $idx => $item)
                        <tr class="hover:bg-slate-50/80 transition-colors">
                            <td class="py-2.5 px-3 text-center text-slate-500 border-r border-slate-100 print:border-slate-300">{{ $idx + 1 }}</td>
                            <td class="py-2.5 px-4 font-semibold text-slate-800 border-r border-slate-100 print:border-slate-300">
                                <div>{{ $item['uraian'] }}</div>
                                @if($item['is_tambahan'])
                                    <span class="inline-flex px-1.5 py-0.5 rounded text-[10px] font-bold bg-amber-100 text-amber-800">Kegiatan Tambahan</span>
                                @endif
                            </td>
                            <td class="py-2.5 px-2 text-right font-medium text-slate-800 border-r border-slate-100 print:border-slate-300">
                                {{ number_format($item['target_kuantitas'], 0) }} {{ $item['satuan'] }}
                            </td>
                            <td class="py-2.5 px-2 text-right font-medium text-slate-800 border-r border-slate-100 print:border-slate-300">
                                {{ number_format($item['target_kualitas'], 0) }}%
                            </td>
                            <td class="py-2.5 px-2 text-center text-slate-600 border-r border-slate-100 print:border-slate-300">
                                {{ $item['target_waktu'] }} {{ $item['satuan_waktu'] }}
                            </td>
                            <td class="py-2.5 px-2 text-right font-bold text-slate-900 border-r border-slate-100 print:border-slate-300">
                                {{ number_format($item['realisasi_kuantitas'], 0) }} {{ $item['satuan'] }}
                            </td>
                            <td class="py-2.5 px-2 text-right font-bold text-slate-900 border-r border-slate-100 print:border-slate-300">
                                {{ number_format($item['realisasi_kualitas'], 1) }}%
                            </td>
                            <td class="py-2.5 px-2 text-center text-slate-600 border-r border-slate-100 print:border-slate-300">
                                {{ $item['target_waktu'] }} {{ $item['satuan_waktu'] }}
                            </td>
                            <td class="py-2.5 px-3 text-right font-bold text-blue-700 border-r border-slate-100 print:border-slate-300 print:text-black">
                                {{ number_format($item['nilai_capaian'], 2) }}
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="9" class="py-8 text-center text-slate-400 italic">
                                Belum ada kegiatan SKP atau realisasi CKP tercatat untuk tahun {{ $tahun }}.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                    @if(count($ppkItems) > 0)
                    <tfoot>
                        <tr class="bg-slate-50 font-bold border-t-2 border-slate-300 text-slate-800 print:bg-white print:border-t-2 print:border-black">
                            <td colspan="8" class="py-3 px-4 text-center border-r border-slate-200 uppercase tracking-wider print:border-slate-400">
                                Nilai Capaian Sasaran Kinerja Pegawai (Rata-rata Seluruh Kegiatan)
                            </td>
                            <td class="py-3 px-3 text-right font-extrabold text-blue-700 print:border-slate-400 print:text-black">
                                {{ number_format($nilaiSkp, 2) }}
                            </td>
                        </tr>
                    </tfoot>
                    @endif
                </table>
            </div>
        </div>

        <!-- Rincian Unsur Perilaku Kerja (40%) Sesuai ckp1207 -->
        <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 overflow-hidden print:border-slate-400 print:shadow-none">
            <div class="px-5 py-4 bg-slate-50 border-b border-slate-200 flex items-center justify-between print:bg-slate-100">
                <div>
                    <h3 class="text-xs font-bold text-slate-800 uppercase tracking-wider">Unsur Penilaian Perilaku Kerja (Bobot 40%)</h3>
                    <p class="text-[11px] text-slate-500">Penilaian oleh Pejabat Penilai Langsung skala 0 - 100</p>
                </div>
                @if(auth()->user()->isKepala() || auth()->user()->isKasi())
                <a href="{{ route('perilaku-kerja.index', ['user_id' => $targetUser->id, 'tahun' => $tahun]) }}" wire:navigate
                   class="text-xs font-semibold text-blue-600 hover:text-blue-800 print:hidden">
                    Ubah Penilaian Perilaku &rarr;
                </a>
                @endif
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs print:border print:border-slate-400">
                    <thead>
                        <tr class="bg-slate-100/80 border-b border-slate-200 text-slate-700 font-semibold print:bg-slate-200 print:border-slate-400">
                            <th class="py-2.5 px-4 w-12 text-center border-r border-slate-200 print:border-slate-400">NO</th>
                            <th class="py-2.5 px-4 border-r border-slate-200 print:border-slate-400">UNSUR YANG DINILAI</th>
                            <th class="py-2.5 px-4 text-center w-36 border-r border-slate-200 print:border-slate-400">NILAI ANGKA</th>
                            <th class="py-2.5 px-4 text-center w-36">SEBUTAN</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 print:divide-slate-300">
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
                            <td class="py-2 px-4 text-center text-slate-500 border-r border-slate-100 print:border-slate-300">{{ $u['no'] }}</td>
                            <td class="py-2 px-4 font-semibold text-slate-800 border-r border-slate-100 print:border-slate-300">{{ $u['nama'] }}</td>
                            <td class="py-2 px-4 text-center font-bold text-slate-900 border-r border-slate-100 print:border-slate-300">
                                {{ $u['nilai'] !== null ? number_format($val, 2) : '-' }}
                            </td>
                            <td class="py-2 px-4 text-center font-semibold {{ $val >= 76 ? 'text-emerald-600' : 'text-slate-600' }} print:text-black">
                                {{ $seb }}
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr class="bg-slate-50 font-bold border-t-2 border-slate-300 text-slate-800 print:bg-white print:border-t-2 print:border-black">
                            <td colspan="2" class="py-2.5 px-4 text-center border-r border-slate-200 uppercase tracking-wider print:border-slate-400">
                                Jumlah Rata-rata Nilai Perilaku Kerja
                            </td>
                            <td class="py-2.5 px-4 text-center font-extrabold text-indigo-700 border-r border-slate-200 print:border-slate-400 print:text-black">
                                {{ number_format($nilaiPerilaku, 2) }}
                            </td>
                            <td class="py-2.5 px-4 text-center font-bold text-indigo-700 print:text-black">
                                @php
                                    echo match(true) {
                                        $nilaiPerilaku >= 91.0 => 'Sangat Baik',
                                        $nilaiPerilaku > 75.0 => 'Baik',
                                        $nilaiPerilaku > 60.0 => 'Cukup',
                                        $nilaiPerilaku > 50.0 => 'Sedang',
                                        default => $nilaiPerilaku > 0 ? 'Buruk' : '-',
                                    };
                                @endphp
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>

    <!-- Tanda Tangan 3 Pihak Sesuai Regulasi PPK BPS (Hanya Muncul Saat Dicetak) -->
    <div class="hidden print:grid grid-cols-3 gap-4 mt-8 text-xs">
        <div class="text-center">
            <p class="font-medium text-slate-700">Pegawai Negeri Sipil Yang Dinilai,</p>
            <div class="h-20"></div>
            <p class="font-bold text-slate-900 underline">{{ $targetUser->nama_lengkap }}</p>
            <p class="text-slate-600">NIP. {{ $targetUser->nipbaru ?: '........................................' }}</p>
        </div>
        <div class="text-center">
            <p class="font-medium text-slate-700">Pejabat Penilai,</p>
            <div class="h-20"></div>
            <p class="font-bold text-slate-900 underline">{{ auth()->user()->isStaf() ? 'Ketua Tim' : 'Kepala BPS Kabupaten Asahan' }}</p>
            <p class="text-slate-600">NIP. ........................................</p>
        </div>
        <div class="text-center">
            <p class="font-medium text-slate-700">Atasan Pejabat Penilai,</p>
            <div class="h-20"></div>
            <p class="font-bold text-slate-900 underline">Kepala BPS Kabupaten Asahan</p>
            <p class="text-slate-600">NIP. ........................................</p>
        </div>
    </div>

</div>
