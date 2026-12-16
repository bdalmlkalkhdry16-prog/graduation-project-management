<?php

namespace App\Services;

use App\Models\AttendanceSession;
use App\Models\EmployeeRecord;
use App\Models\PayrollLine;
use App\Models\PayrollRun;
use Illuminate\Support\Facades\DB;

/**
 * راتب المحاضر = سعر المحاضرة × عدد المحاضرات التي أعطاها في الشهر.
 * المحاضرة المحتسبة = جلسة حضور مسجّلة (attendance_sessions) لشعبة يدرّسها المدرس خلال الشهر.
 */
class LecturePayrollService
{
    public const RATE_MIN = 3000;
    public const RATE_MAX = 5000;
    public const CURRENCY = 'ريال يمني';

    /** @return array<int,int> user_id => عدد المحاضرات */
    public function lecturesByTeacher(int $year, int $month): array
    {
        return AttendanceSession::query()
            ->join('schedules', 'schedules.id', '=', 'attendance_sessions.schedule_id')
            ->join('sections', 'sections.id', '=', 'schedules.section_id')
            ->join('faculty_profiles', 'faculty_profiles.id', '=', 'sections.faculty_profile_id')
            ->whereYear('attendance_sessions.session_date', $year)
            ->whereMonth('attendance_sessions.session_date', $month)
            ->groupBy('faculty_profiles.user_id')
            ->selectRaw('faculty_profiles.user_id as uid, count(*) as c')
            ->pluck('c', 'uid')->map(fn ($c) => (int) $c)->all();
    }

    /** المحاضرون المؤهلون للراتب: ملف وظيفي على رأس العمل وله سعر محاضرة. */
    public function eligible()
    {
        return EmployeeRecord::with('user')->whereNotNull('lecture_rate')->where('status', 'active')->get();
    }

    public function generate(int $year, int $month, int $createdBy): PayrollRun
    {
        return DB::transaction(function () use ($year, $month, $createdBy) {
            $run = PayrollRun::create(['year' => $year, 'month' => $month, 'created_by' => $createdBy]);
            $counts = $this->lecturesByTeacher($year, $month);

            foreach ($this->eligible() as $rec) {
                $n = $counts[$rec->user_id] ?? 0;
                PayrollLine::create([
                    'payroll_run_id' => $run->id, 'user_id' => $rec->user_id, 'lectures_auto' => $n, 'lectures' => $n,
                    'rate' => $rec->lecture_rate, 'amount' => $n * $rec->lecture_rate,
                ]);
            }

            return $run;
        });
    }
}
