<?php

namespace App\Http\Controllers;

use App\Models\Diskon;
use Illuminate\Http\Request;

class DiskonController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        //
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $diskon = Diskon::where('kode_diskon', $request->diskon)
            ->select('kode_diskon', 'persentase', 'maks_potongan', 'limit')
            ->first();

        // dd($diskon);
        if (! $diskon) {
            return redirect()->back()->with('error', 'Kode diskon tidak ditemukan');
        }

        session()->put('diskon', [
            'kode_diskon' => $diskon->kode_diskon,
            'persentase' => $diskon->persentase,
            'maks_potongan' => $diskon->maks_potongan,
            'limit' => $diskon->limit,
        ]);

        return view('cart', compact('diskon'));

        // return redirect()->back()->with('success', 'Kode diskon berhasil ditambahkan');

    }

    /**
     * Display the specified resource.
     */
    public function show(Request $request)
    {
        $diskon = $request->query('diskon');

        $checkdiskon = Diskon::where('kode_diskon', $diskon)
            ->select('kode_diskon', 'persentase', 'maks_potongan', 'limit')
            ->first();

        if (! $checkdiskon) {
            return 'Kode diskon tidak ditemukan';
        }

        return $checkdiskon;
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Diskon $diskon)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Diskon $diskon)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Diskon $diskon)
    {
        //
    }
}
