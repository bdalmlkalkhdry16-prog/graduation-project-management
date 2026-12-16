<?php

namespace App\Http\Controllers\Hr;

use App\Http\Controllers\Controller;
use App\Models\LeaveType;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** أنواع الإجازات وأرصدتها السنوية: تحددها الكلية؛ لا قيم افتراضية مفروضة من النظام. */
class LeaveTypeController extends Controller
{
    public function index(): View
    {
        return view('hr.leave-types.index', ['types' => LeaveType::withCount('requests')->orderBy('name_ar')->get()]);
    }

    public function create(): View
    {
        return view('hr.leave-types.form', ['type' => new LeaveType(['is_active' => true])]);
    }

    public function store(Request $request): RedirectResponse
    {
        LeaveType::create($this->validated($request));

        return redirect()->route('hr.leave-types.index')->with('success', 'تمت إضافة نوع الإجازة.');
    }

    public function edit(LeaveType $leaveType): View
    {
        return view('hr.leave-types.form', ['type' => $leaveType]);
    }

    public function update(Request $request, LeaveType $leaveType): RedirectResponse
    {
        $leaveType->update($this->validated($request, $leaveType));

        return redirect()->route('hr.leave-types.index')->with('success', 'تم تحديث نوع الإجازة.');
    }

    public function destroy(LeaveType $leaveType): RedirectResponse
    {
        if ($leaveType->requests()->exists()) {
            return back()->withErrors(['type' => 'لا يمكن حذف نوع له طلبات؛ عطّله بدلًا من حذفه.']);
        }
        $leaveType->delete();

        return redirect()->route('hr.leave-types.index')->with('success', 'تم حذف نوع الإجازة.');
    }

    private function validated(Request $request, ?LeaveType $type = null): array
    {
        $data = $request->validate([
            'name_ar' => ['required', 'string', 'max:150', Rule::unique('leave_types', 'name_ar')->ignore($type?->id)],
            'annual_days' => ['nullable', 'integer', 'min:1', 'max:366'],
        ]);
        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }
}
