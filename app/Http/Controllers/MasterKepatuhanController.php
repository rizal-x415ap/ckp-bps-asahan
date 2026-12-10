<?php

namespace App\Http\Controllers;

use App\Models\MasterKepatuhan;
use Illuminate\Http\Request;

class MasterKepatuhanController extends Controller
{
    public function index()
    {
        $kepatuhans = MasterKepatuhan::orderBy('id', 'asc')->get();
        return view('master.kepatuhan.index', compact('kepatuhans'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'ket' => 'required|string|max:150',
            'satuan' => 'required|string|max:30',
            'default_target' => 'required|integer|min:1|max:999',
        ]);

        MasterKepatuhan::create($request->only('ket', 'satuan', 'default_target'));

        return redirect()->route('master.kepatuhan.index')->with('success', 'Indikator kepatuhan berhasil ditambahkan.');
    }

    public function update(Request $request, MasterKepatuhan $kepatuhan)
    {
        $request->validate([
            'ket' => 'required|string|max:150',
            'satuan' => 'required|string|max:30',
            'default_target' => 'required|integer|min:1|max:999',
        ]);

        $kepatuhan->update($request->only('ket', 'satuan', 'default_target'));

        return redirect()->route('master.kepatuhan.index')->with('success', 'Indikator kepatuhan berhasil diperbarui.');
    }

    public function destroy(MasterKepatuhan $kepatuhan)
    {
        $kepatuhan->delete();
        return redirect()->route('master.kepatuhan.index')->with('success', 'Indikator kepatuhan berhasil dihapus.');
    }
}
