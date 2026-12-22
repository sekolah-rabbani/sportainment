<?php

namespace App\Http\Controllers\Admin\Aqwa;

use App\Http\Controllers\Controller;
use App\Models\Aqwa\AqwaPtPackage;
use App\Models\Aqwa\AqwaUser;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Pencarian member untuk form admin (paket PT, perpanjangan membership, dll).
 *
 * Admin tidak mungkin mengingat ID numerik member, jadi form memakai
 * pencarian nama / email / nomor HP / kode member.
 */
class MemberLookupController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $term = trim((string) $request->query('q', ''));

        if (mb_strlen($term) < 2) {
            return response()->json(['ok' => true, 'items' => []]);
        }

        $today = now('Asia/Jakarta')->toDateString();

        $users = AqwaUser::query()
            ->where(function ($q) use ($term) {
                $like = '%'.$term.'%';
                $q->where('name', 'like', $like)
                    ->orWhere('email', 'like', $like)
                    ->orWhere('phone', 'like', $like)
                    ->orWhere('member_code', 'like', $like);
            })
            ->with(['activeMembership.plan'])
            ->orderBy('name')
            ->limit(15)
            ->get();

        $items = $users->map(function (AqwaUser $u) use ($today) {
            $membership = $u->activeMembership;

            $pt = AqwaPtPackage::where('user_id', $u->id)
                ->whereIn('status', [AqwaPtPackage::STATUS_PENDING, AqwaPtPackage::STATUS_ACTIVE])
                ->first();

            return [
                'id' => $u->id,
                'name' => $u->name,
                'email' => $u->email,
                'phone' => $u->phone,
                'member_code' => $u->member_code,
                'gender' => $u->gender,
                'gender_label' => $u->gender_label,
                'membership' => $membership ? [
                    'plan' => $membership->plan?->name,
                    'ends_at' => $membership->ends_at?->format('d M Y'),
                    'days_left' => $membership->days_left,
                ] : null,
                'pt' => $pt ? [
                    'id' => $pt->id,
                    'name' => $pt->package_name,
                    'remaining' => $pt->remaining_sessions,
                    'total' => $pt->total_sessions,
                ] : null,
            ];
        });

        return response()->json(['ok' => true, 'items' => $items]);
    }
}
