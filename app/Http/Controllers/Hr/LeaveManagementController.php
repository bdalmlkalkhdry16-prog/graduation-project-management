<?php

namespace App\Http\Controllers\Hr;

use App\Http\Controllers\Controller;
use App\Models\LeaveRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** مراجعة طلبات الإجازات (الموارد البشرية/المدير). */
class LeaveManagementController extends Controller
{
    public function index(Request $request): View
    {
        $requests = LeaveRequest::with('user', 'type')
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status), fn ($q) => $q->where('status', 'pending'))
            ->latest()->paginate(20)->withQueryString();

        return view('hr.leaves.index', ['requests' => $requests, 'status' => $request->input('status', 'pending')]);
    }

    public function decide(Request $request, LeaveRequest $leave): RedirectResponse
    {
        $data = $request->validate([
            'decision' => ['required', 'in:approved,rejected'],
            'decision_note' => ['nullable', 'string', 'max:1000', 'required_if:decision,rejected'],
        ]);

        if ($leave->status !== 'pending') {
            return back()->withErrors(['decision' => 'تم البت في هذا الطلب مسبقًا.']);
        }

        // عند الاعتماد: تأكد أن الرصيد السنوي لا يتجاوز (يستثني الطلب نفسه من المحجوز)
        if ($data['decision'] === 'approved' && $leave->type->annual_days !== null
            && $leave->type->usedDays($leave->user_id, $leave->start_date->year, $leave->id) + $leave->days > $leave->type->annual_days) {
            return back()->withErrors(['decision' => 'الأيام تتجاوز الرصيد السنوي لهذا النوع.']);
        }

        $leave->update([
            'status' => $data['decision'], 'decided_by' => $request->user()->id, 'decided_at' => now(),
            'decision_note' => $data['decision_note'] ?? null,
        ]);

        return back()->with('success', $data['decision'] === 'approved' ? 'تم اعتماد الإجازة.' : 'تم رفض الطلب.');
    }
}
