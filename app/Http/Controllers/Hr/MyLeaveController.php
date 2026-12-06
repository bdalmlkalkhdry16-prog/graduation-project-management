<?php

namespace App\Http\Controllers\Hr;

use App\Http\Controllers\Controller;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** إجازات الموظف/عضو هيئة التدريس نفسه: طلب، متابعة، إلغاء قبل البت. */
class MyLeaveController extends Controller
{
    public function index(Request $request): View
    {
        $year = now()->year;
        $types = LeaveType::where('is_active', true)->orderBy('name_ar')->get();

        return view('hr.my-leaves', [
            'types' => $types, 'year' => $year,
            'balances' => $types->mapWithKeys(fn ($t) => [$t->id => $t->remainingDays($request->user()->id, $year)]),
            'requests' => LeaveRequest::with('type')->where('user_id', $request->user()->id)->latest()->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'leave_type_id' => ['required', 'exists:leave_types,id'],
            'start_date' => ['required', 'date', 'after_or_equal:today'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'reason' => ['nullable', 'string', 'max:1000'],
        ]);
        $type = LeaveType::findOrFail($data['leave_type_id']);
        if (! $type->is_active) {
            return back()->withInput()->withErrors(['leave_type_id' => 'نوع الإجازة غير متاح.']);
        }

        $start = Carbon::parse($data['start_date']);
        $end = Carbon::parse($data['end_date']);
        $days = $start->diffInDays($end) + 1; // أيام تقويمية شاملة الطرفين
        $uid = $request->user()->id;

        if ($start->year !== $end->year) {
            return back()->withInput()->withErrors(['end_date' => 'قدّم طلبين منفصلين لإجازة تمتد بين سنتين.']);
        }

        $overlap = LeaveRequest::where('user_id', $uid)->whereIn('status', ['pending', 'approved'])
            ->whereDate('start_date', '<=', $end)->whereDate('end_date', '>=', $start)->exists();
        if ($overlap) {
            return back()->withInput()->withErrors(['start_date' => 'لديك طلب إجازة آخر يتقاطع مع هذه الفترة.']);
        }

        if ($type->annual_days !== null && $type->usedDays($uid, $start->year) + $days > $type->annual_days) {
            return back()->withInput()->withErrors(['end_date' => "الأيام المطلوبة ($days) تتجاوز رصيدك المتبقي لهذا النوع."]);
        }

        LeaveRequest::create(['user_id' => $uid, 'leave_type_id' => $type->id, 'start_date' => $start, 'end_date' => $end, 'days' => $days, 'reason' => $data['reason'] ?? null]);

        return redirect()->route('hr.my-leaves.index')->with('success', "تم إرسال طلب الإجازة ($days يومًا).");
    }

    public function cancel(Request $request, LeaveRequest $leave): RedirectResponse
    {
        abort_unless($leave->user_id === $request->user()->id, 403);
        if ($leave->status !== 'pending') {
            return back()->withErrors(['leave' => 'لا يمكن إلغاء طلب تم البت فيه.']);
        }
        $leave->update(['status' => 'cancelled']);

        return back()->with('success', 'تم إلغاء الطلب.');
    }
}
