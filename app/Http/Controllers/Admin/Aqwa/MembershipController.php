<?php

namespace App\Http\Controllers\Admin\Aqwa;

use App\Http\Controllers\Controller;
use App\Models\Aqwa\AqwaAttendance;
use App\Models\Aqwa\AqwaMembership;
use App\Models\Aqwa\AqwaPlan;
use App\Services\Aqwa\AqwaAttendanceService;
use Carbon\Carbon;
use Illuminate\Http\Request;

class MembershipController extends Controller
{
    public function __construct(protected AqwaAttendanceService $attendance) {}

    public function index(Request $request)
    {
        $now = $this->attendance->now();
        $today = $now->toDateString();

        $query = AqwaMembership::with('user', 'plan');

        // Filter status
        $status = $request->query('status', 'active');

        if ($status === 'active') {
            $query->where('status', 'active')
                ->whereDate('starts_at', '<=', $today)
                ->whereDate('ends_at', '>=', $today);
        } elseif ($status === 'expired') {
            $query->where(function ($q) use ($today) {
                $q->whereDate('ends_at', '<', $today)
                    ->orWhere('status', 'expired');
            });
        } elseif ($status === 'upcoming') {
            $query->where('status', 'active')->whereDate('starts_at', '>', $today);
        } elseif ($status !== 'all') {
            $query->where('status', $status);
        }

        if ($request->filled('q')) {
            $q = trim((string) $request->query('q'));
            $query->where(function ($sub) use ($q) {
                $sub->where('member_code', 'like', "%{$q}%")
                    ->orWhereHas('user', function ($u) use ($q) {
                        $u->where('name', 'like', "%{$q}%")
                            ->orWhere('email', 'like', "%{$q}%")
                            ->orWhere('phone', 'like', "%{$q}%");
                    });
            });
        }

        if ($request->filled('plan')) {
            $query->where('plan_id', (int) $request->query('plan'));
        }

        $memberships = $query->orderByDesc('ends_at')->paginate(20)->withQueryString();

        $hitung = [
            'active' => AqwaMembership::where('status', 'active')
                ->whereDate('starts_at', '<=', $today)
                ->whereDate('ends_at', '>=', $today)
                ->count(),
            'expired' => AqwaMembership::where(function ($q) use ($today) {
                $q->whereDate('ends_at', '<', $today)->orWhere('status', 'expired');
            })->count(),
            'upcoming' => AqwaMembership::where('status', 'active')->whereDate('starts_at', '>', $today)->count(),
            'all' => AqwaMembership::count(),
        ];

        $plans = AqwaPlan::orderBy('sort_order')->get();

        return view('admin.aqwa.membership.index', compact(
            'memberships',
            'hitung',
            'plans',
            'status',
            'now'
        ));
    }

    public function show(int $id)
    {
        $membership = AqwaMembership::with('user', 'plan', 'order')->findOrFail($id);

        $riwayat = AqwaAttendance::query()
            ->where('user_id', $membership->user_id)
            ->orderByDesc('date')
            ->orderByDesc('checked_in_at')
            ->limit(20)
            ->get();

        $semuaMembership = AqwaMembership::with('plan')
            ->where('user_id', $membership->user_id)
            ->orderByDesc('starts_at')
            ->get();

        $plans = AqwaPlan::where('is_active', true)->orderBy('sort_order')->get();

        return view('admin.aqwa.membership.show', compact(
            'membership',
            'riwayat',
            'semuaMembership',
            'plans'
        ));
    }

    /**
     * Perpanjang membership. Aturan: mulai setelah yang lama habis (stacking).
     */
    public function extend(Request $request, int $id)
    {
        $membership = AqwaMembership::with('user')->findOrFail($id);

        $data = $request->validate([
            'plan_id' => ['required', 'integer', 'exists:aq_mst_plans,id'],
            'mode' => ['required', 'in:stack,now'],
        ], [
            'plan_id.required' => 'Pilih paket untuk perpanjangan.',
            'mode.required' => 'Pilih cara perpanjangan.',
        ]);

        $plan = AqwaPlan::findOrFail($data['plan_id']);

        if ($plan->is_visit) {
            return back()->with('error', 'Paket visit tidak bisa dipakai untuk perpanjangan membership.');
        }

        $days = $plan->duration_days;
        $today = $this->attendance->now()->startOfDay();

        if ($data['mode'] === 'stack' && $membership->ends_at->gte($today)) {
            $start = $membership->ends_at->copy()->addDay();
        } else {
            $start = $today->copy();
        }

        $end = $start->copy()->addDays($days - 1);

        AqwaMembership::create([
            'user_id' => $membership->user_id,
            'plan_id' => $plan->id,
            'member_code' => \App\Support\MemberCode::generate($membership->user?->gender),
            'starts_at' => $start->toDateString(),
            'ends_at' => $end->toDateString(),
            'duration_days' => $days,
            'status' => 'active',
        ]);

        return back()->with('success', 'Membership diperpanjang: '.$plan->name.' ('.$start->format('d M Y').' – '.$end->format('d M Y').').');
    }

    public function updateStatus(Request $request, int $id)
    {
        $membership = AqwaMembership::findOrFail($id);

        $data = $request->validate([
            'status' => ['required', 'in:pending,active,expired,cancelled'],
        ]);

        $membership->update(['status' => $data['status']]);

        return back()->with('success', 'Status membership diubah menjadi '.$membership->status_label.'.');
    }
}
