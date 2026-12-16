<?php

namespace App\Http\Controllers\Hr;

use App\Http\Controllers\Controller;
use App\Models\EmployeeRecord;
use App\Models\StaffAttendance;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** حضور وغياب الموظفين: تسجّله الموارد البشرية يوميًا، مع ملخص شهري. */
class StaffAttendanceController extends Controller
{
    /** من يُسجَّل لهم: أصحاب الملفات الوظيفية على رأس العمل. */
    private function roster()
    {
        return User::whereHas('employeeRecord', fn ($q) => $q->where('status', 'active'))->orderBy('name');
    }

    public function sheet(Request $request): View
    {
        $date = Carbon::parse($request->input('date', today()->toDateString()))->startOfDay();
        $existing = StaffAttendance::whereDate('date', $date)->get()->keyBy('user_id');

        return view('hr.attendance.sheet', ['date' => $date, 'users' => $this->roster()->get(), 'existing' => $existing]);
    }

    public function save(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'date' => ['required', 'date', 'before_or_equal:today'],
            'rows' => ['required', 'array'],
            'rows.*.status' => ['nullable', Rule::in(array_keys(StaffAttendance::STATUSES))],
            'rows.*.note' => ['nullable', 'string', 'max:255'],
        ]);

        $allowed = $this->roster()->pluck('id')->all();
        foreach ($data['rows'] as $userId => $row) {
            if (! in_array((int) $userId, $allowed, true) || empty($row['status'])) {
                continue;
            }
            $record = StaffAttendance::where('user_id', $userId)->whereDate('date', $data['date'])->first() ?? new StaffAttendance(['user_id' => $userId, 'date' => $data['date']]);
            $record->fill(['status' => $row['status'], 'note' => $row['note'] ?? null, 'recorded_by' => $request->user()->id])->save();
        }

        return redirect()->route('hr.attendance.sheet', ['date' => $data['date']])->with('success', 'تم حفظ الحضور.');
    }

    public function report(Request $request): View
    {
        $month = Carbon::parse(($request->input('month', now()->format('Y-m'))).'-01');
        $counts = StaffAttendance::whereYear('date', $month->year)->whereMonth('date', $month->month)
            ->selectRaw('user_id, status, count(*) as c')->groupBy('user_id', 'status')->get()->groupBy('user_id');

        return view('hr.attendance.report', [
            'month' => $month, 'counts' => $counts,
            'users' => User::whereIn('id', $counts->keys())->orderBy('name')->get(),
        ]);
    }
}
