<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Artikel;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ArtikelController extends Controller
{
    public function index()
    {
        $artikel = Artikel::latest('id')->get();

        return view('admin.artikel.index', compact('artikel'));
    }

    public function create()
    {
        return view('admin.artikel.form', [
            'artikel' => new Artikel(['status' => 1]),
            'mode' => 'create',
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'judul' => 'required|string|max:200',
            'isi_artikel' => 'required|string',
            'status' => 'required|in:0,1',
            'image' => 'nullable|image|max:4096',
        ]);

        $data['upload_by'] = auth()->user()->name;
        $data['image'] = $this->simpanGambar($request);

        Artikel::create($data);

        return redirect()->route('admin.artikel.index')->with('success', 'Artikel ditambahkan.');
    }

    public function edit(int $id)
    {
        return view('admin.artikel.form', [
            'artikel' => Artikel::findOrFail($id),
            'mode' => 'edit',
        ]);
    }

    public function update(Request $request, int $id)
    {
        $artikel = Artikel::findOrFail($id);

        $data = $request->validate([
            'judul' => 'required|string|max:200',
            'isi_artikel' => 'required|string',
            'status' => 'required|in:0,1',
            'image' => 'nullable|image|max:4096',
        ]);

        if ($request->hasFile('image')) {
            $data['image'] = $this->simpanGambar($request);
        }

        $artikel->update($data);

        return redirect()->route('admin.artikel.index')->with('success', 'Artikel diperbarui.');
    }

    public function destroy(int $id)
    {
        Artikel::findOrFail($id)->delete();

        return back()->with('success', 'Artikel dihapus.');
    }

    public function toggle(int $id)
    {
        $artikel = Artikel::findOrFail($id);
        $artikel->update(['status' => (int) $artikel->status === 1 ? 0 : 1]);

        return back()->with('success', 'Status artikel diperbarui.');
    }

    protected function simpanGambar(Request $request): ?string
    {
        if (! $request->hasFile('image')) {
            return null;
        }

        $file = $request->file('image');
        $nama = 'artikel-'.Str::slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME))
            .'-'.time().'.'.$file->getClientOriginalExtension();

        $dir = public_path('assets/img/artikel');

        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $file->move($dir, $nama);

        return 'assets/img/artikel/'.$nama;
    }
}
