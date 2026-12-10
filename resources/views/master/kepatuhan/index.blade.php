@extends('layouts.app')

@section('title', 'Master Indikator Kepatuhan')

@section('content')
<div class="space-y-6" x-data="{ modalTambah: false, modalEdit: false, editData: { id: '', ket: '', satuan: '', default_target: 20 } }">

    <!-- Header -->
    <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 p-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h2 class="text-lg font-bold text-slate-800">Master Indikator Kepatuhan</h2>
            <p class="text-xs text-slate-500">Kelola daftar indikator kepatuhan pegawai untuk penilaian CKP</p>
        </div>
        <button @click="modalTambah = true" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold shadow-sm transition-colors">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
            <span>Tambah Indikator</span>
        </button>
    </div>

    <!-- Table -->
    <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="bg-slate-100/80 border-b border-slate-200 text-slate-700 font-semibold">
                        <th class="py-3 px-3 text-center w-12">No</th>
                        <th class="py-3 px-4">Nama Indikator Kepatuhan</th>
                        <th class="py-3 px-3 text-center w-32">Satuan</th>
                        <th class="py-3 px-3 text-center w-32">Target Default</th>
                        <th class="py-3 px-3 text-center w-36">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($kepatuhans as $idx => $k)
                    <tr class="hover:bg-slate-50/80 transition-colors">
                        <td class="py-3 px-3 text-center text-slate-500">{{ $idx + 1 }}</td>
                        <td class="py-3 px-4 font-semibold text-slate-800">{{ $k->ket }}</td>
                        <td class="py-3 px-3 text-center text-slate-600 font-medium">{{ $k->satuan }}</td>
                        <td class="py-3 px-3 text-center font-bold text-blue-700">{{ $k->default_target ?? 20 }}</td>
                        <td class="py-3 px-3 text-center">
                            <div class="flex items-center justify-center gap-2">
                                <button @click="editData = { id: '{{ $k->id }}', ket: '{{ addslashes($k->ket) }}', satuan: '{{ $k->satuan }}', default_target: {{ (int) ($k->default_target ?? 20) }} }; modalEdit = true"
                                        class="px-2.5 py-1 rounded-lg bg-blue-50 text-blue-600 hover:bg-blue-100 font-semibold text-[11px] transition-colors">
                                    Edit
                                </button>
                                <form method="POST" action="{{ route('master.kepatuhan.destroy', $k->id) }}" onsubmit="return confirm('Hapus indikator kepatuhan ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="px-2.5 py-1 rounded-lg bg-red-50 text-red-600 hover:bg-red-100 font-semibold text-[11px] transition-colors">
                                        Hapus
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="5" class="py-6 text-center text-slate-400 italic">Belum ada indikator kepatuhan.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Modal Tambah -->
    <div x-show="modalTambah" class="fixed inset-0 z-50 overflow-y-auto" x-cloak>
        <div class="flex items-center justify-center min-h-screen p-4 text-center">
            <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm transition-opacity" @click="modalTambah = false"></div>

            <div class="relative bg-white rounded-2xl max-w-md w-full p-6 text-left shadow-2xl border border-slate-200 overflow-hidden my-8 space-y-4">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <h3 class="text-base font-bold text-slate-900">Tambah Indikator Kepatuhan</h3>
                    <button @click="modalTambah = false" class="text-slate-400 hover:text-slate-600 text-xl font-bold">&times;</button>
                </div>

                <form method="POST" action="{{ route('master.kepatuhan.store') }}" class="space-y-4">
                    @csrf
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">Nama Indikator</label>
                        <input type="text" 
                               name="ket" 
                               required 
                               class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 border border-slate-300 text-xs sm:text-sm text-slate-900 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 focus:bg-white transition-all shadow-sm" 
                               placeholder="Contoh: Apel Pagi / Rapat">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">Satuan</label>
                        <input type="text" 
                               name="satuan" 
                               value="Hari" 
                               required 
                               class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 border border-slate-300 text-xs sm:text-sm text-slate-900 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 focus:bg-white transition-all shadow-sm"
                               placeholder="Contoh: Hari, Kegiatan, Jam">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">Target Default</label>
                        <input type="number" 
                               name="default_target" 
                               value="20" 
                               min="1" 
                               max="999" 
                               required 
                               class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 border border-slate-300 text-xs sm:text-sm text-slate-900 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 focus:bg-white transition-all shadow-sm">
                    </div>
                    <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
                        <button type="button" @click="modalTambah = false" class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold transition-colors">Batal</button>
                        <button type="submit" class="px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold shadow-sm transition-colors">Simpan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal Edit -->
    <div x-show="modalEdit" class="fixed inset-0 z-50 overflow-y-auto" x-cloak>
        <div class="flex items-center justify-center min-h-screen p-4 text-center">
            <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm transition-opacity" @click="modalEdit = false"></div>

            <div class="relative bg-white rounded-2xl max-w-md w-full p-6 text-left shadow-2xl border border-slate-200 overflow-hidden my-8 space-y-4">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <h3 class="text-base font-bold text-slate-900">Edit Indikator Kepatuhan</h3>
                    <button @click="modalEdit = false" class="text-slate-400 hover:text-slate-600 text-xl font-bold">&times;</button>
                </div>

                <form :action="'{{ url('master/kepatuhan') }}/' + editData.id" method="POST" class="space-y-4">
                    @csrf
                    @method('PUT')
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">Nama Indikator</label>
                        <input type="text" 
                               name="ket" 
                               x-model="editData.ket" 
                               required 
                               class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 border border-slate-300 text-xs sm:text-sm text-slate-900 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 focus:bg-white transition-all shadow-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">Satuan</label>
                        <input type="text" 
                               name="satuan" 
                               x-model="editData.satuan" 
                               required 
                               class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 border border-slate-300 text-xs sm:text-sm text-slate-900 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 focus:bg-white transition-all shadow-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">Target Default</label>
                        <input type="number" 
                               name="default_target" 
                               x-model="editData.default_target" 
                               min="1" 
                               max="999" 
                               required 
                               class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 border border-slate-300 text-xs sm:text-sm text-slate-900 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 focus:bg-white transition-all shadow-sm">
                    </div>
                    <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
                        <button type="button" @click="modalEdit = false" class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold transition-colors">Batal</button>
                        <button type="submit" class="px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold shadow-sm transition-colors">Perbarui</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

</div>
@endsection
