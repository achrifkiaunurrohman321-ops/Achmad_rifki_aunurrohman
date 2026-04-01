<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Alat;
use Illuminate\Support\Facades\Storage;

class AlatController extends Controller
{
    public function index()
    {
        $alat = Alat::all();
        return view('admin.alat.index', compact('alat'));
    }
    
    public function create()
    {
        return view('admin.alat.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'nama_alat'   => 'required',
            'harga_sewa'  => 'required|numeric',
            'stok'        => 'required|numeric',
            'gambar'      => 'nullable|image'
            ]);

$data = $request->except('gambar');


        if ($request->hasFile('gambar')) {
            $file = $request->file('gambar');
            $namaFile = time().'.'.$file->getClientOriginalExtension();
            $file->storeAs('public/alat', $namaFile);
            $data['gambar'] = $namaFile;
        }

        Alat::create($data);

        return redirect()->route('admin.alat.index')
            ->with('success', 'Data alat berhasil ditambahkan');
    }

    public function edit($id)
    {
        $alat = Alat::findOrFail($id);
        return view('admin.alat.edit', compact('alat'));
    }

    public function update(Request $request, $id)
    {
        $request->validate([
    'nama_alat'   => 'required',
    'harga_sewa'  => 'required|numeric',
    'stok'        => 'required|numeric',
    'gambar'      => 'nullable|image'
    ]);


        $alat = Alat::findOrFail($id);
        $data = $request->except('gambar');

        if ($request->hasFile('gambar')) {
            if ($alat->gambar) {
                Storage::delete('public/alat/'.$alat->gambar);
            }

            $file = $request->file('gambar');
            $namaFile = time().'.'.$file->getClientOriginalExtension();
            $file->storeAs('public/alat', $namaFile);
            $data['gambar'] = $namaFile;
        }

        $alat->update($data);

        return redirect()->route('admin.alat.index')
            ->with('success', 'Data alat berhasil diupdate');
    }

    public function destroy($id)
    {
        $alat = Alat::findOrFail($id);

        if ($alat->gambar) {
            Storage::delete('public/alat/'.$alat->gambar);
        }

        $alat->delete();

        return redirect()->route('admin.alat.index')
            ->with('success', 'Data alat berhasil dihapus');
    }
}
