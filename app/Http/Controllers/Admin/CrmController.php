<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CrmAktivitas;
use App\Models\CrmLead;
use App\Models\User;
use Illuminate\Http\Request;

class CrmController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->query('status');
        $cari = $request->query('q');

        $lead = CrmLead::query()
            ->when($status, fn ($q) => $q->where('status', $status))
            ->when($cari, fn ($q) => $q->where(function ($sub) use ($cari) {
                $sub->where('nama', 'like', '%'.$cari.'%')
                    ->orWhere('no_hp', 'like', '%'.$cari.'%')
                    ->orWhere('instansi', 'like', '%'.$cari.'%');
            }))
            ->latest()
            ->get();

        $perStatus = [];
        foreach (array_keys(CrmLead::STATUS) as $key) {
            $perStatus[$key] = $lead->where('status', $key);
        }
        $ringkasan = [
            'total' => CrmLead::count(),
            'baru' => CrmLead::where('status', 'baru')->count(),
            'deal' => CrmLead::where('status', 'deal')->count(),
            'follow_up' => CrmLead::whereNotNull('next_follow_up')
                ->whereDate('next_follow_up', '<=', now('Asia/Jakarta')->toDateString())
                ->whereNotIn('status', ['deal', 'batal'])
                ->count(),
            'potensi' => (int) CrmLead::whereNotIn('status', ['deal', 'batal'])->sum('nilai_potensi'),
        ];

        return view('admin.crm.index', compact('lead', 'perStatus', 'ringkasan', 'status', 'cari'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'nama' => 'required|string|max:150',
            'no_hp' => 'nullable|string|max:20',
            'email' => 'nullable|email|max:150',
            'instansi' => 'nullable|string|max:150',
            'sumber' => 'required|in:whatsapp,instagram,walkin,sekolah,referral,website,lainnya',
            'minat' => 'nullable|string|max:100',
            'status' => 'required|in:baru,dihubungi,prospek,negosiasi,deal,batal',
            'nilai_potensi' => 'nullable|integer|min:0',
            'next_follow_up' => 'nullable|date',
            'catatan' => 'nullable|string|max:2000',
        ]);

        $data['nilai_potensi'] = $data['nilai_potensi'] ?? 0;
        $data['created_by'] = auth()->user()->name;

        $lead = CrmLead::create($data);

        CrmAktivitas::create([
            'id_lead' => $lead->id,
            'tipe' => 'catatan',
            'ringkasan' => 'Lead dibuat',
            'hasil' => 'Sumber: '.$lead->labelSumber(),
            'created_by' => auth()->user()->name,
        ]);

        return back()->with('success', 'Lead "'.$lead->nama.'" ditambahkan ke CRM.');
    }

    public function show(int $id)
    {
        $lead = CrmLead::with('aktivitas')->findOrFail($id);

        return view('admin.crm.show', compact('lead'));
    }

    public function update(Request $request, int $id)
    {
        $lead = CrmLead::findOrFail($id);

        $data = $request->validate([
            'nama' => 'required|string|max:150',
            'no_hp' => 'nullable|string|max:20',
            'email' => 'nullable|email|max:150',
            'instansi' => 'nullable|string|max:150',
            'sumber' => 'required|in:whatsapp,instagram,walkin,sekolah,referral,website,lainnya',
            'minat' => 'nullable|string|max:100',
            'status' => 'required|in:baru,dihubungi,prospek,negosiasi,deal,batal',
            'nilai_potensi' => 'nullable|integer|min:0',
            'next_follow_up' => 'nullable|date',
            'catatan' => 'nullable|string|max:2000',
        ]);

        $statusLama = $lead->status;
        $data['nilai_potensi'] = $data['nilai_potensi'] ?? 0;

        $lead->update($data);

        if ($statusLama !== $lead->status) {
            CrmAktivitas::create([
                'id_lead' => $lead->id,
                'tipe' => $lead->status === 'deal' ? 'deal' : 'catatan',
                'ringkasan' => 'Status: '.$lead->labelStatus(),
                'created_by' => auth()->user()->name,
            ]);
        }

        return back()->with('success', 'Lead diperbarui.');
    }

    public function aktivitas(Request $request, int $id)
    {
        $lead = CrmLead::findOrFail($id);

        $data = $request->validate([
            'tipe' => 'required|in:catatan,telepon,whatsapp,kunjungan,penawaran,deal',
            'ringkasan' => 'required|string|max:200',
            'hasil' => 'nullable|string|max:2000',
            'next_follow_up' => 'nullable|date',
        ]);

        CrmAktivitas::create([
            'id_lead' => $lead->id,
            'tipe' => $data['tipe'],
            'ringkasan' => $data['ringkasan'],
            'hasil' => $data['hasil'] ?? null,
            'created_by' => auth()->user()->name,
        ]);

        $lead->update([
            'next_follow_up' => $data['next_follow_up'] ?? null,
            'status' => $lead->status === 'baru' ? 'dihubungi' : $lead->status,
        ]);

        return back()->with('success', 'Aktivitas follow-up dicatat.');
    }

    public function destroy(int $id)
    {
        CrmLead::findOrFail($id)->delete();

        return redirect()->route('admin.crm.index')->with('success', 'Lead dihapus.');
    }

    /**
     * Ubah pelanggan terdaftar menjadi lead CRM.
     */
    public function dariUser(int $id)
    {
        $user = User::findOrFail($id);

        $lead = CrmLead::firstOrCreate(
            ['id_user' => $user->id],
            [
                'nama' => $user->name,
                'no_hp' => $user->no_hp,
                'email' => $user->email,
                'instansi' => $user->asal_instansi,
                'sumber' => 'website',
                'status' => 'baru',
                'created_by' => auth()->user()->name,
            ]
        );

        return redirect()->route('admin.crm.show', $lead->id)
            ->with('success', 'Pelanggan ditambahkan ke CRM.');
    }
}
