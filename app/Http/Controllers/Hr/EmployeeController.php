<?php

namespace App\Http\Controllers\Hr;

use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\EmployeeRecord;
use App\Models\JobTitle;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** ملفات الموظفين وأعضاء هيئة التدريس: كل مستخدم غير طالب له ملف وظيفي واحد. */
class EmployeeController extends Controller
{
    private function staffUsers()
    {
        return User::where('role', '!=', 'student');
    }

    public function index(Request $request): View
    {
        $q = $this->staffUsers()->with('employeeRecord.jobTitle', 'employeeRecord.department')
            ->when($request->filled('search'), fn ($w) => $w->where(fn ($x) => $x
                ->where('name', 'like', '%'.$request->search.'%')
                ->orWhere('email', 'like', '%'.$request->search.'%')
                ->orWhere('employee_id', 'like', '%'.$request->search.'%')))
            ->when($request->filled('department_id'), fn ($w) => $w->whereHas('employeeRecord', fn ($r) => $r->where('department_id', $request->department_id)))
            ->when($request->filled('job_title_id'), fn ($w) => $w->whereHas('employeeRecord', fn ($r) => $r->where('job_title_id', $request->job_title_id)))
            ->when($request->filled('status'), function ($w) use ($request) {
                $request->status === 'none'
                    ? $w->whereDoesntHave('employeeRecord')
                    : $w->whereHas('employeeRecord', fn ($r) => $r->where('status', $request->status));
            })
            ->orderBy('name');

        return view('hr.employees.index', [
            'users' => $q->paginate(20)->withQueryString(),
            'departments' => Department::orderBy('name_ar')->get(),
            'jobs' => JobTitle::orderBy('name_ar')->get(),
            'total' => $this->staffUsers()->count(),
            'withRecord' => EmployeeRecord::count(),
        ]);
    }

    public function show(User $user): View
    {
        abort_if($user->role === 'student', 404);

        return view('hr.employees.show', ['user' => $user->load('employeeRecord.jobTitle', 'employeeRecord.department')]);
    }

    public function edit(User $user): View
    {
        abort_if($user->role === 'student', 404);

        return view('hr.employees.form', [
            'user' => $user, 'record' => $user->employeeRecord ?? new EmployeeRecord(['employment_type' => 'permanent', 'status' => 'active']),
            'departments' => Department::orderBy('name_ar')->get(),
            'jobs' => JobTitle::where('is_active', true)->orWhere('id', $user->employeeRecord?->job_title_id)->orderBy('name_ar')->get(),
        ]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        abort_if($user->role === 'student', 404);

        $data = $request->validate([
            'job_title_id' => ['nullable', 'exists:job_titles,id'],
            'department_id' => ['nullable', 'exists:departments,id'],
            'employment_type' => ['required', Rule::in(array_keys(EmployeeRecord::TYPES))],
            'status' => ['required', Rule::in(array_keys(EmployeeRecord::STATUSES))],
            'hire_date' => ['nullable', 'date', 'before_or_equal:today'],
            'end_date' => ['nullable', 'date', 'after_or_equal:hire_date', 'required_if:status,ended'],
            'qualification' => ['nullable', 'string', 'max:255'],
            'lecture_rate' => ['nullable', 'integer', 'between:'.\App\Services\LecturePayrollService::RATE_MIN.','.\App\Services\LecturePayrollService::RATE_MAX],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);
        if ($data['status'] !== 'ended') {
            $data['end_date'] = null;
        }

        EmployeeRecord::updateOrCreate(['user_id' => $user->id], $data);

        return redirect()->route('hr.employees.show', $user)->with('success', 'تم حفظ الملف الوظيفي.');
    }
}
